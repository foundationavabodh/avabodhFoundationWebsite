<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Minimal Razorpay REST client (Orders + Payments) and the two HMAC-SHA256 checks the
 * flow needs. Talks to the API through Laravel's HTTP client, so no SDK is required.
 * Credentials come from config/services.php (RAZORPAY_KEY_ID / _KEY_SECRET /
 * _WEBHOOK_SECRET in .env).
 */
class RazorpayClient
{
    private const BASE_URL = 'https://api.razorpay.com/v1';

    public function isConfigured(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }

    /** Public key id, safe to hand to the browser (Checkout.js needs it). */
    public function keyId(): string
    {
        return (string) config('services.razorpay.key_id');
    }

    /**
     * Create an order for $amountPaise. Returns the decoded Razorpay order
     * (its "id" is what the browser checkout needs).
     *
     * @param  array<string, scalar>  $notes
     * @return array<string, mixed>
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        return $this->request('post', '/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => $receipt,
            'notes' => $notes,
        ]);
    }

    /** @return array<string, mixed> */
    public function fetchPayment(string $paymentId): array
    {
        return $this->request('get', '/payments/'.rawurlencode($paymentId));
    }

    /** Checkout success callback: HMAC_SHA256(order_id|payment_id, key_secret). */
    public function verifyCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.key_secret');
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    /** Webhook: HMAC_SHA256(raw request body, webhook secret) in X-Razorpay-Signature. */
    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        // Never accept an unsigned webhook just because the secret is not configured.
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $body = []): array
    {
        if (! $this->isConfigured()) {
            throw new RazorpayException('Razorpay credentials are not configured.');
        }

        try {
            $http = Http::withBasicAuth($this->keyId(), (string) config('services.razorpay.key_secret'))
                ->acceptJson()
                ->timeout(15);

            $response = $method === 'post'
                ? $http->asJson()->post(self::BASE_URL.$path, $body)
                : $http->get(self::BASE_URL.$path);
        } catch (ConnectionException $e) {
            throw new RazorpayException('Could not reach Razorpay: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new RazorpayException(
                'Razorpay request failed ('.$response->status().'): '
                .(string) data_get($response->json(), 'error.description', $response->body())
            );
        }

        return (array) $response->json();
    }
}
