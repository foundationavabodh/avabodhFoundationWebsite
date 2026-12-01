<?php

namespace App\Models;

use App\Enums\InternshipApplicationStatus;
use BackedEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'application_id',
    'internship_id',
    'applicant_id',
    'full_name',
    'email',
    'email_verified_at',
    'country_code',
    'phone',
    'preferred_domain_id',
    'college_name',
    'address',
    'skills',
    'status',
    'status_updated_at',
    'notes',
    'applicant_remarks',
    'interview_at',
    'interview_mode',
    'interview_details',
    'joining_date',
    'completion_date',
    'submitted_at',
])]
class InternshipApplication extends Model
{
    /**
     * How an interview is held -- stored as the key, shown to the applicant as the
     * label.
     *
     * @var array<string, string>
     */
    public const INTERVIEW_MODES = [
        'online' => 'Online',
        'in_person' => 'In person',
        'phone' => 'Phone call',
    ];

    /**
     * Characters used for the random part of application_id. Uppercase letters and
     * digits, with visually ambiguous ones removed (0/O, 1/I/L) so an applicant can
     * read a code back over the phone or retype it without confusion.
     */
    private const ID_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Matches the `status` column's database-level default. Without this, a freshly
     * created model only reflects that default after an explicit refresh/fresh()
     * call -- Eloquent doesn't re-fetch after INSERT -- so ->status would read as
     * null in the same request the application was just submitted in (the same
     * pitfall WebsiteSetting::current()'s own code comments call out).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => InternshipApplicationStatus::class,
            'email_verified_at' => 'datetime',
            'submitted_at' => 'datetime',
            'status_updated_at' => 'datetime',
            'interview_at' => 'datetime',
            'joining_date' => 'date',
            'completion_date' => 'date',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    /**
     * The applicant login account this application belongs to (null when the
     * submission could not be linked -- see Applicant::forNewApplication()).
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    /**
     * The applicant's stated general domain of interest -- may differ from the
     * specific internship() they applied to.
     */
    public function preferredDomain(): BelongsTo
    {
        return $this->belongsTo(InternshipDomain::class, 'preferred_domain_id');
    }

    /**
     * Status / remarks changes over time, newest first.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(InternshipApplicationHistory::class)->latest('created_at')->latest('id');
    }

    public function interviewModeLabel(): ?string
    {
        return self::INTERVIEW_MODES[$this->interview_mode] ?? null;
    }

    /**
     * Generate a unique, applicant-facing application id in the form "AVB-INT-XXXX".
     * Retries on the astronomically unlikely event of a collision.
     */
    public static function generateApplicationId(): string
    {
        do {
            $candidate = 'AVB-INT-'.self::randomCode(4);
        } while (self::query()->where('application_id', $candidate)->exists());

        return $candidate;
    }

    /**
     * A random string of the given length drawn from ID_ALPHABET. Str::random()
     * isn't used here since it draws from base64's alphabet (mixed case, no
     * exclusions), not the restricted, unambiguous set we want for a code
     * applicants may need to read or retype.
     */
    private static function randomCode(int $length): string
    {
        $alphabetLength = strlen(self::ID_ALPHABET);
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ID_ALPHABET[random_int(0, $alphabetLength - 1)];
        }

        return $code;
    }

    protected static function booted(): void
    {
        static::creating(function (self $application) {
            if (blank($application->application_id)) {
                $application->application_id = self::generateApplicationId();
            }

            $application->status_updated_at ??= now();
        });

        // First history row: the submission itself.
        static::created(function (self $application) {
            $application->histories()->create([
                'from_status' => null,
                'to_status' => self::statusValue($application->status),
                'remarks' => null,
                'changed_by' => null,
            ]);
        });

        static::updating(function (self $application) {
            if ($application->isDirty('status')) {
                $application->status_updated_at = now();
            }
        });

        // Every status change -- or new applicant-visible remark -- is recorded with
        // the admin who made it, so "who told the applicant what, and when" is never
        // lost when a later edit overwrites the current value.
        static::updated(function (self $application) {
            if (! $application->wasChanged(['status', 'applicant_remarks'])) {
                return;
            }

            $application->histories()->create([
                'from_status' => self::statusValue($application->getOriginal('status')),
                'to_status' => self::statusValue($application->status),
                'remarks' => $application->applicant_remarks,
                // The Filament panel runs on the default "web" guard.
                'changed_by' => Auth::guard('web')->id(),
            ]);
        });
    }

    private static function statusValue(mixed $status): ?string
    {
        return $status instanceof BackedEnum ? (string) $status->value : ($status !== null ? (string) $status : null);
    }
}
