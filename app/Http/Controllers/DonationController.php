<?php

namespace App\Http\Controllers;

use App\Enums\CampaignStatus;
use App\Enums\DonationStatus;
use App\Http\Requests\CreateDonationOrderRequest;
use App\Models\Campaign;
use App\Models\Donation;
use App\Services\DonationProcessor;
use App\Services\RazorpayClient;
use App\Services\RazorpayException;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DonationController extends Controller
{
    /**
     * POST /donations/create-order
     *
     * Checkpoint 1 of the cap logic: nothing is ever charged until the server has
     * checked the campaign is open and the amount fits what is left. Every donation
     * goes through a server-created gateway order (no static UPI QR for campaigns).
     */
    public function createOrder(CreateDonationOrderRequest $request, RazorpayClient $razorpay): JsonResponse
    {
        $data = $request->validated();
        $campaign = Campaign::query()->findOrFail($data['campaign_id']);
        $amount = (int) $data['amount_paise'];

        // A campaign that has hit its goal is flipped to CAPPED here too, in case the
        // webhook that should have done it has not arrived yet.
        if (
            $campaign->status === CampaignStatus::Active
            && ! $campaign->allow_overfunding
            && $campaign->remaining_amount_paise <= 0
        ) {
            $campaign->forceFill(['status' => CampaignStatus::Capped])->save();
        }

        if (! $campaign->is_accepting_donations) {
            return response()->json([
                'error' => 'CAMPAIGN_CLOSED',
                'message' => 'This campaign is closed or has reached its goal.',
            ], 400);
        }

        if (! $campaign->allow_overfunding && $amount > $campaign->remaining_amount_paise) {
            return response()->json([
                'error' => 'EXCEEDS_REMAINING_CAP',
                'max_allowed_paise' => $campaign->remaining_amount_paise,
                'message' => 'Only '.Money::inr($campaign->remaining_amount_paise).' is needed to reach this goal. '
                    .'You can donate that amount instead.',
            ], 409);
        }

        if ($amount < $campaign->minimumDonationPaise()) {
            return response()->json([
                'error' => 'BELOW_MINIMUM',
                'minimum_paise' => $campaign->minimumDonationPaise(),
                'message' => 'The minimum donation is '.Money::inr($campaign->minimumDonationPaise()).'.',
            ], 422);
        }

        if (! $razorpay->isConfigured()) {
            Log::error('Razorpay credentials are missing; cannot create a donation order.');

            return response()->json([
                'error' => 'GATEWAY_NOT_CONFIGURED',
                'message' => 'Online donations are not available right now. Please try again later.',
            ], 503);
        }

        try {
            $order = $razorpay->createOrder(
                $amount,
                'AVBD'.now()->format('ymdHis').strtoupper(Str::random(4)),
                ['campaign_id' => (string) $campaign->id, 'campaign' => Str::limit($campaign->slug, 60, '')],
            );
        } catch (RazorpayException $e) {
            Log::error('Razorpay order creation failed', ['error' => $e->getMessage(), 'campaign_id' => $campaign->id]);

            return response()->json([
                'error' => 'GATEWAY_ERROR',
                'message' => 'We could not start the payment. Please try again in a moment.',
            ], 502);
        }

        $donation = Donation::create([
            'campaign_id' => $campaign->id,
            'gateway_order_id' => $order['id'],
            'donor_name' => $data['donor_name'],
            'donor_email' => $data['donor_email'],
            'donor_phone' => substr(preg_replace('/\D/', '', $data['donor_phone']), -10),
            'donor_address' => $data['donor_address'],
            'donor_pincode' => $data['donor_pincode'],
            'donor_pan' => $data['donor_pan'] ?? null,
            'needs_80g' => (bool) $data['needs_80g'],
            'indian_citizen_declared' => true,
            'amount_paise' => $amount,
            'status' => DonationStatus::Pending,
        ]);

        return response()->json([
            'key' => $razorpay->keyId(),
            'order_id' => $order['id'],
            'amount' => $amount,
            'currency' => 'INR',
            'name' => config('fundraising.organisation_name'),
            'description' => Str::limit($campaign->title, 120),
            'prefill' => [
                'name' => $donation->donor_name,
                'email' => $donation->donor_email,
                'contact' => $donation->donor_phone,
            ],
        ]);
    }

    /**
     * POST /donations/verify
     *
     * Called by the browser after Razorpay Checkout succeeds. The webhook is the source
     * of truth, but it cannot reach a local dev server and can lag, so we also confirm
     * the payment ourselves: check the checkout signature, then ask Razorpay for the
     * payment and only count it if it is really captured.
     */
    public function verify(Request $request, RazorpayClient $razorpay, DonationProcessor $processor): JsonResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        if (! $razorpay->verifyCheckoutSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return response()->json(['error' => 'INVALID_SIGNATURE', 'message' => 'Payment could not be verified.'], 400);
        }

        try {
            $payment = $razorpay->fetchPayment($data['razorpay_payment_id']);
        } catch (RazorpayException $e) {
            Log::warning('Could not fetch payment for verification; leaving it to the webhook', ['error' => $e->getMessage()]);

            return response()->json(['status' => DonationStatus::Pending->value], 202);
        }

        if (($payment['order_id'] ?? null) !== $data['razorpay_order_id']) {
            return response()->json(['error' => 'ORDER_MISMATCH', 'message' => 'Payment could not be verified.'], 400);
        }

        if (($payment['status'] ?? null) !== 'captured') {
            // Authorised but not captured yet: the webhook finishes it when it is.
            return response()->json(['status' => DonationStatus::Pending->value], 202);
        }

        $donation = $processor->markSuccess(
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            (int) ($payment['amount'] ?? 0),
            $payment['method'] ?? null,
            $payment,
        );

        if (! $donation) {
            return response()->json(['error' => 'PAYMENT_MISMATCH', 'message' => 'Payment could not be matched to a donation.'], 409);
        }

        return response()->json([
            'status' => $donation->status->value,
            'receipt_number' => $donation->receipt_number,
        ]);
    }

    /** GET /donations/{orderId}/status - lets the page poll until the webhook lands. */
    public function status(string $orderId): JsonResponse
    {
        $donation = Donation::query()->where('gateway_order_id', $orderId)->firstOrFail();

        return response()->json([
            'status' => $donation->status->value,
            'receipt_number' => $donation->status === DonationStatus::Success ? $donation->receipt_number : null,
        ]);
    }
}
