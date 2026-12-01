<?php

namespace App\Http\Controllers;

use App\Enums\CampaignStatus;
use App\Enums\DonationStatus;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;

class CampaignController extends Controller
{
    /** Public listing: every campaign except drafts, live ones first. */
    public function index()
    {
        $campaigns = Campaign::query()
            ->visible()
            ->withCount(['donations as supporters_count' => fn ($q) => $q->where('status', DonationStatus::Success->value)])
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 WHEN 'capped' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();

        return view('pages.campaigns.index', ['campaigns' => $campaigns]);
    }

    public function show(Campaign $campaign)
    {
        abort_if($campaign->status === CampaignStatus::Draft, 404);

        return view('pages.campaigns.show', [
            'campaign' => $campaign,
            'supporters' => $campaign->supportersCount(),
            'presets' => (array) config('fundraising.preset_amounts', [500, 1000, 2500, 5000]),
        ]);
    }

    /** Live numbers for the progress widget (GET /campaigns/{slug}/status). */
    public function status(Campaign $campaign): JsonResponse
    {
        abort_if($campaign->status === CampaignStatus::Draft, 404);

        return response()->json([
            'id' => $campaign->id,
            'slug' => $campaign->slug,
            'status' => $campaign->status->value,
            'goal_amount_paise' => $campaign->goal_amount_paise,
            'raised_amount_paise' => $campaign->raised_amount_paise,
            'remaining_amount_paise' => $campaign->remaining_amount_paise,
            'percentage_funded' => $campaign->percentage_funded,
            'is_accepting_donations' => $campaign->is_accepting_donations,
            'allow_overfunding' => $campaign->allow_overfunding,
            'minimum_donation_paise' => $campaign->minimumDonationPaise(),
            'supporters' => $campaign->supportersCount(),
        ]);
    }
}
