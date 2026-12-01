<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\InternshipApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login / logout for internship applicants (guard "applicant").
 *
 * Initial-version credentials: email + registered mobile number. The mobile number
 * is checked against the bcrypt hash in applicants.password through the normal
 * guard, so replacing it with a chosen password / OTP / reset flow later does not
 * touch this controller's structure.
 */
class ApplicantAuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Password hash given by the one-off SQL to accounts created for applications that
     * existed before applicant login. Nobody knows the value behind it, so such an
     * account is "unclaimed" until its owner first signs in (see claimLegacyAccount).
     */
    private const UNCLAIMED_HASH = '$2y$12$1M0FhMpnkJp3EzLD3EcHwe26yY1JjAtiqTgzmzXr6OKw3RC4qwj8q';

    public function showLogin(): \Illuminate\Contracts\View\View|RedirectResponse
    {
        if (Auth::guard('applicant')->check()) {
            return redirect()->route('applicant.account');
        }

        return view('pages.internships.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:100'],
        ], [
            'email.required' => 'Please enter your registered email address.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter your registered mobile number.',
        ]);

        $email = mb_strtolower(trim($credentials['email']));
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$minutes} minute(s).",
            ]);
        }

        if (! $this->attempt($email, $credentials['password'], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            // Same message whether the email is unknown or the mobile number is wrong,
            // so the form can't be used to find out which emails have an account.
            throw ValidationException::withMessages([
                'email' => 'These details do not match our records. Please use the email address and mobile number you registered with.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // New session id on login (session fixation). regenerate() keeps the session's
        // data, so a separately logged-in Filament admin in the same browser is not
        // affected by an applicant signing in or out.
        $request->session()->regenerate();

        Auth::guard('applicant')->user()->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('applicant.account'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('applicant')->logout();

        // Only this guard is signed out -- invalidate() would also end a Filament
        // admin session sharing the browser. A fresh CSRF token is still issued.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('applicant.login')
            ->with('status', 'You have been logged out.');
    }

    /**
     * Tries the password exactly as typed first (so a future real password keeps
     * working), then -- if it looks like a phone number -- as its 10 digits, so
     * "+91 98765 43210" and "9876543210" both work.
     */
    private function attempt(string $email, string $password, bool $remember): bool
    {
        $guard = Auth::guard('applicant');

        $candidates = [$password];

        if (preg_match('/^[\d\s+\-().]+$/', $password)) {
            $digits = Applicant::passwordFromPhone($password);

            if ($digits !== '' && $digits !== $password) {
                $candidates[] = $digits;
            }
        }

        foreach ($candidates as $candidate) {
            if ($guard->attempt(['email' => $email, 'password' => $candidate], $remember)) {
                return true;
            }
        }

        foreach ($candidates as $candidate) {
            if ($this->claimLegacyAccount($email, $candidate, $remember)) {
                return true;
            }
        }

        return false;
    }

    /**
     * First login for an account created from pre-existing data: if it still has the
     * unclaimed placeholder password and the typed value is the mobile number on one of
     * that email's applications, set it as the real password and sign in. Accounts that
     * already have a real password are never touched, and the login rate limiter above
     * applies exactly as for any other attempt.
     */
    private function claimLegacyAccount(string $email, string $typed, bool $remember): bool
    {
        if (! preg_match('/^[\d\s+\-().]+$/', $typed)) {
            return false;
        }

        $digits = Applicant::passwordFromPhone($typed);

        if (strlen($digits) < 6) {
            return false;
        }

        $applicant = Applicant::query()
            ->where('email', $email)
            ->where('password', self::UNCLAIMED_HASH)
            ->first();

        if (! $applicant) {
            return false;
        }

        $match = InternshipApplication::query()
            ->where(fn ($q) => $q->where('applicant_id', $applicant->id)
                ->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]))
            ->pluck('phone')
            ->first(fn ($phone) => Applicant::passwordFromPhone($phone) === $digits);

        if ($match === null) {
            return false;
        }

        $applicant->phone = $match;
        $applicant->password = $digits; // 'hashed' cast stores the bcrypt hash
        $applicant->save();

        Auth::guard('applicant')->login($applicant, $remember);

        return true;
    }
}
