<?php

namespace App\Http\Requests;

use App\Enums\InternshipStatus;
use App\Models\Internship;
use App\Models\InternshipApplication;
use App\Models\InternshipDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInternshipApplicationRequest extends FormRequest
{
    /**
     * A failed submission goes back to the application form itself (#apply), not the
     * top of the page, so the errors are in view straight away.
     */
    protected function getRedirectUrl(): string
    {
        return route('internships.index').'#apply';
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // exists:internships,id alone isn't enough -- withValidator() below also
            // rejects a technically-existing internship that isn't published, so an
            // applicant can never submit against an unpublished/closed one.
            'internship_id' => ['required', 'integer', 'exists:internships,id'],

            'full_name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[\pL\s.\'-]+$/u'],
            'email' => ['required', 'string', 'email', 'max:255'],
            // country_code was dropped from the public form -- the column stays in
            // the database (nullable, always null going forward) so no migration is
            // needed and any pre-existing rows are unaffected.
            // Required + exactly 10 digits, same rule as the public contact form.
            'phone' => ['required', 'digits:10'],
            // Compulsory, and must be one of the active domains offered in the form.
            // (Only if no active domain exists at all does it fall back to optional, so
            // an empty domain list can never make the whole form impossible to submit.)
            'preferred_domain_id' => [
                InternshipDomain::query()->where('is_active', true)->exists() ? 'required' : 'nullable',
                'integer',
                Rule::exists('internship_domains', 'id')->where('is_active', true),
            ],
            // college_name is a <select> of common local colleges plus an "Other"
            // option; when "Other" is chosen, college_name_other holds the actual
            // free-text name the applicant typed (see InternshipController@store,
            // which swaps it in before saving -- the "Other" literal itself is
            // never persisted).
            'college_name' => ['required', 'string', 'max:255'],
            'college_name_other' => ['required_if:college_name,Other', 'nullable', 'string', 'max:255'],
            'address' => ['required', 'string', 'min:10', 'max:2000'],
            'skills' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Please enter your full name.',
            'full_name.min' => 'Please enter your full name.',
            'full_name.regex' => 'Name can only contain letters, spaces, apostrophes, periods and hyphens.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'phone.required' => 'Please enter your contact number.',
            'phone.digits' => 'Please enter a valid 10-digit contact number.',
            'preferred_domain_id.required' => 'Please select your preferred domain.',
            'preferred_domain_id.exists' => 'Please select a valid preferred domain.',
            'college_name.required' => 'Please select your college.',
            'college_name_other.required_if' => 'Please enter your college name.',
            'address.required' => 'Please enter your address.',
            'address.min' => 'Please enter your full address.',
            'internship_id.required' => 'Please select an internship to apply for.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $internshipId = $this->input('internship_id');
            $internship = Internship::find($internshipId);

            if ($internship && $internship->status !== InternshipStatus::Published) {
                $validator->errors()->add('internship_id', 'This internship is no longer accepting applications.');
            }

            // A person registers once. If this email address or this mobile number is
            // already on a submitted application (for ANY internship), the form is
            // rejected and they are pointed to Applicant Login instead. Emails are
            // compared case-insensitively; phone numbers on older rows may have been
            // stored with a +91 / 0 prefix, so any stored value ending in the same
            // 10 digits counts as the same number.
            $email = trim((string) $this->input('email'));
            $phone = preg_replace('/\D+/', '', (string) $this->input('phone'));

            if ($email !== '' && ! $validator->errors()->has('email')) {
                $emailTaken = InternshipApplication::query()
                    ->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower($email)])
                    ->exists();

                if ($emailTaken) {
                    $validator->errors()->add('email', 'This email address is already registered. Please use "Applicant Login" to check your application status.');
                }
            }

            if (strlen($phone) === 10 && ! $validator->errors()->has('phone')) {
                $phoneTaken = InternshipApplication::query()
                    ->where(fn ($q) => $q->where('phone', $phone)->orWhere('phone', 'like', '%'.$phone))
                    ->exists();

                if ($phoneTaken) {
                    $validator->errors()->add('phone', 'This mobile number is already registered. Please use "Applicant Login" to check your application status.');
                }
            }
        });
    }
}
