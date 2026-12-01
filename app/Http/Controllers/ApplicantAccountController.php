<?php

namespace App\Http\Controllers;

use App\Enums\InternshipApplicationStatus;
use App\Models\InternshipApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The signed-in applicant's own account page.
 *
 * Authorization: every query here starts from the authenticated applicant's own
 * applications() relation, so the optional ?application= selector can only ever pick
 * one of *their* applications -- another applicant's id simply 404s (no IDOR).
 * Admin-only fields (`notes`, history, who changed what) are never read here.
 */
class ApplicantAccountController extends Controller
{
    public function show(Request $request): View
    {
        $applicant = Auth::guard('applicant')->user();

        $applications = $applicant->applications()
            ->with(['internship', 'preferredDomain'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $selectedId = $request->query('application');

        $application = $selectedId
            ? $applications->firstWhere('application_id', (string) $selectedId)
            : $applications->first();

        abort_if($selectedId && ! $application, 404);

        // The history is read only to work out how far an application got before it
        // was rejected, so the timeline can show that progress -- the applicant never
        // sees the history rows themselves.
        $reachedIndex = null;

        if ($application && $application->status === InternshipApplicationStatus::Rejected) {
            $reachedIndex = $application->histories()
                ->get()
                ->map(fn ($history) => $history->to_status->timelineIndex())
                ->filter(fn ($index) => $index !== null)
                ->max();
        }

        return view('pages.internships.account', [
            'applicant' => $applicant,
            'applications' => $applications,
            'application' => $application,
            'timeline' => InternshipApplicationStatus::timeline(),
            'reachedIndex' => $reachedIndex ?? 0,
        ]);
    }
}
