@php($headerVariant = 'inner')
@extends('layouts.app')



@section('content')

<?php
    $isRejected = $application?->status === \App\Enums\InternshipApplicationStatus::Rejected;
    $currentIndex = $application?->status?->timelineIndex();

    // State of each timeline step: done | current | upcoming. A rejected application
    // shows the steps it got through, then a final "Rejected" node (later steps are
    // hidden because they will not happen).
    $steps = [];
    if ($application) {
        foreach ($timeline as $index => $step) {
            if ($isRejected) {
                if ($index > $reachedIndex) {
                    break;
                }
                $state = 'done';
            } elseif ($index < $currentIndex) {
                $state = 'done';
            } elseif ($index === $currentIndex) {
                // The last step, once reached, is finished -- not "in progress".
                $state = $step === \App\Enums\InternshipApplicationStatus::Completed ? 'done' : 'current';
            } else {
                $state = 'upcoming';
            }
            $steps[] = ['label' => $step->getLabel(), 'state' => $state];
        }
        if ($isRejected) {
            $steps[] = ['label' => \App\Enums\InternshipApplicationStatus::Rejected->getLabel(), 'state' => 'rejected'];
        }
    }

    $statusColors = [
        'gray' => '#6c757d', 'info' => '#0dcaf0', 'warning' => '#f59e0b',
        'success' => '#198754', 'primary' => '#0d6efd', 'danger' => '#dc3545',
    ];
    $statusColor = $application ? ($statusColors[$application->status->getColor()] ?? '#6c757d') : '#6c757d';
?>

    {{-- Hero / Breadcrumb (same pattern as the other internship pages) --}}
    <div class="breadcrumb-wrapper fix bg-cover" style="background-image: url({{ asset('assets/img/inner-page/breadcrumb.png') }});">
        <div class="container">
            <div class="page-heading">
                <div class="breadcrumb-sub-title">
                    <h1 class="wow fadeInUp" data-wow-delay=".3s">My Application</h1>
                </div>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li><a href="{{ route('internships.index') }}">Internships</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li>My Application</li>
                </ul>
            </div>
        </div>
    </div>

    <section class="section-padding fix applicant-account">
        <div class="container">

            {{-- Welcome bar + logout --}}
            <div class="applicant-bar">
                <div>
                    <h2 class="applicant-welcome">Welcome, {{ $applicant->name }}</h2>
                    <p class="mb-0 applicant-muted">Here is the latest on your internship application.</p>
                </div>
                <form action="{{ route('applicant.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="theme-btn style-2">
                        Logout <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    </button>
                </form>
            </div>

            @if (! $application)
                <div class="applicant-card text-center">
                    <p class="mb-3">There is no internship application linked to your account yet.</p>
                    <a href="{{ route('internships.index') }}#apply" class="theme-btn">
                        Apply for an Internship <i class="fa-solid fa-arrow-right-long"></i>
                    </a>
                </div>
            @else

                {{-- Switcher when the applicant has applied to more than one internship --}}
                @if ($applications->count() > 1)
                    <div class="applicant-switch" role="tablist" aria-label="Your applications">
                        @foreach ($applications as $item)
                            <a href="{{ route('applicant.account', ['application' => $item->application_id]) }}"
                               class="{{ $item->is($application) ? 'active' : '' }}">
                                {{ $item->internship?->title ?? 'Internship' }}
                                <small>{{ $item->application_id }}</small>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="row g-4">
                    {{-- Applicant information --}}
                    <div class="col-lg-5">
                        <div class="applicant-card h-100">
                            <h3 class="applicant-card-title">Applicant Information</h3>
                            <dl class="applicant-dl">
                                <div><dt>Full Name</dt><dd>{{ $application->full_name }}</dd></div>
                                <div><dt>Application ID</dt><dd><strong>{{ $application->application_id }}</strong></dd></div>
                                <div><dt>Registered Email</dt><dd class="applicant-email">{{ $application->email }}</dd></div>
                                <div><dt>Mobile Number</dt><dd>{{ $application->phone ?: '—' }}</dd></div>
                                <div><dt>College / University</dt><dd>{{ $application->college_name ?: '—' }}</dd></div>
                                <div>
                                    <dt>Internship Domain</dt>
                                    <dd>{{ $application->preferredDomain?->name ?? $application->internship?->domain?->name ?? '—' }}</dd>
                                </div>
                                <div><dt>Applied For</dt><dd>{{ $application->internship?->title ?? '—' }}</dd></div>
                                <div><dt>Registration Date</dt><dd>{{ $application->submitted_at?->format('d M Y') ?? '—' }}</dd></div>
                            </dl>
                        </div>
                    </div>

                    {{-- Current status --}}
                    <div class="col-lg-7">
                        <div class="applicant-card h-100">
                            <h3 class="applicant-card-title">Application Status</h3>

                            <div class="applicant-status-head">
                                <span class="applicant-badge" style="background: {{ ['gray' => '#6c757d', 'info' => '#0dcaf0', 'warning' => '#f59e0b', 'success' => '#198754', 'primary' => '#0d6efd', 'danger' => '#dc3545'][$application->status->getColor()] ?? '#6c757d' }};">
                                    {{ $application->status->getLabel() }}
                                </span>
                                <span class="applicant-muted">
                                    Last updated
                                    {{ ($application->status_updated_at ?? $application->submitted_at)?->format('d M Y, h:i A') ?? '—' }}
                                </span>
                            </div>
                            <p class="mt-3">{{ $application->status->nextStepMessage() }}</p>

                            @if (filled($application->applicant_remarks))
                                <div class="applicant-note">
                                    <strong>Message from Avabodh Foundation</strong>
                                    <p class="mb-0">{!! nl2br(e($application->applicant_remarks)) !!}</p>
                                </div>
                            @endif

                            @if ($application->interview_at || filled($application->interview_details))
                                <div class="applicant-note applicant-note-interview">
                                    <strong><i class="fa-regular fa-calendar-check"></i> Interview Details</strong>
                                    <ul class="applicant-list">
                                        @if ($application->interview_at)
                                            <li><span>Date &amp; time</span> {{ $application->interview_at->format('l, d M Y \a\t h:i A') }}</li>
                                        @endif
                                        @if ($application->interviewModeLabel())
                                            <li><span>Mode</span> {{ $application->interviewModeLabel() }}</li>
                                        @endif
                                        @if (filled($application->interview_details))
                                            <li><span>Details</span> {!! nl2br(e($application->interview_details)) !!}</li>
                                        @endif
                                    </ul>
                                </div>
                            @endif

                            @if ($application->joining_date || $application->completion_date)
                                <div class="applicant-note">
                                    <strong><i class="fa-regular fa-clock"></i> Internship Dates</strong>
                                    <ul class="applicant-list">
                                        @if ($application->joining_date)
                                            <li><span>Joining date</span> {{ $application->joining_date->format('d M Y') }}</li>
                                        @endif
                                        @if ($application->completion_date)
                                            <li><span>Completion date</span> {{ $application->completion_date->format('d M Y') }}</li>
                                        @endif
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Progress timeline --}}
                    <div class="col-12">
                        <div class="applicant-card">
                            <h3 class="applicant-card-title">Application Progress</h3>
                            <ol class="applicant-timeline">
                                @foreach ($steps as $step)
                                    <li class="is-{{ $step['state'] }}"@if ($step['state'] === 'current') aria-current="step" @endif>
                                        <span class="marker" aria-hidden="true">
                                            @if ($step['state'] === 'done')
                                                <i class="fa-solid fa-check"></i>
                                            @elseif ($step['state'] === 'rejected')
                                                <i class="fa-solid fa-xmark"></i>
                                            @endif
                                        </span>
                                        <span class="label">{{ $step['label'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

@endsection

@push('styles')
    <style>
        /* The theme capitalises body text; keep emails and free text as entered. */
        .applicant-account, .applicant-account * { text-transform: none; }

        .applicant-bar { display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; align-items: center; margin-bottom: 32px; }
        .applicant-welcome { margin: 0 0 4px; font-size: 28px; }
        .applicant-muted { opacity: .75; font-size: 14px; }

        .applicant-card { background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 8px 30px rgba(0, 0, 0, .06); }
        .applicant-card-title { font-size: 20px; margin-bottom: 20px; }

        .applicant-dl > div { display: flex; gap: 12px; padding: 10px 0; border-bottom: 1px solid rgba(0, 0, 0, .07); }
        .applicant-dl > div:last-child { border-bottom: 0; }
        .applicant-dl dt { flex: 0 0 42%; font-weight: 600; font-size: 14px; opacity: .8; }
        .applicant-dl dd { margin: 0; flex: 1; word-break: break-word; }
        .applicant-email { word-break: break-all; }

        .applicant-status-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
        .applicant-badge { color: #fff; font-weight: 600; font-size: 14px; padding: 6px 16px; border-radius: 999px; }

        .applicant-note { background: rgba(0, 0, 0, .035); border-radius: 12px; padding: 16px 18px; margin-top: 16px; }
        .applicant-note strong { display: block; margin-bottom: 6px; }
        .applicant-note-interview { background: rgba(245, 158, 11, .12); }
        .applicant-list { list-style: none; margin: 8px 0 0; padding: 0; }
        .applicant-list li { padding: 4px 0; }
        .applicant-list li span { display: inline-block; min-width: 110px; font-weight: 600; opacity: .8; }

        .applicant-switch { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 24px; }
        .applicant-switch a { display: block; padding: 10px 16px; border-radius: 12px; background: rgba(0, 0, 0, .05); font-weight: 600; }
        .applicant-switch a small { display: block; font-weight: 400; opacity: .7; }
        .applicant-switch a.active { background: var(--theme, #1f6f43); color: #fff; }

        /* Vertical on phones, horizontal stepper from tablet up. */
        .applicant-timeline { list-style: none; margin: 0; padding: 0; position: relative; }
        .applicant-timeline li { position: relative; display: flex; align-items: center; gap: 14px; padding: 0 0 22px 0; }
        .applicant-timeline li:last-child { padding-bottom: 0; }
        .applicant-timeline li::before {
            content: ""; position: absolute; left: 15px; top: 32px; bottom: -2px; width: 2px; background: #d9dde3;
        }
        .applicant-timeline li:last-child::before { display: none; }
        .applicant-timeline .marker {
            flex: 0 0 32px; width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center;
            background: #e7eaee; color: #fff; font-size: 13px; position: relative; z-index: 1;
        }
        .applicant-timeline .label { font-weight: 600; opacity: .55; }
        .applicant-timeline .is-done .marker { background: #198754; }
        .applicant-timeline .is-done::before { background: #198754; }
        .applicant-timeline .is-done .label { opacity: 1; }
        .applicant-timeline .is-current .marker { background: #fff; border: 4px solid #f59e0b; box-shadow: 0 0 0 4px rgba(245, 158, 11, .2); }
        .applicant-timeline .is-current .label { opacity: 1; color: #b45309; }
        .applicant-timeline .is-rejected .marker { background: #dc3545; }
        .applicant-timeline .is-rejected .label { opacity: 1; color: #dc3545; }

        @media (min-width: 992px) {
            .applicant-timeline { display: flex; }
            .applicant-timeline li { flex: 1; flex-direction: column; text-align: center; padding: 0 6px; gap: 10px; align-items: center; }
            .applicant-timeline li::before { left: 50%; right: -50%; top: 15px; bottom: auto; width: auto; height: 2px; }
            .applicant-timeline li:last-child::before { display: none; }
            .applicant-timeline .label { font-size: 13px; line-height: 1.3; }
        }
        @media (max-width: 575px) {
            .applicant-card { padding: 20px 16px; }
            .applicant-dl > div { flex-direction: column; gap: 2px; }
            .applicant-dl dt { flex-basis: auto; }
        }
    </style>
@endpush
