<?php

namespace App\Strategies;

use App\Contracts\PaymentProcessor;
use App\Enums\PaymentStatus;
use App\Helper\KHQRBakongPayment;
use Override;

class KHQRPaymentStrategy implements PaymentProcessor
{
    #[Override]
    public function process(float $total, array $data): array
    {
        $orderNumber = (string) ($data['order_number'] ?? ('POS-'.now()->timestamp));
        $response = KHQRBakongPayment::generate($total, $orderNumber);

        return [
            'status' => PaymentStatus::Pending->value,
            'amount' => $total,
            'received' => 0.0,
            'change' => 0.0,
            'reference' => $response['md5'],
            'qr_string' => $response['qr'],
            'qr_expiry' => $response['expires_at'],
            'merchant_name' => $response['merchant_name'],
            'paid_at' => null,
        ];
    }
}
