<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A fundraising campaign. `raised_amount_paise` is deliberately NOT mass-assignable:
 * it is only ever changed by App\Services\DonationProcessor, inside a transaction that
 * holds a row lock on the campaign, after the payment gateway confirms a payment.
 */
#[Fillable([
    'slug',
    'title',
    'short_description',
    'description',
    'cover_image',
    'goal_amount_paise',
    'allow_overfunding',
    'status',
    'end_date',
])]
class Campaign extends Model
{
    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'goal_amount_paise' => 'integer',
            'raised_amount_paise' => 'integer',
            'allow_overfunding' => 'boolean',
            'end_date' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Campaign $campaign) {
            if (blank($campaign->slug) && filled($campaign->title)) {
                $campaign->slug = Str::slug($campaign->title);
            }

            // Hard cap: an ACTIVE campaign that has reached its goal is always CAPPED,
            // whichever path saved it (webhook, admin edit, a lowered goal...).
            if (
                $campaign->status === CampaignStatus::Active
                && ! $campaign->allow_overfunding
                && $campaign->goal_amount_paise > 0
                && $campaign->raised_amount_paise >= $campaign->goal_amount_paise
            ) {
                $campaign->status = CampaignStatus::Capped;
            }
        });
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /** Campaigns shown on the public site (everything except drafts). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', '!=', CampaignStatus::Draft->value);
    }

    /** goal - raised, never below zero. */
    protected function remainingAmountPaise(): Attribute
    {
        return Attribute::get(
            fn () => max(0, (int) $this->goal_amount_paise - (int) $this->raised_amount_paise)
        );
    }

    /**
     * 0-100. Rounds down so a campaign that is a hair short never reads "100%";
     * exactly 100 only once the goal is actually met.
     */
    protected function percentageFunded(): Attribute
    {
        return Attribute::get(function () {
            $goal = (int) $this->goal_amount_paise;
            if ($goal <= 0) {
                return 0;
            }
            if ((int) $this->raised_amount_paise >= $goal) {
                return 100;
            }

            return (int) floor(((int) $this->raised_amount_paise / $goal) * 100);
        });
    }

    protected function hasEnded(): Attribute
    {
        return Attribute::get(fn () => $this->end_date !== null && $this->end_date->isPast());
    }

    /**
     * Whether new donations may start. A deadline in the past stops donations too.
     * With overfunding switched on the goal is no longer a limit, so "remaining = 0"
     * does not block it.
     */
    protected function isAcceptingDonations(): Attribute
    {
        return Attribute::get(
            fn () => $this->status === CampaignStatus::Active
                && ! $this->has_ended
                && ($this->allow_overfunding || $this->remaining_amount_paise > 0)
        );
    }

    /**
     * Smallest donation allowed right now: the configured minimum, or whatever is left
     * if less than that remains on a capped campaign.
     */
    public function minimumDonationPaise(): int
    {
        $min = (int) config('fundraising.min_donation_paise', 10000);

        if (! $this->allow_overfunding && $this->remaining_amount_paise > 0) {
            return min($min, $this->remaining_amount_paise);
        }

        return $min;
    }

    public function supportersCount(): int
    {
        return $this->donations()->where('status', DonationStatus::Success->value)->count();
    }
}
