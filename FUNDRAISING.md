# Fundraising campaigns with a hard goal cap

Native crowdfunding for avabodhfoundation.org: campaigns with a goal, online donations
through Razorpay (UPI, cards, net banking), and automatic closing at 100%.

**Status of this pass ("core first"):** campaigns, checkout, cap enforcement, webhook,
admin. **Not built yet:** 80G PDF receipt + email, impact updates, Form 10BD CSV export,
the legal pages (see "Still to do").

## What was built

| Area | Where |
|---|---|
| Tables (`campaigns`, `donations`, `receipt_counters`), all money in **paise** | `database/migrations/2026_11_24_*` |
| Models + computed fields (`remaining_amount_paise`, `percentage_funded`, `is_accepting_donations`) | `app/Models/Campaign.php`, `Donation.php` |
| Razorpay REST client + signature checks (no SDK needed) | `app/Services/RazorpayClient.php` |
| Cap + receipt logic (row lock, idempotency) | `app/Services/DonationProcessor.php` |
| Create order (Checkpoint 1: cap check, 409 `EXCEEDS_REMAINING_CAP`) | `DonationController@createOrder` |
| Webhook (Checkpoint 2: signature, idempotency, `FOR UPDATE`) | `RazorpayWebhookController` |
| Browser success callback (works without the webhook, e.g. on localhost) | `DonationController@verify` |
| Public pages `/campaigns`, `/campaigns/{slug}` | `resources/views/pages/campaigns/` |
| Admin: **Fundraising Campaigns**, **Donations** (read-only ledger) | `app/Filament/Admin/Resources/Campaigns`, `Donations` |
| Tests for the go-live checklist | `tests/Feature/FundraisingTest.php` |

### Routes

| Method | URL | Purpose |
|---|---|---|
| GET | `/campaigns`, `/campaigns/{slug}` | Public listing and detail page |
| GET | `/campaigns/{slug}/status` | JSON: goal, raised, remaining, % funded, accepting? |
| POST | `/donations/create-order` | Validates donor + cap, creates the Razorpay order |
| POST | `/donations/verify` | Browser callback after checkout; confirms with Razorpay |
| GET | `/donations/{orderId}/status` | Polled by the page until the payment is confirmed |
| POST | `/webhooks/razorpay` | Razorpay webhook (CSRF-exempt, HMAC-verified) |

### How the cap works

1. **Before payment:** `create-order` re-reads the campaign. Closed/capped/ended -> 400
   `CAMPAIGN_CLOSED`. Amount above what is left (and overfunding off) -> 409
   `EXCEEDS_REMAINING_CAP` with `max_allowed_paise`, and the page offers "Donate X instead".
2. **After payment:** `DonationProcessor` locks the campaign row, adds the amount, and sets
   the campaign to `capped` once raised >= goal. Webhook and browser callback both go through
   it, so a payment is counted exactly once.
3. **Two donors at the same instant** can both pass step 1; the second payment is still
   recorded (the money has been captured) and flagged **Over cap** in the Donations list.
   Handle the surplus as your Terms & Conditions say (general corpus or refund).

### Deliberate differences from the written spec

- Laravel routes (no `/api/...` prefix) and Eloquent instead of raw SQL; same behaviour.
- `is_accepting_donations` = active, not past the deadline, and (overfunding on **or**
  remaining > 0). The spec formula would block an overfunding campaign at 100%.
- `percentage_funded` rounds **down** (99.6% shows 99%), so "100%" only appears when the goal is met.
- Extra column `donations.donor_pincode` (Form 10BD needs the PIN separately) and `donations.exceeded_cap`.
- `donor_pan` is **encrypted** in the database. **Never change `APP_KEY` once real donations exist**,
  or stored PANs become unreadable.
- Minimum donation is Rs 100, except when less than that remains on the goal, so the last rupees can be raised.

## Setup

1. **Run the migrations** (local, then wherever the live database is):
   `php artisan migrate`. If the live database was imported from a dump made *before*
   this feature, either run that command on the server over SSH, or re-export your local
   database after migrating and import it again (only safe while the live site has no real data).
2. **Razorpay account** (razorpay.com): complete KYC with the documents listed in the spec,
   then in the dashboard:
   - API Keys -> generate **test** keys first. Put them in `.env`:
     `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`.
   - Webhooks -> add `https://www.avabodhfoundation.org/webhooks/razorpay`, events
     **payment.captured** and **payment.failed**, set a secret, and put the same value in
     `RAZORPAY_WEBHOOK_SECRET`.
   - Payment capture -> set to **Automatic** (otherwise payments stay "authorized" and are never counted).
   - Keep international payments disabled (no FCRA linked).
3. On the server run `php artisan config:clear` (or delete `bootstrap/cache/config.php`) after editing `.env`.
4. **Admin -> Fundraising Campaigns -> New.** Set the goal in rupees, status **Active**.
   The public page is `/campaigns/<slug>`. Add a "Campaigns" link in Admin -> Navigation.

### Testing in Razorpay test mode

Test mode shows test card / UPI details on the checkout screen. On localhost the webhook
cannot reach you, but the browser callback (`/donations/verify`) confirms the payment
itself, so the full flow still works. To test the real webhook, tunnel your local site
(for example with ngrok) and point the webhook there.

Automated checks: `php artisan test --filter=FundraisingTest` (Razorpay is faked, no keys needed).
These tests were written but **not yet run**, because the environment that wrote them has no
Laravel runtime; run them once and tell me about any failure.

## Go-live checklist (from the spec)

- [ ] **Boundary:** campaign with a Rs 500 goal, pay Rs 500 -> flips to *Capped*, form disappears. *(test: `test_paying_the_exact_goal_caps_the_campaign_and_hides_the_form`)*
- [ ] **Over-cap:** Rs 200 remaining, order Rs 500 -> 409. *(test: `test_over_cap_order_is_refused_with_409`)*
- [ ] **PAN:** invalid PAN rejected before payment starts. *(test: `test_invalid_pan_is_rejected_before_any_payment_is_started`)*
- [ ] Same payment delivered twice -> counted once. *(test: `test_a_repeated_webhook_is_only_counted_once`)*
- [ ] Switch `.env` to the **live** Razorpay keys and webhook secret; clear the config cache.
- [ ] One real Rs 100 donation end to end; check it appears under Admin -> Donations as *Success* with a receipt number.
- [ ] 80G PDF and Form 10BD export: **not built yet**.

## Still to do (next pass)

- 80G receipt PDF (needs a PDF package such as `barryvdh/laravel-dompdf`, installed with Composer) and the email to the donor.
- Admin "post impact updates" (photos + utilisation notes) on capped campaigns.
- Form 10BD CSV export by financial year. Have your Chartered Accountant confirm the exact column layout and codes before it is relied on.
- Registration details for the receipt: 12A URN, 80G URN, organisation PAN (use placeholders in config until you have them; none are invented in the code).
- **Required for Razorpay approval:** live Privacy Policy, Terms & Conditions (include the surplus clause), Refund & Cancellation Policy and Contact pages. These do not exist on the site yet.
- Refund handling (a `refunded` status exists, but nothing sets it yet).
- Donor data is personal data (name, address, PAN): mention how you handle it in the Privacy Policy, and confirm the 80G/10BD/FCRA details with your CA.
