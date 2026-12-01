<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\ApplicantAccountController;
use App\Http\Controllers\ApplicantAuthController;
use App\Http\Controllers\InternshipController;
use App\Http\Middleware\EnsureApplicantAuthenticated;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PartnerRegistrationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Models\Partner;
use App\Models\Slider;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Homepage swapped to the "index-4" design (resources/views/pages/home-4.blade.php).
    // Both pages.home (the original) and pages.home-3 (the previous design) are left in
    // place, untouched and unrouted, so either can be restored instantly by pointing this
    // back at it if home-4 needs to be rolled back.
    return view('pages.home-4', [
        'slides' => Slider::query()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get(),
    ]);
})->name('home');

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/ngo', function () {
    return view('pages.ngo', [
        'partners' => Partner::active()->get(),
    ]);
})->name('ngo');

// Public NGO self-registration (the "NGO Information Collection Form"). Submissions
// are saved as pending and listed only after an admin approves them. Declared before
// /ngo/{partner:slug} so "register" is never treated as a slug.
Route::get('/ngo/register', [PartnerRegistrationController::class, 'create'])->name('ngo.register');
Route::post('/ngo/register', [PartnerRegistrationController::class, 'store'])
    ->name('ngo.register.store')
    ->middleware('throttle:5,10');

// Public detail page for a single NGO / partner ("Read More" on the /ngo cards).
Route::get('/ngo/{partner:slug}', [PartnerController::class, 'show'])->name('ngo.show');

Route::get('/contact', function () {
    return view('pages.contact');
})->name('contact');

// Public "Send Us A Message" form submission (see ContactController + its
// StoreContactMessageRequest / ContactFormSubmitted notification). Throttled
// the same way the internship endpoints are, since this is a public,
// unauthenticated POST that emails the foundation's inbox.
Route::post('/contact', [ContactController::class, 'store'])
    ->name('contact.submit')
    ->middleware('throttle:5,1');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');

Route::prefix('internships')->name('internships.')->group(function () {
    Route::get('/', [InternshipController::class, 'index'])->name('index');

    Route::post('/apply', [InternshipController::class, 'store'])
        ->name('apply')
        ->middleware('throttle:10,1');
});

// Internship applicant login + account page (guard "applicant"; a separate account
// system from the Filament admin -- see App\Models\Applicant). Login is throttled
// per IP here and per email+IP inside the controller.
Route::prefix('internships/applicant')->name('applicant.')->group(function () {
    Route::get('/login', [ApplicantAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [ApplicantAuthController::class, 'login'])
        ->name('login.submit')
        ->middleware('throttle:20,1');

    Route::middleware(EnsureApplicantAuthenticated::class)->group(function () {
        Route::get('/account', [ApplicantAccountController::class, 'show'])->name('account');
        Route::post('/logout', [ApplicantAuthController::class, 'logout'])->name('logout');
    });
});

// Fundraising campaigns with a hard goal cap (see FUNDRAISING.md).
Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
Route::get('/campaigns/{campaign:slug}', [CampaignController::class, 'show'])->name('campaigns.show');
Route::get('/campaigns/{campaign:slug}/status', [CampaignController::class, 'status'])
    ->name('campaigns.status')
    ->middleware('throttle:60,1');

Route::post('/donations/create-order', [DonationController::class, 'createOrder'])
    ->name('donations.create-order')
    ->middleware('throttle:10,1');
Route::post('/donations/verify', [DonationController::class, 'verify'])
    ->name('donations.verify')
    ->middleware('throttle:20,1');
Route::get('/donations/{orderId}/status', [DonationController::class, 'status'])
    ->name('donations.status')
    ->middleware('throttle:60,1');

// Payment gateway callback. CSRF-exempt (see bootstrap/app.php); protected by the HMAC
// signature check instead.
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->name('webhooks.razorpay');
