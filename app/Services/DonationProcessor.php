<?php

namespace App\Services;

use App\Enums\CampaignStatus;
use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The one place a donation becomes SUCCESS and money is added to a campaign.
 *
 * Both the Razorpay webhook and the browser's post-checkout verify call use it, so a
 * payment is counted exactly once whichever arrives first (or both).
 *
 * Concurrency: the campaign row is locked (SELECT ... FOR UPDATE) for the whole
 * transaction, so simultaneous payments are applied one after another and the
 * "raised >= goal -> CAPPED" check always sees the previous total.
 */
class DonationProcessor
{
    /**
     * Mark the donation for $orderId as paid. Returns the donation, or null when the
     * order is unknown or the amount does not match what we asked the gateway to charge
     * (logged, never counted).
     *
     * @param  array<string, mixed>  $gatewayPayload  stored for audit
     */
    public function markSuccess(
        string $orderId,
        string $paymentId,
        int $amountPaise,
        ?string $method = null,
        array $gatewayPayload = [],
    ): ?Donation {
        // Idempotency: gateways retry webhooks, and verify + webhook can both fire.
        $already = Donation::query()
            ->where('gateway_payment_id', $paymentId)
            ->where('status', DonationStatus::Success->value)
            ->first();
        if ($already) {
            return $already;
        }

        $donation = Donation::query()->where('gateway_order_id', $orderId)->first();
        if (! $donation) {
            Log::warning('Payment received for an unknown order', ['order_id' => $orderId, 'payment_id' => $paymentId]);

            return null;
        }

        if ($donation->status === DonationStatus::Success) {
            return $donation;
        }

        if ($amountPaise !== (int) $donation->amount_paise) {
            Log::error('Payment amount does not match the donation order', [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'expected_paise' => $donation->amount_paise,
                'received_paise' => $amountPaise,
            ]);

            return null;
        }

        return DB::transaction(function () use ($donation, $paymentId, $method, $gatewayPayload) {
            // Lock order is always campaign -> donation -> receipt counter.
            $campaign = Campaign::query()->lockForUpdate()->findOrFail($donation->campaign_id);
            $donation = Donation::query()->lockForUpdate()->findOrFail($donation->id);

            if ($donation->status === DonationStatus::Success) {
                return $donation; // another request finished it while we waited for the lock
            }

            $newRaised = (int) $campaign->raised_amount_paise + (int) $donation->amount_paise;
            $crossedCap = ! $campaign->allow_overfunding && $newRaised > (int) $campaign->goal_amount_paise;

            $donation->forceFill([
                'status' => DonationStatus::Success,
                'gateway_payment_id' => $paymentId,
                'payment_mode' => $this->paymentMode($method),
                'receipt_number' => $this->nextReceiptNumber(),
                'exceeded_cap' => $crossedCap,
                'gateway_response' => $gatewayPayload ?: null,
                'paid_at' => now(),
            ])->save();

            $campaign->forceFill(['raised_amount_paise' => $newRaised]);
            if (
                $campaign->status === CampaignStatus::Active
                && ! $campaign->allow_overfunding
                && $newRaised >= (int) $campaign->goal_amount_paise
            ) {
                $campaign->status = CampaignStatus::Capped;
            }
            $campaign->save();

            return $donation;
        });
    }

    /**
     * A failed attempt only ever flips a PENDING donation; it never touches one that
     * has already succeeded.
     *
     * @param  array<string, mixed>  $gatewayPayload
     */
    public function markFailed(string $orderId, ?string $paymentId = null, array $gatewayPayload = []): void
    {
        Donation::query()
            ->where('gateway_order_id', $orderId)
            ->where('status', DonationStatus::Pending->value)
            ->update([
                'status' => DonationStatus::Failed->value,
                'gateway_payment_id' => null,
                'gateway_response' => $gatewayPayload ? json_encode($gatewayPayload) : null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Next sequential receipt number for the current Indian financial year
     * (1 April - 31 March), e.g. AVB/2026-27/0001. Must run inside a transaction: the
     * counter row is locked so two simultaneous payments can never get the same number
     * (the unique index on donations.receipt_number is the backstop).
     */
    public function nextReceiptNumber(): string
    {
        $fy = $this->financialYear();

        DB::table('receipt_counters')->insertOrIgnore(['financial_year' => $fy, 'last_number' => 0]);

        $row = DB::table('receipt_counters')->where('financial_year', $fy)->lockForUpdate()->first();
        $next = (int) $row->last_number + 1;

        DB::table('receipt_counters')->where('financial_year', $fy)->update(['last_number' => $next]);

        return sprintf('AVB/%s/%04d', $fy, $next);
    }

    /** "2026-27" for any date between 1 Apr 2026 and 31 Mar 2027 (India time). */
    public function financialYear(?\DateTimeInterface $at = null): string
    {
        $date = $at
            ? \Carbon\CarbonImmutable::instance($at)->setTimezone('Asia/Kolkata')
            : \Carbon\CarbonImmutable::now('Asia/Kolkata');

        $startYear = $date->month >= 4 ? $date->year : $date->year - 1;

        return $startYear.'-'.substr((string) ($startYear + 1), -2);
    }

    private function paymentMode(?string $method): string
    {
        return match (strtolower((string) $method)) {
            'upi' => 'UPI',
            'card' => 'CARD',
            'netbanking' => 'NETBANKING',
            '' => 'OTHER',
            default => strtoupper((string) $method),
        };
    }
}
