<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->khqrMethod = PaymentMethod::firstOrCreate(
        ['code' => 'khqr'],
        ['name' => 'KHQR', 'is_enable' => true]
    );
    if (! $this->khqrMethod->is_enable) {
        $this->khqrMethod->update(['is_enable' => true]);
    }
});

test('authenticated cashier can checkout with khqr and receive qr payload', function (): void {
    config()->set('services.bakong.account_id', 'merchant@aclb');
    config()->set('services.bakong.merchant_name', 'CHAMREUN VIRA');
    config()->set('services.bakong.merchant_city', 'Phnom Penh');
    config()->set('services.bakong.mobile_number', '85512345678');

    $product = Product::factory()->create([
        'price' => 10.00,
        'cost' => 6.00,
        'stock' => 25,
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
        'customer_id' => null,
        'discount_percent' => 0,
        'payment_method' => 'khqr',
        'amount_received' => null,
    ]);

    $response->assertOk()
        ->assertJsonPath('receipt.method', 'khqr')
        ->assertJsonPath('receipt.paymentStatus', PaymentStatus::Pending->value)
        ->assertJsonPath('receipt.orderStatus', OrderStatus::Pending->value)
        ->assertJsonPath('receipt.khqr.merchant_name', 'CHAMREUN VIRA')
        ->assertJsonStructure([
            'receipt' => [
                'number',
                'total',
                'khqr' => ['order_id', 'qr_string', 'qr_expiry', 'reference', 'merchant_name'],
            ],
            'stock',
        ]);

    $reference = $response->json('receipt.khqr.reference');
    $qrString = $response->json('receipt.khqr.qr_string');

    expect($reference)->toBeString()->toHaveLength(32)
        ->and($qrString)->toBeString()->not->toBeEmpty()
        ->and(md5($qrString))->toBe($reference);

    $payment = Payment::where('reference', $reference)->first();
    expect($payment)->not->toBeNull()
        ->and($payment->status)->toBe(PaymentStatus::Pending->value)
        ->and($payment->order->status)->toBe(OrderStatus::Pending->value);
});

test('khqr checkout returns validation error when bakong account id is missing', function (): void {
    config()->set('services.bakong.account_id', '');
    Setting::set('khqr.bakong_id', '');

    $product = Product::factory()->create([
        'price' => 5.00,
        'cost' => 2.00,
        'stock' => 10,
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
        'customer_id' => null,
        'discount_percent' => 0,
        'payment_method' => 'khqr',
        'amount_received' => null,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['payment_method']);

    expect(Order::count())->toBe(0);
});

test('khqr check requires authentication', function (): void {
    $this->getJson(route('pos.khqr.check', 'some-md5'))
        ->assertUnauthorized();
});

test('khqr check keeps pending status when bakong reports unpaid', function (): void {
    Http::preventStrayRequests();
    config()->set('services.bakong.token', 'test-bakong-token');
    config()->set('services.bakong.base_url', 'https://api-bakong.nbc.gov.kh');

    Http::fake([
        'https://api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
            'responseCode' => 1,
            'responseMessage' => 'Transaction could not be found.',
            'data' => null,
        ], 200),
    ]);

    $order = Order::factory()->create([
        'cashier_id' => $this->user->id,
        'status' => OrderStatus::Pending->value,
    ]);
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'payment_method_id' => $this->khqrMethod->id,
        'reference' => md5('pending-tx'),
        'status' => PaymentStatus::Pending->value,
        'paid_at' => null,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('pos.khqr.check', $payment->reference));

    $response->assertOk()
        ->assertJson([
            'id' => $payment->id,
            'reference' => $payment->reference,
            'status' => PaymentStatus::Pending->value,
        ]);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending->value)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending->value);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api-bakong.nbc.gov.kh/v1/check_transaction_by_md5'
        && $request->hasHeader('Authorization', 'Bearer test-bakong-token')
        && $request['md5'] === $payment->reference);
});

test('khqr check marks payment paid and order completed when bakong confirms transaction', function (): void {
    Http::preventStrayRequests();
    config()->set('services.bakong.token', 'test-bakong-token');
    config()->set('services.bakong.base_url', 'https://api-bakong.nbc.gov.kh');

    Http::fake([
        'https://api-bakong.nbc.gov.kh/v1/check_transaction_by_md5' => Http::response([
            'responseCode' => 0,
            'responseMessage' => 'Success',
            'data' => ['hash' => 'abc123'],
        ], 200),
    ]);

    $order = Order::factory()->create([
        'cashier_id' => $this->user->id,
        'status' => OrderStatus::Pending->value,
    ]);
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'payment_method_id' => $this->khqrMethod->id,
        'reference' => md5('paid-tx'),
        'status' => PaymentStatus::Pending->value,
        'paid_at' => null,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('pos.khqr.check', $payment->reference));

    $response->assertOk()
        ->assertJson([
            'id' => $payment->id,
            'reference' => $payment->reference,
            'status' => PaymentStatus::Paid->value,
        ]);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid->value)
        ->and($payment->fresh()->paid_at)->not->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::Completed->value);
});

test('khqr check rejects cancelled order without calling bakong api', function (): void {
    Http::preventStrayRequests();

    $order = Order::factory()->create([
        'cashier_id' => $this->user->id,
        'status' => OrderStatus::Cancelled->value,
    ]);
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'payment_method_id' => $this->khqrMethod->id,
        'reference' => md5('cancelled-tx'),
        'status' => PaymentStatus::Pending->value,
        'paid_at' => null,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('pos.khqr.check', $payment->reference));

    $response->assertStatus(422)
        ->assertJson([
            'status' => OrderStatus::Cancelled->value,
            'message' => 'Order cancelled cannot make payment.',
        ]);

    Http::assertNothingSent();
});
