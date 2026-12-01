<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * An internship applicant's login account (guard "applicant"). Completely separate
 * from App\Models\User, which are the Filament admins -- an applicant cannot reach
 * /admin and nothing here grants any admin permission.
 *
 * Initial-version credentials: username = registered email, password = registered
 * mobile number. The mobile number is stored only as a bcrypt hash in `password`
 * (the `hashed` cast below); `phone` is kept for display and the admin reset action.
 * Because authentication goes through the ordinary Laravel guard, switching to
 * self-chosen passwords, OTP or a reset email later only means changing what is
 * written to `password` -- not this model, the guard or the login flow.
 */
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Applicant extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    /** Emails are matched case-insensitively, so they are always stored lowercase. */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => mb_strtolower(trim($value)));
    }

    public function applications(): HasMany
    {
        return $this->hasMany(InternshipApplication::class);
    }

    /**
     * The mobile number in the form used as the initial password: digits only, last
     * ten digits (so "+91 98765 43210" and "9876543210" are the same password).
     */
    public static function passwordFromPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    /**
     * Decides which account (if any) a brand-new application belongs to.
     *
     *  - No account for this email yet  -> one is created (password = hashed mobile).
     *  - Account exists and the mobile number matches its password -> linked to it.
     *  - Account exists but the mobile number differs -> NOT linked. The application
     *    is still recorded, but it does not appear in -- and does not change the
     *    credentials of -- the existing account. (Emails on the public form are not
     *    verified, so letting a submission re-link or re-key an account would let
     *    anyone who knows an email address see or take over that person's account.)
     *    An admin can resolve it with the "Reset applicant login" action.
     *
     * @return array{applicant: ?self, outcome: 'created'|'linked'|'mobile_mismatch'}
     */
    public static function forNewApplication(string $name, string $email, string $phone): array
    {
        $email = mb_strtolower(trim($email));
        $password = self::passwordFromPhone($phone);

        $existing = self::query()->where('email', $email)->first();

        if (! $existing) {
            try {
                $created = self::create([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $password,
                ]);

                return ['applicant' => $created, 'outcome' => 'created'];
            } catch (UniqueConstraintViolationException) {
                // Two submissions for the same new email at the same instant.
                $existing = self::query()->where('email', $email)->first();
            }
        }

        if ($existing && $password !== '' && Hash::check($password, $existing->password)) {
            return ['applicant' => $existing, 'outcome' => 'linked'];
        }

        return ['applicant' => null, 'outcome' => 'mobile_mismatch'];
    }

    /**
     * Admin action: make this application's mobile number the account's login and
     * attach the application to the account. Used when someone's own submission was
     * left unlinked (different mobile number) or they changed their number.
     */
    public static function resetLoginFromApplication(InternshipApplication $application): self
    {
        $password = self::passwordFromPhone($application->phone);

        $applicant = self::query()->where('email', mb_strtolower(trim($application->email)))->first()
            ?? new self(['name' => $application->full_name, 'email' => $application->email]);

        $applicant->phone = $application->phone;
        $applicant->password = $password;
        $applicant->save();

        $application->applicant()->associate($applicant)->save();

        return $applicant;
    }
}
