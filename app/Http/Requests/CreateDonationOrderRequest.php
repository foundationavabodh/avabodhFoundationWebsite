<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Everything a donor must supply before a payment order is created. The cap and
 * minimum-amount checks need the campaign, so they live in DonationController.
 */
class CreateDonationOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'donor_name' => is_string($this->donor_name) ? trim($this->donor_name) : $this->donor_name,
            'donor_email' => is_string($this->donor_email) ? trim($this->donor_email) : $this->donor_email,
            'donor_pan' => is_string($this->donor_pan) ? strtoupper(trim($this->donor_pan)) : $this->donor_pan,
            'needs_80g' => filter_var($this->input('needs_80g', true), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            // The real minimum depends on what is left on the campaign (see controller).
            'amount_paise' => ['required', 'integer', 'min:1', 'max:'.config('fundraising.max_donation_paise')],
            'donor_name' => ['required', 'string', 'min:2', 'max:150'],
            'donor_email' => ['required', 'email:rfc', 'max:150'],
            'donor_phone' => ['required', 'string', 'regex:/^(\+91[\s-]?|0)?[6-9][0-9]{9}$/'],
            'donor_address' => ['required', 'string', 'min:10', 'max:1000'],
            'donor_pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'needs_80g' => ['required', 'boolean'],
            'donor_pan' => [
                Rule::requiredIf(fn () => $this->boolean('needs_80g')),
                'nullable',
                'string',
                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/',
            ],
            'indian_citizen_declaration' => ['required', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donor_phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'donor_pincode.regex' => 'Enter a valid 6-digit PIN code.',
            'donor_pan.required' => 'PAN is required to issue an 80G tax-exemption certificate.',
            'donor_pan.regex' => 'Enter a valid PAN, for example ABCDE1234F.',
            'indian_citizen_declaration.accepted' => 'Please confirm you are an Indian citizen donating from an Indian bank account.',
            'indian_citizen_declaration.required' => 'Please confirm you are an Indian citizen donating from an Indian bank account.',
        ];
    }
}
