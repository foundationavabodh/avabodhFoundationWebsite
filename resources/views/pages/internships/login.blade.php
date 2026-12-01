@php($headerVariant = 'inner')
@extends('layouts.app')

@section('content')

    {{-- Hero / Breadcrumb (same pattern as the other internship pages) --}}
    <div class="breadcrumb-wrapper fix bg-cover" style="background-image: url({{ asset('assets/img/inner-page/breadcrumb.png') }});">
        <div class="container">
            <div class="page-heading">
                <div class="breadcrumb-sub-title">
                    <h1 class="wow fadeInUp" data-wow-delay=".3s">Applicant Login</h1>
                </div>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="{{ route('internships.index') }}">Internships</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li>Applicant Login</li>
                </ul>
            </div>
        </div>
    </div>

    <section class="contact-us-section-2 section-padding fix">
        <div class="container">
            <div class="contact-us-wrapper-2">
            <div class="row justify-content-center">
                <div class="col-xl-6 col-lg-7 col-md-9">
                    <div class="from-fill-up-box applicant-login-box">
                        <div class="section-title mb-4">
                            <span class="sub-title wow fadeInUp">Track Your Application</span>
                            <h2 class="wow fadeInUp" data-wow-delay=".3s">
                                <span>A</span>pplicant Login
                            </h2>
                            <p class="mt-3">
                                Sign in with the email address and mobile number you used on your
                                internship registration to see your application status.
                            </p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success applicant-alert" role="alert">{{ session('status') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger applicant-alert" role="alert">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form action="{{ route('applicant.login.submit') }}" method="POST" id="applicant-login-form" novalidate>
                            @csrf
                            <div class="row g-4">
                                <div class="col-lg-12">
                                    <label for="applicant-email" class="applicant-label">Registered Email ID</label>
                                    <div class="form-clt">
                                        <input type="email" name="email" id="applicant-email"
                                               placeholder="you@example.com" value="{{ old('email') }}"
                                               required maxlength="255" autocomplete="username" autofocus
                                               class="@error('email') is-invalid @enderror">
                                    </div>
                                </div>
                                <div class="col-lg-12">
                                    <label for="applicant-password" class="applicant-label">
                                        Registered Mobile Number <span class="applicant-hint">(this is your password)</span>
                                    </label>
                                    <div class="form-clt applicant-password-wrap">
                                        <input type="password" name="password" id="applicant-password"
                                               placeholder="10-digit mobile number" required maxlength="100"
                                               inputmode="numeric" autocomplete="current-password"
                                               class="@error('password') is-invalid @enderror">
                                        <button type="button" class="applicant-toggle" id="applicant-toggle"
                                                aria-label="Show mobile number" aria-pressed="false">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="applicant-error">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-lg-12">
                                    <button type="submit" class="theme-btn" id="applicant-submit">
                                        Login <i class="fa-solid fa-arrow-right-long"></i>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <p class="mt-4 mb-0 applicant-foot">
                            Haven't applied yet?
                            <a href="{{ route('internships.index') }}#apply"><strong>Internship Registration</strong></a>
                        </p>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </section>

@endsection

@push('styles')
    <style>
        .applicant-login-box, .applicant-login-box * { text-transform: none; }
        .applicant-login-box { padding: 40px; border-radius: 16px; }
        .applicant-login-box .form-clt input {
            width: 100%;
            border: 1px solid #d9dde3;
            outline: none;
            background-color: #f7f7f7;
            color: #1b1b1b;
            -webkit-text-fill-color: #1b1b1b;
            caret-color: #1b1b1b;
            padding: 16px 20px;
            font-size: 16px;
            border-radius: 10px;
        }
        .applicant-login-box .form-clt input:focus { border-color: var(--theme, #1f6f43); background-color: #fff; }
        .applicant-login-box .form-clt input::placeholder { color: #8a8f98; opacity: 1; -webkit-text-fill-color: #8a8f98; }
        /* Browser autofill otherwise paints its own background/colour over the field. */
        .applicant-login-box .form-clt input:-webkit-autofill {
            -webkit-text-fill-color: #1b1b1b;
            -webkit-box-shadow: 0 0 0 1000px #f7f7f7 inset;
        }
        .applicant-label { display: block; font-weight: 600; margin-bottom: 8px; }
        .applicant-hint { font-weight: 400; font-size: 13px; opacity: .75; }
        .applicant-alert { border-radius: 10px; margin-bottom: 24px; }
        .applicant-error { color: #dc3545; font-size: 13px; margin-top: 6px; }
        .applicant-login-box .form-clt input.is-invalid { border-color: #dc3545 !important; }
        .applicant-password-wrap { position: relative; }
        .applicant-password-wrap input { padding-right: 52px; }
        .applicant-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            border: 0; background: transparent; padding: 6px; cursor: pointer; opacity: .7;
        }
        .applicant-toggle:hover { opacity: 1; }
        @media (max-width: 575px) { .applicant-login-box { padding: 24px 18px; } }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            var form = document.getElementById('applicant-login-form');
            var btn = document.getElementById('applicant-submit');
            var pw = document.getElementById('applicant-password');
            var toggle = document.getElementById('applicant-toggle');

            // Prevent a double submit (each attempt counts toward the rate limit).
            form.addEventListener('submit', function () {
                btn.disabled = true;
                btn.style.opacity = '.7';
            });

            // Show/hide the mobile number while typing.
            toggle.addEventListener('click', function () {
                var show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Hide mobile number' : 'Show mobile number');
                toggle.firstElementChild.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
            });
        })();
    </script>
@endpush
