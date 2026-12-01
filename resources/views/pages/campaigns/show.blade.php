@php($headerVariant = 'inner')
@extends('layouts.app')

@push('styles')
    <style>
        .camp-page, .camp-page h1, .camp-page h2, .camp-page h3, .camp-page h4, .camp-page a, .camp-page p, .camp-page span, .camp-page label, .camp-page button, .camp-page li { text-transform: none; }
        .camp-story .camp-hero-img { width: 100%; border-radius: 20px; display: block; margin-bottom: 28px; aspect-ratio: 16 / 9; object-fit: cover; }
        .camp-story h2 { margin-bottom: 14px; }
        .camp-story .camp-lead { font-size: 18px; margin-bottom: 20px; }
        .camp-story .camp-description { line-height: 1.8; }
        .camp-story .camp-description img { max-width: 100%; height: auto; border-radius: 12px; }
        .camp-side { position: sticky; top: 100px; }
        .camp-box { background: #fff; border-radius: 20px; box-shadow: var(--box-shadow); padding: 28px; }
        .camp-raised { font-size: 32px; font-weight: 700; color: var(--theme-2); line-height: 1.1; }
        .camp-raised small { display: block; font-size: 14px; font-weight: 400; color: var(--text); margin-top: 6px; }
        .camp-progress { height: 12px; background: #e6efe9; border-radius: 12px; overflow: hidden; margin: 18px 0 10px; }
        .camp-progress > span { display: block; height: 100%; background: linear-gradient(90deg, var(--theme), var(--highlight, #BBD540)); border-radius: 12px; transition: width .6s ease; }
        .camp-progress.is-full > span { background: var(--theme-2); }
        .camp-stats { display: flex; justify-content: space-between; gap: 10px; font-size: 14px; color: var(--text); flex-wrap: wrap; }
        .camp-stats strong { color: var(--header); }
        .camp-supporters { display: inline-flex; align-items: center; gap: 8px; background: var(--bg); padding: 6px 14px; border-radius: 30px; font-size: 14px; margin-top: 14px; }
        .camp-supporters i { color: var(--theme); }
        .camp-divider { border: 0; border-top: 1px solid #e5ece7; margin: 22px 0; }
        .camp-pills { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; }
        .camp-pill { border: 1.5px solid var(--border); background: #fff; border-radius: 30px; padding: 8px 18px; font-weight: 600; cursor: pointer; color: var(--header); transition: all .2s; }
        .camp-pill:hover:not(:disabled) { border-color: var(--theme); color: var(--theme); }
        .camp-pill.is-selected { background: var(--theme); border-color: var(--theme); color: #fff; }
        .camp-pill:disabled { opacity: .4; cursor: not-allowed; text-decoration: line-through; }
        .camp-field { margin-bottom: 14px; }
        .camp-field label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: var(--header); }
        .camp-field input[type=text], .camp-field input[type=email], .camp-field input[type=tel], .camp-field input[type=number], .camp-field textarea {
            width: 100%; border: 1.5px solid var(--border); border-radius: 10px; padding: 11px 14px; font-size: 15px; background: #fff; outline: none; transition: border-color .2s;
        }
        .camp-field input:focus, .camp-field textarea:focus { border-color: var(--theme); }
        .camp-field.is-invalid input, .camp-field.is-invalid textarea { border-color: #c0392b; }
        .camp-field .camp-err { color: #c0392b; font-size: 13px; margin-top: 4px; display: none; }
        .camp-field.is-invalid .camp-err { display: block; }
        .camp-amount-wrap { position: relative; }
        .camp-amount-wrap span.rs { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-weight: 600; color: var(--header); }
        .camp-amount-wrap input { padding-left: 32px !important; font-size: 18px !important; font-weight: 600; }
        .camp-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        @media (max-width: 575px) { .camp-row { grid-template-columns: 1fr; } .camp-side { position: static; } }
        .camp-check { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; margin-bottom: 12px; line-height: 1.5; }
        .camp-check input { margin-top: 4px; flex: 0 0 auto; width: 17px; height: 17px; accent-color: var(--theme); }
        .camp-link-btn { background: none; border: 0; color: var(--theme); font-weight: 600; padding: 0; cursor: pointer; text-decoration: underline; font-size: 14px; }
        .camp-alert { border-radius: 10px; padding: 12px 14px; font-size: 14px; margin-bottom: 14px; display: none; }
        .camp-alert.is-error { display: block; background: #fdecea; color: #8a1f17; }
        .camp-alert.is-info { display: block; background: #eaf6ee; color: var(--theme-2); }
        .camp-submit { width: 100%; justify-content: center; border: 0; cursor: pointer; }
        .camp-submit[disabled] { opacity: .65; cursor: wait; }
        .camp-secure { text-align: center; font-size: 13px; color: var(--text); opacity: .8; margin-top: 12px; }
        .camp-done { background: #eaf6ee; border: 1.5px solid var(--theme); color: var(--theme-2); border-radius: 16px; padding: 22px; text-align: center; }
        .camp-done h4 { color: var(--theme-2); margin-bottom: 8px; }
        .camp-capped { background: #eaf6ee; border: 1.5px solid var(--theme); border-radius: 16px; padding: 22px; text-align: center; color: var(--theme-2); }
        .camp-capped i { font-size: 34px; margin-bottom: 10px; display: block; color: var(--theme); }
        .camp-capped strong { display: block; font-size: 20px; margin-bottom: 6px; }
        .camp-notice { background: #fff8e6; border: 1.5px solid #e9c46a; border-radius: 16px; padding: 18px; text-align: center; }
        .camp-hidden { display: none !important; }
    </style>
@endpush

@section('content')
    @php
        $pct = $campaign->percentage_funded;
        $accepting = $campaign->is_accepting_donations;
        $statusValue = $campaign->status->value;
        $coverUrl = $campaign->cover_image
            ? Storage::disk('public')->url($campaign->cover_image)
            : asset('assets/img/causes/educational-empowerment.jpg');
    @endphp

    <div class="breadcrumb-wrapper fix bg-cover" style="background-image: url({{ asset('assets/img/inner-page/breadcrumb.png') }});">
        <div class="container">
            <div class="page-heading">
                <div class="breadcrumb-sub-title">
                    <h1 class="wow fadeInUp" data-wow-delay=".3s">{{ $campaign->title }}</h1>
                </div>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="{{ route('campaigns.index') }}">Campaigns</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li>{{ $campaign->title }}</li>
                </ul>
            </div>
        </div>
    </div>

    <section class="camp-page section-padding">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="camp-story">
                        <img class="camp-hero-img" src="{{ $coverUrl }}" alt="{{ $campaign->title }}">
                        <h2>{{ $campaign->title }}</h2>
                        @if ($campaign->short_description)
                            <p class="camp-lead">{{ $campaign->short_description }}</p>
                        @endif
                        @if ($campaign->description)
                            <div class="camp-description">{!! $campaign->description !!}</div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="camp-side">
                        <div class="camp-box">

                            {{-- Progress widget --}}
                            <div class="camp-raised">
                                <span data-camp-raised>{{ \App\Support\Money::inr($campaign->raised_amount_paise) }}</span>
                                <small>raised of <span data-camp-goal>{{ \App\Support\Money::inr($campaign->goal_amount_paise) }}</span> goal</small>
                            </div>
                            <div class="camp-progress {{ $pct >= 100 ? 'is-full' : '' }}" data-camp-bar role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                <span style="width: {{ $pct }}%"></span>
                            </div>
                            <div class="camp-stats">
                                <span><strong data-camp-pct>{{ $pct }}%</strong> funded</span>
                                <span data-camp-remaining-wrap @if ($statusValue === 'capped') class="camp-hidden" @endif>
                                    <strong data-camp-remaining>{{ \App\Support\Money::inr($campaign->remaining_amount_paise) }}</strong> remaining
                                </span>
                                <span data-camp-goal-reached @if ($statusValue !== 'capped') class="camp-hidden" @endif><strong>Goal 100% Reached</strong></span>
                            </div>
                            <div class="camp-supporters">
                                <i class="fa-solid fa-hand-holding-heart"></i>
                                <span><strong data-camp-supporters>{{ $supporters }}</strong> {{ \Illuminate\Support\Str::plural('Supporter', $supporters) }}</span>
                            </div>

                            <hr class="camp-divider">

                            @if ($accepting)
                                {{-- Donation form --}}
                                <div id="camp-form-wrap">
                                    <form id="donate-form" novalidate autocomplete="on">
                                        <div class="camp-field" data-field="amount">
                                            <label>Choose an amount</label>
                                            <div class="camp-pills" id="camp-pills">
                                                @foreach ($presets as $preset)
                                                    <button type="button" class="camp-pill" data-amount="{{ $preset }}">{{ \App\Support\Money::inr($preset * 100) }}</button>
                                                @endforeach
                                            </div>
                                            <div class="camp-amount-wrap">
                                                <span class="rs">₹</span>
                                                <input type="number" id="camp-amount" inputmode="numeric" min="1" step="1" placeholder="Other amount" aria-label="Donation amount in rupees">
                                            </div>
                                            @unless ($campaign->allow_overfunding)
                                                <div style="margin-top:8px">
                                                    <button type="button" class="camp-link-btn" id="camp-remaining-btn">Donate remaining {{ \App\Support\Money::inr($campaign->remaining_amount_paise) }} to complete this goal</button>
                                                </div>
                                            @endunless
                                            <div class="camp-err"></div>
                                        </div>

                                        <div class="camp-field" data-field="donor_name">
                                            <label for="d-name">Full name (as per PAN)</label>
                                            <input type="text" id="d-name" name="donor_name" autocomplete="name" required maxlength="150">
                                            <div class="camp-err"></div>
                                        </div>
                                        <div class="camp-row">
                                            <div class="camp-field" data-field="donor_email">
                                                <label for="d-email">Email</label>
                                                <input type="email" id="d-email" name="donor_email" autocomplete="email" required maxlength="150">
                                                <div class="camp-err"></div>
                                            </div>
                                            <div class="camp-field" data-field="donor_phone">
                                                <label for="d-phone">Mobile number</label>
                                                <input type="tel" id="d-phone" name="donor_phone" autocomplete="tel" inputmode="numeric" required maxlength="16" placeholder="10-digit number">
                                                <div class="camp-err"></div>
                                            </div>
                                        </div>
                                        <div class="camp-field" data-field="donor_address">
                                            <label for="d-address">Full address</label>
                                            <textarea id="d-address" name="donor_address" rows="2" autocomplete="street-address" required maxlength="1000" placeholder="House no., street, area, city, state"></textarea>
                                            <div class="camp-err"></div>
                                        </div>
                                        <div class="camp-field" data-field="donor_pincode">
                                            <label for="d-pin">PIN code</label>
                                            <input type="text" id="d-pin" name="donor_pincode" autocomplete="postal-code" inputmode="numeric" required maxlength="6" placeholder="6-digit PIN">
                                            <div class="camp-err"></div>
                                        </div>

                                        <label class="camp-check">
                                            <input type="checkbox" id="d-80g" checked>
                                            <span>I want an 80G tax-exemption certificate</span>
                                        </label>
                                        <div class="camp-field" data-field="donor_pan" id="pan-wrap">
                                            <label for="d-pan">PAN</label>
                                            <input type="text" id="d-pan" name="donor_pan" maxlength="10" autocapitalize="characters" autocomplete="off" placeholder="ABCDE1234F">
                                            <div class="camp-err"></div>
                                        </div>

                                        <div class="camp-field" data-field="indian_citizen_declaration" style="margin-bottom:6px">
                                            <label class="camp-check" style="margin-bottom:0">
                                                <input type="checkbox" id="d-citizen">
                                                <span>I confirm I am an Indian citizen donating from an Indian bank account.</span>
                                            </label>
                                            <div class="camp-err"></div>
                                        </div>

                                        <div class="camp-alert" id="camp-alert" role="alert"></div>
                                        <div id="camp-alert-action" class="camp-hidden" style="margin-bottom:14px">
                                            <button type="button" class="camp-link-btn" id="camp-alert-btn"></button>
                                        </div>

                                        <button type="submit" class="theme-btn camp-submit" id="camp-submit">
                                            <span id="camp-submit-label">Donate securely</span> <i class="fa-solid fa-lock"></i>
                                        </button>
                                        <div class="camp-secure">Payments by UPI, cards and net banking via Razorpay.</div>
                                    </form>
                                </div>

                                <div id="camp-done" class="camp-done camp-hidden">
                                    <h4><i class="fa-solid fa-circle-check"></i> Thank you for your support!</h4>
                                    <p id="camp-done-msg" style="margin:0"></p>
                                </div>
                            @elseif ($statusValue === 'capped')
                                <div class="camp-capped">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <strong>100% Goal Reached!</strong>
                                    Thank you for making this possible. Donations for this drive are now closed.
                                </div>
                                <div class="text-center" style="margin-top:18px">
                                    <a href="{{ route('campaigns.index') }}" class="theme-btn">Explore Other Active Campaigns <i class="fa-solid fa-arrow-right-long"></i></a>
                                </div>
                            @elseif ($statusValue === 'paused')
                                <div class="camp-notice">Donations for this campaign are temporarily paused. Please check back soon.</div>
                                <div class="text-center" style="margin-top:18px">
                                    <a href="{{ route('campaigns.index') }}" class="theme-btn">Explore Other Campaigns <i class="fa-solid fa-arrow-right-long"></i></a>
                                </div>
                            @else
                                <div class="camp-notice">This campaign has ended and is no longer accepting donations. Thank you to everyone who supported it.</div>
                                <div class="text-center" style="margin-top:18px">
                                    <a href="{{ route('campaigns.index') }}" class="theme-btn">Explore Other Active Campaigns <i class="fa-solid fa-arrow-right-long"></i></a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@if ($accepting)
    @push('scripts')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            (function () {
                var cfg = @json([
                    'campaignId' => $campaign->id,
                    'remainingPaise' => $campaign->remaining_amount_paise,
                    'allowOverfunding' => (bool) $campaign->allow_overfunding,
                    'minPaise' => $campaign->minimumDonationPaise(),
                    'createUrl' => route('donations.create-order'),
                    'verifyUrl' => route('donations.verify'),
                    'statusUrl' => route('campaigns.status', $campaign),
                    'orderStatusBase' => url('/donations'),
                ]);
                var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                var form = document.getElementById('donate-form');
                var amountInput = document.getElementById('camp-amount');
                var pills = Array.prototype.slice.call(document.querySelectorAll('.camp-pill'));
                var remainingBtn = document.getElementById('camp-remaining-btn');
                var panWrap = document.getElementById('pan-wrap');
                var panInput = document.getElementById('d-pan');
                var want80g = document.getElementById('d-80g');
                var citizen = document.getElementById('d-citizen');
                var alertBox = document.getElementById('camp-alert');
                var alertAction = document.getElementById('camp-alert-action');
                var alertBtn = document.getElementById('camp-alert-btn');
                var submitBtn = document.getElementById('camp-submit');
                var submitLabel = document.getElementById('camp-submit-label');
                var busy = false;

                function inr(paise) {
                    return '₹' + (paise / 100).toLocaleString('en-IN', { maximumFractionDigits: 2 });
                }
                function amountPaise() {
                    var v = parseFloat(amountInput.value);
                    return isNaN(v) ? 0 : Math.round(v * 100);
                }
                function field(name) { return form.querySelector('[data-field="' + name + '"]'); }
                function setError(name, msg) {
                    var el = field(name);
                    if (!el) { showAlert(msg, 'error'); return; }
                    el.classList.add('is-invalid');
                    el.querySelector('.camp-err').textContent = msg;
                }
                function clearErrors() {
                    Array.prototype.forEach.call(form.querySelectorAll('.camp-field'), function (el) { el.classList.remove('is-invalid'); });
                    alertBox.className = 'camp-alert'; alertBox.textContent = '';
                    alertAction.classList.add('camp-hidden');
                }
                function showAlert(msg, kind) {
                    alertBox.className = 'camp-alert is-' + (kind || 'error');
                    alertBox.textContent = msg;
                }
                function setBusy(on, label) {
                    busy = on; submitBtn.disabled = on;
                    submitLabel.textContent = on ? (label || 'Please wait...') : 'Donate securely';
                }

                function syncAmountUi() {
                    var p = amountPaise();
                    pills.forEach(function (b) {
                        var paise = parseInt(b.getAttribute('data-amount'), 10) * 100;
                        var tooBig = !cfg.allowOverfunding && paise > cfg.remainingPaise;
                        b.disabled = tooBig;
                        b.classList.toggle('is-selected', !tooBig && paise === p);
                    });
                    submitLabel.textContent = p > 0 ? ('Donate ' + inr(p) + ' securely') : 'Donate securely';
                }
                function setAmountPaise(paise) {
                    amountInput.value = paise > 0 ? String(paise / 100) : '';
                    syncAmountUi();
                }

                pills.forEach(function (b) {
                    b.addEventListener('click', function () { setAmountPaise(parseInt(b.getAttribute('data-amount'), 10) * 100); });
                });
                amountInput.addEventListener('input', syncAmountUi);
                if (remainingBtn) {
                    remainingBtn.addEventListener('click', function () { setAmountPaise(cfg.remainingPaise); });
                }
                want80g.addEventListener('change', function () {
                    panWrap.classList.toggle('camp-hidden', !want80g.checked);
                    if (!want80g.checked) { panInput.value = ''; }
                });
                panInput.addEventListener('input', function () { panInput.value = panInput.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
                document.getElementById('d-pin').addEventListener('input', function (e) { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 6); });
                syncAmountUi();

                function validateClient() {
                    var ok = true, p = amountPaise();
                    if (p <= 0) { setError('amount', 'Enter the amount you would like to donate.'); ok = false; }
                    else if (p < cfg.minPaise) { setError('amount', 'The minimum donation is ' + inr(cfg.minPaise) + '.'); ok = false; }
                    else if (!cfg.allowOverfunding && p > cfg.remainingPaise) {
                        setError('amount', 'Only ' + inr(cfg.remainingPaise) + ' is needed to reach this goal.'); ok = false;
                    }
                    if (form.donor_name.value.trim().length < 2) { setError('donor_name', 'Please enter your full name.'); ok = false; }
                    if (!/^[^\s]+@[^\s]+\.[^\s]+$/.test(form.donor_email.value.trim())) { setError('donor_email', 'Please enter a valid email address.'); ok = false; }
                    if (!/^(\+91[\s-]?|0)?[6-9][0-9]{9}$/.test(form.donor_phone.value.trim())) { setError('donor_phone', 'Enter a valid 10-digit Indian mobile number.'); ok = false; }
                    if (form.donor_address.value.trim().length < 10) { setError('donor_address', 'Please enter your full address.'); ok = false; }
                    if (!/^[1-9][0-9]{5}$/.test(form.donor_pincode.value.trim())) { setError('donor_pincode', 'Enter a valid 6-digit PIN code.'); ok = false; }
                    if (want80g.checked && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(panInput.value.trim())) { setError('donor_pan', 'Enter a valid PAN, for example ABCDE1234F.'); ok = false; }
                    if (!citizen.checked) { setError('indian_citizen_declaration', 'Please confirm you are an Indian citizen donating from an Indian bank account.'); ok = false; }
                    return ok;
                }

                function post(url, body) {
                    return fetch(url, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify(body)
                    }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { status: r.status, body: j }; }); });
                }

                function applyStatus(s) {
                    if (!s || typeof s.raised_amount_paise === 'undefined') { return; }
                    document.querySelector('[data-camp-raised]').textContent = inr(s.raised_amount_paise);
                    document.querySelector('[data-camp-pct]').textContent = s.percentage_funded + '%';
                    document.querySelector('[data-camp-remaining]').textContent = inr(s.remaining_amount_paise);
                    document.querySelector('[data-camp-supporters]').textContent = s.supporters;
                    var bar = document.querySelector('[data-camp-bar]');
                    bar.firstElementChild.style.width = s.percentage_funded + '%';
                    bar.classList.toggle('is-full', s.percentage_funded >= 100);
                    if (s.status === 'capped') {
                        document.querySelector('[data-camp-remaining-wrap]').classList.add('camp-hidden');
                        document.querySelector('[data-camp-goal-reached]').classList.remove('camp-hidden');
                    }
                    cfg.remainingPaise = s.remaining_amount_paise;
                }
                function refreshStatus() {
                    return fetch(cfg.statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); }).then(applyStatus).catch(function () {});
                }

                function showDone(message) {
                    document.getElementById('camp-form-wrap').classList.add('camp-hidden');
                    document.getElementById('camp-done-msg').textContent = message;
                    document.getElementById('camp-done').classList.remove('camp-hidden');
                    refreshStatus();
                }

                function pollOrder(orderId, tries) {
                    fetch(cfg.orderStatusBase + '/' + encodeURIComponent(orderId) + '/status', { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (j) {
                            if (j.status === 'success') {
                                showDone('Your donation was received.' + (j.receipt_number ? ' Receipt no. ' + j.receipt_number + '.' : '') + ' A confirmation will be emailed to you.');
                            } else if (j.status === 'failed') {
                                setBusy(false); showAlert('The payment did not go through. You have not been charged. Please try again.', 'error');
                            } else if (tries > 0) {
                                setTimeout(function () { pollOrder(orderId, tries - 1); }, 2500);
                            } else {
                                showDone('We have received your payment and are confirming it. You will get an email once it is complete.');
                            }
                        }).catch(function () {
                            if (tries > 0) { setTimeout(function () { pollOrder(orderId, tries - 1); }, 2500); }
                        });
                }

                function openCheckout(order) {
                    if (typeof Razorpay === 'undefined') {
                        setBusy(false); showAlert('The payment window could not load. Please check your connection and try again.', 'error'); return;
                    }
                    var rzp = new Razorpay({
                        key: order.key, order_id: order.order_id, amount: order.amount, currency: order.currency,
                        name: order.name, description: order.description, prefill: order.prefill,
                        theme: { color: '#209546' },
                        modal: { ondismiss: function () { setBusy(false); } },
                        handler: function (resp) {
                            setBusy(true, 'Confirming payment...');
                            post(cfg.verifyUrl, {
                                razorpay_order_id: resp.razorpay_order_id,
                                razorpay_payment_id: resp.razorpay_payment_id,
                                razorpay_signature: resp.razorpay_signature
                            }).then(function (res) {
                                if (res.status === 200 && res.body.status === 'success') {
                                    showDone('Your donation was received.' + (res.body.receipt_number ? ' Receipt no. ' + res.body.receipt_number + '.' : '') + ' A confirmation will be emailed to you.');
                                } else if (res.status === 202) {
                                    pollOrder(order.order_id, 8);
                                } else {
                                    showDone('We have received your payment and are confirming it. If you do not get an email shortly, please contact us with your payment ID ' + resp.razorpay_payment_id + '.');
                                }
                            }).catch(function () {
                                showDone('We have received your payment and are confirming it. If you do not get an email shortly, please contact us with your payment ID ' + resp.razorpay_payment_id + '.');
                            });
                        }
                    });
                    rzp.on('payment.failed', function (resp) {
                        setBusy(false);
                        showAlert((resp && resp.error && resp.error.description) ? resp.error.description : 'The payment failed. Please try again.', 'error');
                    });
                    rzp.open();
                }

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    if (busy) { return; }
                    clearErrors();
                    if (!validateClient()) { return; }
                    setBusy(true, 'Starting payment...');
                    post(cfg.createUrl, {
                        campaign_id: cfg.campaignId,
                        amount_paise: amountPaise(),
                        donor_name: form.donor_name.value.trim(),
                        donor_email: form.donor_email.value.trim(),
                        donor_phone: form.donor_phone.value.trim(),
                        donor_address: form.donor_address.value.trim(),
                        donor_pincode: form.donor_pincode.value.trim(),
                        needs_80g: want80g.checked,
                        donor_pan: want80g.checked ? panInput.value.trim() : null,
                        indian_citizen_declaration: citizen.checked
                    }).then(function (res) {
                        if (res.status === 200) { openCheckout(res.body); return; }
                        setBusy(false);
                        var b = res.body || {};
                        if (res.status === 409 && b.error === 'EXCEEDS_REMAINING_CAP') {
                            cfg.remainingPaise = b.max_allowed_paise;
                            syncAmountUi();
                            showAlert(b.message, 'error');
                            alertBtn.textContent = 'Donate ' + inr(b.max_allowed_paise) + ' instead';
                            alertBtn.onclick = function () { setAmountPaise(b.max_allowed_paise); clearErrors(); };
                            alertAction.classList.remove('camp-hidden');
                        } else if (res.status === 400 && b.error === 'CAMPAIGN_CLOSED') {
                            showAlert(b.message, 'error');
                            setTimeout(function () { window.location.reload(); }, 2500);
                        } else if (res.status === 422 && b.errors) {
                            Object.keys(b.errors).forEach(function (k) { setError(k === 'amount_paise' ? 'amount' : k, b.errors[k][0]); });
                            if (b.message && !Object.keys(b.errors).length) { showAlert(b.message, 'error'); }
                        } else {
                            showAlert(b.message || 'Something went wrong. Please try again.', 'error');
                        }
                    }).catch(function () {
                        setBusy(false); showAlert('Network error. Please check your connection and try again.', 'error');
                    });
                });
            })();
        </script>
    @endpush
@endif
