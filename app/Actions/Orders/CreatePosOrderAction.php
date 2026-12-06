<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Helper\CartCalculator;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\PaymentStrategyResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreatePosOrderAction
{
    public function __construct(
        private readonly PaymentStrategyResolver $paymentResolver,
    ) {}

    /**
     * Execute the POS checkout process.
     */
    public function execute(array $data, User $cashier): array
    {
        $cashierId = $cashier->getAuthIdentifier();

        return DB::transaction(function () use ($data, $cashierId): array {

            // 1. Load and lock products.
            $products = $this->loadProducts($data['items']);

            // 2. Get customer.
            $customer = $this->getCustomer($data['customer_id'] ?? null);

            // 3. Calculate cart.
            $cart = $this->calculateCart($data, $products);

            $now = now();

            // 4. Validate payment method and create order.
            $paymentMethod = $this->getPaymentMethod($data['payment_method']);
            $order = $this->createOrder(
                $cart,
                $data,
                $customer,
                $cashierId,
                $now
            );

            // 5. Process payment with the generated order number.
            $paymentResult = $this->processPayment(
                $data['payment_method'],
                $cart['total'],
                [...$data, 'order_number' => $order->order_number]
            );

            if ($paymentResult['status'] === PaymentStatus::Paid->value) {
                $order->update([
                    'status' => OrderStatus::Completed->value,
                ]);
            }

            // 6. Create order items and update stock.
            $stockResult = $this->createOrderItems(
                $order,
                $cart['line_items'],
                $cashierId,
                $order->order_number
            );

            // 7. Create payment record.
            $this->createPayment(
                $order,
                $paymentMethod,
                $paymentResult
            );

            // 8. Build receipt.
            return [
                'receipt' => $this->buildReceipt(
                    $order,
                    $customer,
                    $cart,
                    $data['payment_method'],
                    $paymentResult,
                    $stockResult['receipt_lines'],
                    $now
                ),

                'stock' => $stockResult['stock_balances'],
            ];
        }, 3);
    }

    /**
     * Load products and lock their rows to prevent concurrent stock updates.
     */
    private function loadProducts(array $items)
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->sort()
            ->values();

        $products = Product::query()
            ->with('unit')
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== $productIds->count()) {
            throw ValidationException::withMessages([
                'items' => 'One or more selected products do not exist.',
            ]);
        }

        return $products;
    }

    /**
     * Get an active customer or use walk-in customer.
     */
    private function getCustomer(?int $customerId): ?Customer
    {
        if (! $customerId) {
            return null;
        }

        $customer = Customer::query()
            ->whereKey($customerId)
            ->where('status', 'active')
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Choose an active customer or use walk-in customer.',
            ]);
        }

        return $customer;
    }

    /**
     * Calculate subtotal, discount, VAT and total.
     */
    private function calculateCart(array $data, $products): array
    {
        $discountPercent = (float) $data['discount_percent'];

        $vatEnabled = (bool) Setting::get(
            'currency.vat_enabled',
            config('vpos.vat_rate', 0) > 0
        );

        $taxRate = $vatEnabled
            ? (float) Setting::get(
                'currency.vat_rate',
                config('vpos.vat_rate', 0)
            )
            : 0.0;

        return CartCalculator::process(
            $data['items'],
            $products,
            $discountPercent,
            $taxRate
        );
    }

    /**
     * Get an enabled payment method.
     */
    private function getPaymentMethod(string $paymentCode): PaymentMethod
    {
        $paymentMethod = PaymentMethod::query()
            ->where('code', $paymentCode)
            ->where('is_enable', true)
            ->first();

        if (! $paymentMethod) {
            throw ValidationException::withMessages([
                'payment_method' => 'This payment method is unavailable.',
            ]);
        }

        return $paymentMethod;
    }

    /**
     * Resolve and execute the appropriate payment strategy.
     */
    private function processPayment(
        string $paymentCode,
        float $total,
        array $data
    ): array {
        $strategy = $this->paymentResolver->resolver($paymentCode);

        return $strategy->process($total, $data);
    }

    /**
     * Create the order and generate its invoice number.
     */
    private function createOrder(
        array $cart,
        array $data,
        ?Customer $customer,
        int|string $cashierId,
        $now
    ): Order {
        $order = Order::create([
            'order_number' => 'pending-'.Str::ulid(),
            'customer_id' => $customer?->id,
            'cashier_id' => $cashierId,

            'status' => OrderStatus::Pending->value,

            'subtotal' => $cart['subtotal'],
            'discount_percent' => (float) $data['discount_percent'],
            'discount_amount' => $cart['discount_amount'],
            'tax_rate' => $cart['tax_rate'] ?? $this->getTaxRateFromCart($cart),
            'tax_amount' => $cart['tax_amount'],
            'total' => $cart['total'],
            'place_at' => $now,
        ]);

        $orderNumber = 'INV-'.str_pad(
            (string) $order->id,
            6,
            '0',
            STR_PAD_LEFT
        );

        $order->update([
            'order_number' => $orderNumber,
        ]);

        return $order;
    }

    /**
     * Create order items, update stock and record stock movements.
     */
    private function createOrderItems(
        Order $order,
        array $lineItems,
        int|string $cashierId,
        string $orderNumber
    ): array {
        $receiptLines = [];
        $stockBalances = [];

        foreach ($lineItems as $lineItem) {
            /** @var Product $product */
            $product = $lineItem['product'];

            $quantity = $lineItem['quantity'];

            $balance = round(
                (float) $product->stock - $quantity,
                2
            );

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_id' => $product->unit_id,
                'conversion_factor' => '1.0000',
                'unit_price' => $lineItem['price'],
                'unit_cost' => $lineItem['cost'],
                'line_total' => $lineItem['line_total'],
            ]);

            $product->update([
                'stock' => $balance,
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $cashierId,
                'purchase_order_id' => null,
                'order_item_id' => $orderItem->id,
                'type' => 'sale',
                'quantity' => -$quantity,
                'balance' => $balance,
                'reference' => $order->id,
                'note' => 'Point of sale '.$orderNumber,
            ]);

            $receiptLines[] = [
                'id' => $product->id,
                'name' => $product->name,
                'quantity' => $quantity,
                'price' => $lineItem['price'],
                'lineTotal' => $lineItem['line_total'],
            ];

            $stockBalances[$product->id] = $balance;
        }

        return [
            'receipt_lines' => $receiptLines,
            'stock_balances' => $stockBalances,
        ];
    }

    /**
     * Create the payment database record.
     */
    private function createPayment(
        Order $order,
        PaymentMethod $paymentMethod,
        array $paymentResult
    ): Payment {
        return Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $paymentMethod->id,
            'amount' => $paymentResult['amount'],
            'refunded_amount' => 0,

            'reference' => $paymentResult['reference']
                ?? 'PAY-'.$order->id,

            'status' => $paymentResult['status'],
            'paid_at' => $paymentResult['paid_at'],
        ]);
    }

    /**
     * Build the final receipt response.
     */
    private function buildReceipt(
        Order $order,
        ?Customer $customer,
        array $cart,
        string $paymentCode,
        array $paymentResult,
        array $receiptLines,
        $now
    ): array {
        return [
            'number' => $order->order_number,
            'placedAt' => $now->format('d M Y, H:i'),
            'customer' => $customer?->name ?? 'Walk-in customer',

            'lines' => $receiptLines,

            'subtotal' => $cart['subtotal'],
            'discountPercent' => $order->discount_percent,
            'discountAmount' => $cart['discount_amount'],
            'vatAmount' => $cart['tax_amount'],
            'total' => $cart['total'],

            'method' => $paymentCode,
            'received' => $paymentResult['received'],
            'change' => $paymentResult['change'],

            'paymentStatus' => $paymentResult['status'],
            'orderStatus' => $order->status,
            'khqr' => $paymentCode === 'khqr' ? [
                'order_id' => $order->id,
                'qr_string' => $paymentResult['qr_string'] ?? null,
                'qr_expiry' => $paymentResult['qr_expiry'] ?? null,
                'reference' => $paymentResult['reference'] ?? null,
                'merchant_name' => $paymentResult['merchant_name']
                    ?? (Setting::get('khqr.account_name') ?: config('services.bakong.merchant_name') ?: config('vpos.store', 'vPOS')),
            ] : null,
        ];
    }

    private function getTaxRateFromCart(array $cart): float
    {
        return $cart['tax_rate'] ?? 0.0;
    }
}
