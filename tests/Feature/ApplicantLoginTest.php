<?php

namespace Tests\Feature;

use App\Enums\InternshipApplicationStatus;
use App\Enums\InternshipStatus;
use App\Models\Applicant;
use App\Models\Internship;
use App\Models\InternshipApplication;
use App\Models\InternshipDomain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Internship applicant registration -> login -> account page -> status tracking.
 */
class ApplicantLoginTest extends TestCase
{
    use RefreshDatabase;

    private Internship $internship;

    private InternshipDomain $domain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->domain = InternshipDomain::create(['name' => 'Web Development', 'slug' => 'web-development']);
        $this->internship = Internship::create([
            'domain_id' => $this->domain->id,
            'title' => 'Web Intern',
            'slug' => 'web-intern',
            'status' => InternshipStatus::Published,
        ]);
    }

    private function apply(array $overrides = [])
    {
        return $this->post(route('internships.apply'), array_merge([
            'internship_id' => $this->internship->id,
            'full_name' => 'Asha Patil',
            'email' => 'Asha@Example.com',
            'phone' => '9876543210',
            'preferred_domain_id' => $this->domain->id,
            'college_name' => 'Ramdeobaba University',
            'address' => '12 Civil Lines, Nagpur 440001',
        ], $overrides));
    }

    public function test_applying_creates_a_linked_account_with_a_hashed_mobile_password(): void
    {
        $this->apply()->assertRedirect(route('internships.index'));

        $applicant = Applicant::firstWhere('email', 'asha@example.com');
        $application = InternshipApplication::firstOrFail();

        $this->assertNotNull($applicant);
        $this->assertSame($applicant->id, $application->applicant_id);
        $this->assertNotSame('9876543210', $applicant->password, 'phone must not be stored as plain text');
        $this->assertTrue(Hash::check('9876543210', $applicant->password));
        $this->assertCount(1, $application->histories);
    }

    public function test_login_with_email_and_mobile_shows_only_own_application(): void
    {
        $this->apply();
        $this->apply(['full_name' => 'Ravi Kale', 'email' => 'ravi@example.com', 'phone' => '9123456780']);
        $ravi = InternshipApplication::where('email', 'ravi@example.com')->first();

        $this->post(route('applicant.login.submit'), ['email' => 'ASHA@example.com', 'password' => '9876543210'])
            ->assertRedirect(route('applicant.account'));

        $this->get(route('applicant.account'))
            ->assertOk()
            ->assertSee('Asha Patil')
            ->assertDontSee('Ravi Kale');

        // IDOR: another applicant's application id is a 404, not their data.
        $this->get(route('applicant.account', ['application' => $ravi->application_id]))->assertNotFound();
    }

    public function test_wrong_mobile_or_unknown_email_gets_the_same_error(): void
    {
        $this->apply();

        $this->from(route('applicant.login'))
            ->post(route('applicant.login.submit'), ['email' => 'asha@example.com', 'password' => '0000000000'])
            ->assertSessionHasErrors('email');

        $this->post(route('applicant.login.submit'), ['email' => 'nobody@example.com', 'password' => '9876543210'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('applicant');
    }

    public function test_account_page_requires_login_and_logout_ends_the_session(): void
    {
        $this->get(route('applicant.account'))->assertRedirect(route('applicant.login'));

        $this->apply();
        $this->post(route('applicant.login.submit'), ['email' => 'asha@example.com', 'password' => '9876543210']);
        $this->assertAuthenticated('applicant');

        $this->post(route('applicant.logout'))->assertRedirect(route('applicant.login'));
        $this->assertGuest('applicant');
        $this->get(route('applicant.account'))->assertRedirect(route('applicant.login'));
    }

    public function test_applicant_login_cannot_open_the_admin_panel(): void
    {
        $this->apply();
        $this->post(route('applicant.login.submit'), ['email' => 'asha@example.com', 'password' => '9876543210']);

        $this->assertGuest('web');
        $this->get('/admin')->assertRedirect();
        $this->assertFalse(User::query()->where('email', 'asha@example.com')->exists());
    }

    public function test_duplicate_email_is_rejected_even_for_a_different_internship_or_mobile(): void
    {
        $this->apply();
        $other = Internship::create([
            'domain_id' => $this->domain->id, 'title' => 'Design Intern', 'slug' => 'design-intern',
            'status' => InternshipStatus::Published,
        ]);

        $this->from(route('internships.index'))
            ->apply(['internship_id' => $other->id, 'email' => 'ASHA@example.com', 'phone' => '9000000000'])
            ->assertSessionHasErrors('email');

        $this->assertSame(1, InternshipApplication::count());

        $applicant = Applicant::firstWhere('email', 'asha@example.com');
        $this->assertTrue(Hash::check('9876543210', $applicant->password), 'original login must keep working');
    }

    public function test_duplicate_mobile_number_is_rejected_for_a_different_email(): void
    {
        $this->apply();

        $this->from(route('internships.index'))
            ->apply(['email' => 'someone.else@example.com', 'phone' => '9876543210'])
            ->assertSessionHasErrors('phone');

        $this->assertSame(1, InternshipApplication::count());
        $this->assertNull(Applicant::firstWhere('email', 'someone.else@example.com'));
    }

    public function test_mobile_stored_with_a_country_prefix_still_counts_as_a_duplicate(): void
    {
        $this->apply();
        InternshipApplication::query()->update(['phone' => '+919876543210']);

        $this->from(route('internships.index'))
            ->apply(['email' => 'new.person@example.com', 'phone' => '9876543210'])
            ->assertSessionHasErrors('phone');
    }

    public function test_status_change_is_recorded_and_visible_to_the_applicant_but_not_the_private_notes(): void
    {
        $this->apply();
        $application = InternshipApplication::firstOrFail();

        $application->update([
            'status' => InternshipApplicationStatus::InterviewScheduled,
            'applicant_remarks' => 'Please carry your ID card.',
            'notes' => 'INTERNAL-ONLY-NOTE',
            'interview_at' => now()->addDays(3),
            'interview_mode' => 'online',
            'interview_details' => 'Meet link: https://meet.example.com/abc',
        ]);

        $this->assertCount(2, $application->fresh()->histories);

        $this->post(route('applicant.login.submit'), ['email' => 'asha@example.com', 'password' => '9876543210']);

        $this->get(route('applicant.account'))
            ->assertOk()
            ->assertSee('Interview Scheduled')
            ->assertSee('Please carry your ID card.')
            ->assertSee('meet.example.com')
            ->assertDontSee('INTERNAL-ONLY-NOTE');
    }
}
