<?php

namespace App\Strategies;

use App\Contracts\PaymentProcessor;
use App\Helper\KHQRBakongPayment;
use Override;

class KHQRPaymentStrategy implements PaymentProcessor
{
    #[Override]
    public function process(float $total, array $data): array
    {

        $response = KHQRBakongPayment::generate($total, $data['id']);

        return [
            'status' => 'pending',
            'amount' => $total,
            'received' => 0,
            'change' => 0,
            'reference' => null,
            'paid_at' => null,
        ];
    }
}
