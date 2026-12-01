<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Covers the go-live checklist in FUNDRAISING.md: boundary cap, over-cap refusal, PAN
 * validation, webhook signature / idempotency, receipt numbering. Razorpay is faked, so
 * no network or real keys are needed.
 */
class FundraisingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.razorpay.key_id' => 'rzp_test_key',
            'services.razorpay.key_secret' => 'checkout-secret',
            'services.razorpay.webhook_secret' => 'webhook-secret',
        ]);
    }

    private function campaign(array $overrides = []): Campaign
    {
        $campaign = new Campaign(array_merge([
            'slug' => 'test-drive',
            'title' => 'Test Drive',
            'goal_amount_paise' => 50000, // Rs 500
            'status' => CampaignStatus::Active,
        ], $overrides));
        $campaign->save();

        return $campaign;
    }

    private function donor(Campaign $campaign, int $paise, array $overrides = []): array
    {
        return array_merge([
            'campaign_id' => $campaign->id,
            'amount_paise' => $paise,
            'donor_name' => 'Asha Patil',
            'donor_email' => 'asha@example.com',
            'donor_phone' => '9876543210',
            'donor_address' => '12 Main Road, Dhantoli, Nagpur, Maharashtra',
            'donor_pincode' => '440012',
            'needs_80g' => true,
            'donor_pan' => 'ABCDE1234F',
            'indian_citizen_declaration' => true,
        ], $overrides);
    }

    private function fakeOrder(string $orderId = 'order_TEST1'): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => $orderId, 'currency' => 'INR'], 200),
        ]);
    }

    private function sendWebhook(string $event, string $orderId, string $paymentId, int $amount, ?string $signature = null)
    {
        $body = json_encode([
            'event' => $event,
            'payload' => ['payment' => ['entity' => [
                'id' => $paymentId, 'order_id' => $orderId, 'amount' => $amount, 'method' => 'upi', 'status' => 'captured',
            ]]],
        ]);
        $signature ??= hash_hmac('sha256', $body, 'webhook-secret');

        return $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $body);
    }

    public function test_money_formats_with_indian_grouping(): void
    {
        $this->assertSame('₹1,50,000', Money::inr(15000000));
        $this->assertSame('₹1,23,456.78', Money::inr(12345678));
        $this->assertSame('₹500', Money::inr(50000));
        $this->assertSame('₹0', Money::inr(0));
        $this->assertSame('₹9.99', Money::inr(999));
    }

    public function test_creating_an_order_saves_a_pending_donation(): void
    {
        $campaign = $this->campaign();
        $this->fakeOrder();

        $this->postJson('/donations/create-order', $this->donor($campaign, 10000))
            ->assertOk()
            ->assertJsonPath('order_id', 'order_TEST1')
            ->assertJsonPath('amount', 10000);

        $donation = Donation::firstOrFail();
        $this->assertSame(DonationStatus::Pending, $donation->status);
        $this->assertSame('ABCDE1234F', $donation->donor_pan);
        $this->assertNotSame('ABCDE1234F', $donation->getRawOriginal('donor_pan')); // stored encrypted
    }

    public function test_over_cap_order_is_refused_with_409(): void
    {
        $campaign = $this->campaign();
        $campaign->forceFill(['raised_amount_paise' => 30000])->save(); // Rs 200 remaining
        Http::fake();

        $this->postJson('/donations/create-order', $this->donor($campaign, 50000))
            ->assertStatus(409)
            ->assertJsonPath('error', 'EXCEEDS_REMAINING_CAP')
            ->assertJsonPath('max_allowed_paise', 20000);

        Http::assertNothingSent();
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_last_few_rupees_can_still_be_donated_below_the_minimum(): void
    {
        $campaign = $this->campaign();
        $campaign->forceFill(['raised_amount_paise' => 49950])->save(); // Rs 0.50 remaining
        $this->fakeOrder();

        $this->postJson('/donations/create-order', $this->donor($campaign, 50))->assertOk();
    }

    public function test_amount_below_the_minimum_is_refused(): void
    {
        $campaign = $this->campaign();
        Http::fake();

        $this->postJson('/donations/create-order', $this->donor($campaign, 5000))
            ->assertStatus(422)
            ->assertJsonPath('error', 'BELOW_MINIMUM');
    }

    public function test_invalid_pan_is_rejected_before_any_payment_is_started(): void
    {
        $campaign = $this->campaign();
        Http::fake();

        $this->postJson('/donations/create-order', $this->donor($campaign, 10000, ['donor_pan' => 'NOT-A-PAN']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('donor_pan');

        $this->postJson('/donations/create-order', $this->donor($campaign, 10000, ['donor_pan' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('donor_pan');

        Http::assertNothingSent();
    }

    public function test_pan_is_optional_when_no_80g_certificate_is_wanted(): void
    {
        $campaign = $this->campaign();
        $this->fakeOrder();

        $this->postJson('/donations/create-order', $this->donor($campaign, 10000, ['needs_80g' => false, 'donor_pan' => null]))
            ->assertOk();
    }

    public function test_citizen_declaration_is_required(): void
    {
        $campaign = $this->campaign();
        Http::fake();

        $this->postJson('/donations/create-order', $this->donor($campaign, 10000, ['indian_citizen_declaration' => false]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('indian_citizen_declaration');
    }

    public function test_paying_the_exact_goal_caps_the_campaign_and_hides_the_form(): void
    {
        $campaign = $this->campaign();
        $this->fakeOrder('order_FULL');
        $this->postJson('/donations/create-order', $this->donor($campaign, 50000))->assertOk();

        $this->sendWebhook('payment.captured', 'order_FULL', 'pay_FULL', 50000)->assertOk();

        $campaign->refresh();
        $this->assertSame(50000, $campaign->raised_amount_paise);
        $this->assertSame(CampaignStatus::Capped, $campaign->status);

        $donation = Donation::firstOrFail();
        $this->assertSame(DonationStatus::Success, $donation->status);
        $this->assertSame('UPI', $donation->payment_mode);
        $this->assertMatchesRegularExpression('#^AVB/\d{4}-\d{2}/0001$#', $donation->receipt_number);

        $this->get('/campaigns/test-drive')
            ->assertOk()
            ->assertSee('100% Goal Reached!')
            ->assertDontSee('id="donate-form"', false);

        $this->postJson('/donations/create-order', $this->donor($campaign, 10000))
            ->assertStatus(400)
            ->assertJsonPath('error', 'CAMPAIGN_CLOSED');
    }

    public function test_a_repeated_webhook_is_only_counted_once(): void
    {
        $campaign = $this->campaign(['goal_amount_paise' => 500000]);
        $this->fakeOrder('order_ONCE');
        $this->postJson('/donations/create-order', $this->donor($campaign, 10000))->assertOk();

        $this->sendWebhook('payment.captured', 'order_ONCE', 'pay_ONCE', 10000)->assertOk();
        $this->sendWebhook('payment.captured', 'order_ONCE', 'pay_ONCE', 10000)->assertOk();

        $this->assertSame(10000, $campaign->fresh()->raised_amount_paise);
        $this->assertSame(1, Donation::where('status', DonationStatus::Success->value)->count());
    }

    public function test_webhook_with_a_bad_signature_is_rejected(): void
    {
        $campaign = $this->campaign();
        $this->fakeOrder('order_BAD');
        $this->postJson('/donations/create-order', $this->donor($campaign, 10000))->assertOk();

        $this->sendWebhook('payment.captured', 'order_BAD', 'pay_BAD', 10000, 'not-the-signature')->assertStatus(401);

        $this->assertSame(0, $campaign->fresh()->raised_amount_paise);
        $this->assertSame(DonationStatus::Pending, Donation::firstOrFail()->status);
    }

    public function test_webhook_with_a_different_amount_is_not_counted(): void
    {
        $campaign = $this->campaign();
        $this->fakeOrder('order_AMT');
        $this->postJson('/donations/create-order', $this->donor($campaign, 10000))->assertOk();

        $this->sendWebhook('payment.captured', 'order_AMT', 'pay_AMT', 99999)->assertOk();

        $this->assertSame(0, $campaign->fresh()->raised_amount_paise);
        $this->assertSame(DonationStatus::Pending, Donation::firstOrFail()->status);
    }

    public function test_receipt_numbers_are_sequential_across_campaigns(): void
    {
        $a = $this->campaign(['slug' => 'a', 'title' => 'A', 'goal_amount_paise' => 500000]);
        $b = $this->campaign(['slug' => 'b', 'title' => 'B', 'goal_amount_paise' => 500000]);

        $this->fakeOrder('order_A');
        $this->postJson('/donations/create-order', $this->donor($a, 10000))->assertOk();
        $this->fakeOrder('order_B');
        $this->postJson('/donations/create-order', $this->donor($b, 10000))->assertOk();

        $this->sendWebhook('payment.captured', 'order_A', 'pay_A', 10000)->assertOk();
        $this->sendWebhook('payment.captured', 'order_B', 'pay_B', 10000)->assertOk();

        $this->assertMatchesRegularExpression('#/0001$#', Donation::where('gateway_order_id', 'order_A')->value('receipt_number'));
        $this->assertMatchesRegularExpression('#/0002$#', Donation::where('gateway_order_id', 'order_B')->value('receipt_number'));
    }

    public function test_checkout_verify_confirms_a_captured_payment(): void
    {
        $campaign = $this->campaign(['goal_amount_paise' => 500000]);
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_V'], 200),
            'api.razorpay.com/v1/payments/*' => Http::response([
                'id' => 'pay_V', 'order_id' => 'order_V', 'status' => 'captured', 'amount' => 10000, 'method' => 'card',
            ], 200),
        ]);
        $this->postJson('/donations/create-order', $this->donor($campaign, 10000))->assertOk();

        $this->postJson('/donations/verify', [
            'razorpay_order_id' => 'order_V',
            'razorpay_payment_id' => 'pay_V',
            'razorpay_signature' => hash_hmac('sha256', 'order_V|pay_V', 'checkout-secret'),
        ])->assertOk()->assertJsonPath('status', 'success');

        $this->assertSame(10000, $campaign->fresh()->raised_amount_paise);

        $this->postJson('/donations/verify', [
            'razorpay_order_id' => 'order_V',
            'razorpay_payment_id' => 'pay_V',
            'razorpay_signature' => 'forged',
        ])->assertStatus(400);
    }

    public function test_draft_campaigns_are_not_public(): void
    {
        $this->campaign(['status' => CampaignStatus::Draft]);

        $this->get('/campaigns/test-drive')->assertNotFound();
    }

    public function test_active_campaign_page_shows_the_donation_form(): void
    {
        $this->campaign();

        $this->get('/campaigns/test-drive')
            ->assertOk()
            ->assertSee('id="donate-form"', false)
            ->assertSee('₹500');
    }
}
