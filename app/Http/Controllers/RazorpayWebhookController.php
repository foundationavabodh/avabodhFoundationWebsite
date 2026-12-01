<?php

namespace App\Http\Controllers;

use App\Services\DonationProcessor;
use App\Services\RazorpayClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * POST /webhooks/razorpay (CSRF-exempt, see bootstrap/app.php). Configure it in the
 * Razorpay dashboard with the events payment.captured and payment.failed.
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayClient $razorpay, DonationProcessor $processor): Response
    {
        // The signature is computed over the exact raw body, so verify before parsing.
        $raw = $request->getContent();
        if (! $razorpay->verifyWebhookSignature($raw, $request->header('X-Razorpay-Signature'))) {
            return response('Invalid signature', 401);
        }

        $payload = json_decode($raw, true) ?: [];
        $event = (string) ($payload['event'] ?? '');
        $payment = data_get($payload, 'payload.payment.entity');

        if (! is_array($payment) || empty($payment['order_id']) || empty($payment['id'])) {
            return response('ignored', 200);
        }

        if ($event === 'payment.captured') {
            // An exception here (e.g. a database error) becomes a 500 so Razorpay retries.
            $processor->markSuccess(
                (string) $payment['order_id'],
                (string) $payment['id'],
                (int) ($payment['amount'] ?? 0),
                $payment['method'] ?? null,
                $payment,
            );
        } elseif ($event === 'payment.failed') {
            $processor->markFailed((string) $payment['order_id'], (string) $payment['id'], $payment);
        } else {
            Log::info('Razorpay webhook event ignored', ['event' => $event]);
        }

        return response('ok', 200);
    }
}
