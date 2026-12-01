<?php

namespace App\Models;

use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'campaign_id',
    'gateway_order_id',
    'gateway_payment_id',
    'donor_name',
    'donor_email',
    'donor_phone',
    'donor_address',
    'donor_pincode',
    'donor_pan',
    'needs_80g',
    'indian_citizen_declared',
    'amount_paise',
    'payment_mode',
    'status',
    'receipt_number',
    'exceeded_cap',
    'gateway_response',
    'paid_at',
])]
class Donation extends Model
{
    protected function casts(): array
    {
        return [
            'status' => DonationStatus::class,
            // Encrypted at rest with APP_KEY. Do not rotate APP_KEY once real donations exist.
            'donor_pan' => 'encrypted',
            'needs_80g' => 'boolean',
            'indian_citizen_declared' => 'boolean',
            'amount_paise' => 'integer',
            'exceeded_cap' => 'boolean',
            'gateway_response' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** "XXXXX1234A": enough to recognise, not enough to misuse in an admin list. */
    protected function maskedPan(): Attribute
    {
        return Attribute::get(function () {
            $pan = (string) $this->donor_pan;

            return $pan === '' ? null : str_repeat('X', 5).substr($pan, 5);
        });
    }
}
