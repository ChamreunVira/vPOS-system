<?php

namespace App\Helper;

use App\Models\Setting;
use Illuminate\Validation\ValidationException;
use KHQR\BakongKHQR;
use KHQR\Exceptions\KHQRException;
use KHQR\Helpers\EMV;
use KHQR\Helpers\KHQRData;
use KHQR\Models\IndividualInfo;

class KHQRBakongPayment
{
    /**
     * Generate a dynamic Bakong KHQR payload and MD5 reference for an order.
     *
     * @return array{qr: string, md5: string, merchant_name: string, expires_at: string}
     */
    public static function generate(float $amount, string $orderNumber): array
    {
        $bakongAccountId = trim((string) (Setting::get('khqr.bakong_id') ?: config('services.bakong.account_id')));
        $merchantName = trim((string) (Setting::get('khqr.account_name') ?: config('services.bakong.merchant_name') ?: config('vpos.store', 'vPOS')));
        $merchantCity = trim((string) (Setting::get('khqr.merchant_city') ?: config('services.bakong.merchant_city', 'Phnom Penh')));
        $mobileNumber = trim((string) config('services.bakong.mobile_number', ''));
        $storeLabel = trim((string) config('vpos.store', 'vPOS'));

        if ($bakongAccountId === '') {
            throw ValidationException::withMessages([
                'payment_method' => 'KHQR Bakong account ID is not configured.',
            ]);
        }

        $expiresAt = now()->addMinutes(5);
        $expirationMs = (string) ($expiresAt->getTimestampMs());

        $merchantName = mb_substr($merchantName !== '' ? $merchantName : 'vPOS', 0, EMV::INVALID_LENGTH_MERCHANT_NAME, 'UTF-8');
        $merchantCity = mb_substr($merchantCity !== '' ? $merchantCity : 'Phnom Penh', 0, EMV::INVALID_LENGTH_MERCHANT_CITY, 'UTF-8');
        $billNumber = mb_substr($orderNumber !== '' ? $orderNumber : 'POS-'.now()->timestamp, 0, EMV::INVALID_LENGTH_BILL_NUMBER, 'UTF-8');
        $storeLabel = $storeLabel !== '' ? mb_substr($storeLabel, 0, EMV::INVALID_LENGTH_STORE_LABEL, 'UTF-8') : null;
        $mobileNumber = $mobileNumber !== '' ? mb_substr($mobileNumber, 0, EMV::INVALID_LENGTH_MOBILE_NUMBER, 'UTF-8') : null;

        try {
            $individualInfo = new IndividualInfo(
                bakongAccountID: $bakongAccountId,
                merchantName: $merchantName,
                merchantCity: $merchantCity,
                currency: KHQRData::CURRENCY_USD,
                amount: round($amount, 2),
                billNumber: $billNumber,
                storeLabel: $storeLabel,
                mobileNumber: $mobileNumber,
                purposeOfTransaction: 'Purchase product.',
                expirationTimestamp: $expirationMs,
            );

            $response = BakongKHQR::generateIndividual($individualInfo);
        } catch (KHQRException $e) {
            throw ValidationException::withMessages([
                'payment_method' => 'Failed to generate KHQR code: '.$e->getMessage(),
            ]);
        }

        if (($response->status['code'] ?? null) === 0 && is_array($response->data)) {
            return [
                'qr' => (string) $response->data['qr'],
                'md5' => (string) $response->data['md5'],
                'merchant_name' => $merchantName,
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        }

        throw ValidationException::withMessages([
            'payment_method' => 'Failed to generate KHQR code.',
        ]);
    }
}
