<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XenditService
{
    protected string $secretKey;

    public function __construct()
    {
        $this->secretKey = (string) (config('services.xendit.secret_key') ?? '');
    }

    /**
     * Create a dynamic QRIS code for payment using Xendit QR Codes API.
     *
     * @param string $referenceId The internal order reference (external_id in Xendit context)
     * @param float $amount The amount to charge
     * @return array
     * @throws \Exception
     */
    public function createQris(string $referenceId, float $amount): array
    {
        if (empty($this->secretKey)) {
            Log::warning('Xendit Secret Key is not configured. Returning fallback mock QRIS payload.');
            return [
                'id' => 'mock-qr-' . uniqid(),
                'qr_string' => '00020101021226300016ID.CO.XENDIT.WWW01189360000200000123455204000053033605802ID5911POS APP MOCK6007Jakarta6105123456304ABCD',
                'status' => 'ACTIVE'
            ];
        }

        try {
            $response = Http::withBasicAuth($this->secretKey, '')
                ->withHeaders([
                    'api-version' => '2022-07-31'
                ])
                ->post('https://api.xendit.co/qr_codes', [
                    'reference_id' => $referenceId,
                    'type' => 'DYNAMIC',
                    'currency' => 'IDR',
                    'amount' => $amount,
                ]);

            if ($response->failed()) {
                Log::error('Xendit QR Code creation failed', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                    'reference_id' => $referenceId,
                ]);
                throw new \Exception('Failed to create QRIS payment with Xendit: ' . ($response->json('message') ?? $response->body()));
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::error('Xendit API Exception: ' . $e->getMessage());
            throw new \Exception('Xendit integration error: ' . $e->getMessage());
        }
    }
}
