<?php

namespace App\Http\Controllers;

use App\Actions\Orders\CreatePosOrderAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SoftDeleteStatus;
use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Mcp\Request;

class PosController extends Controller
{
    /**
     * Display the point of sale page.
     */
    public function index(): View
    {
        $products = Product::query()
            ->with(['category', 'unit'])
            ->where('status', SoftDeleteStatus::Active->value)
            ->orderBy('name')
            ->get();

        $customers = Customer::query()
            ->where('status', SoftDeleteStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pos.index', [
            'products' => $products,
            'customers' => $customers,
        ]);
    }

    /**
     * Process checkout for the POS cart.
     */
    public function checkout(CheckoutRequest $request, CreatePosOrderAction $createPosOrder): JsonResponse
    {
        $cashier = $request->user();

        if ($cashier === null) {
            abort(401);
        }

        $receipt = $createPosOrder->execute($request->validated(), $cashier);

        return response()->json($receipt);
    }

    /**
     * Check KHQR payment status by md5 reference.
     */
    public function checkKhqr(string $reference): JsonResponse
    {
        $payment = Payment::with('order')
            ->where('reference', $reference)
            ->firstOrFail();

        if ($payment->order?->status === OrderStatus::Cancelled->value) {
            return response()->json([
                'id' => $payment->id,
                'reference' => $payment->reference,
                'status' => OrderStatus::Cancelled->value,
                'message' => 'Order cancelled cannot make payment.',
            ], 422);
        }

        if ($payment->status === PaymentStatus::Paid->value) {
            if ($payment->order && $payment->order->status === OrderStatus::Pending->value) {
                $payment->order->update([
                    'status' => OrderStatus::Completed->value,
                ]);
            }

            return response()->json([
                'id' => $payment->id,
                'reference' => $payment->reference,
                'status' => PaymentStatus::Paid->value,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ]);
        }

        if ($payment->status === PaymentStatus::Failed->value) {
            return response()->json([
                'id' => $payment->id,
                'reference' => $payment->reference,
                'status' => PaymentStatus::Failed->value,
                'message' => 'Payment failed.',
            ], 422);
        }

        $token = trim((string) config('services.bakong.token'));
        if ($token === '') {
            Log::warning('KHQR check skipped: BAKONG_TOKEN is not configured.');

            return response()->json([
                'id' => $payment->id,
                'reference' => $payment->reference,
                'status' => $payment->status,
            ]);
        }

        $baseUrl = rtrim((string) config('services.bakong.base_url', 'https://api-bakong.nbc.gov.kh'), '/');

        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->withToken($token)
                ->post($baseUrl . '/v1/check_transaction_by_md5', [
                    'md5' => $payment->reference,
                ]);

            if ($response->successful()) {
                $responseCode = $response->json('responseCode');
                if ($responseCode === 0 || $responseCode === '0') {
                    $paidAt = DB::transaction(function () use ($payment) {
                        $lockedPayment = Payment::query()
                            ->with('order')
                            ->whereKey($payment->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $lockedPayment) {
                            return null;
                        }

                        $paidAt = $lockedPayment->paid_at ?? now();

                        if ($lockedPayment->status !== PaymentStatus::Paid->value) {
                            $lockedPayment->update([
                                'status' => PaymentStatus::Paid->value,
                                'paid_at' => $paidAt,
                            ]);
                        }

                        if ($lockedPayment->order && $lockedPayment->order->status === OrderStatus::Pending->value) {
                            $lockedPayment->order->update([
                                'status' => OrderStatus::Completed->value,
                            ]);
                        }

                        return $paidAt;
                    });

                    return response()->json([
                        'id' => $payment->id,
                        'reference' => $payment->reference,
                        'status' => PaymentStatus::Paid->value,
                        'paid_at' => $paidAt?->toIso8601String(),
                    ]);
                }
            } else {
                Log::warning('KHQR check returned unexpected HTTP status.', [
                    'status' => $response->status(),
                    'reference' => $payment->reference,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('KHQR check failed: ' . $e->getMessage());
        }

        return response()->json([
            'id' => $payment->id,
            'reference' => $payment->reference,
            'status' => $payment->status,
        ]);
    }
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ]);

        $code = trim($validated['code']);

        $product = Product::query()
            ->with('unit')
            ->where('barcode', $code)
            ->orWhere('sku', $code)
            ->first();

        if ($product === null) {
            return response()->json(['message' => __('Product not found.')], 404);
        }

        return response()->json(['product' => $product]);
    }
}
