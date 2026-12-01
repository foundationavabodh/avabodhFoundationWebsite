@php($headerVariant = 'inner')
@extends('layouts.app')

@push('styles')
    <style>
        .camp-page, .camp-page h1, .camp-page h2, .camp-page h3, .camp-page h4, .camp-page a, .camp-page p, .camp-page span { text-transform: none; }
        .camp-card { background: #fff; border-radius: 20px; overflow: hidden; box-shadow: var(--box-shadow); height: 100%; display: flex; flex-direction: column; }
        .camp-card .camp-cover { position: relative; aspect-ratio: 16 / 10; background: var(--bg); overflow: hidden; }
        .camp-card .camp-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .camp-badge { position: absolute; top: 14px; left: 14px; padding: 5px 12px; border-radius: 30px; font-size: 13px; font-weight: 600; color: #fff; background: var(--theme); }
        .camp-badge.is-capped { background: var(--theme-2); }
        .camp-badge.is-paused { background: #b7791f; }
        .camp-badge.is-closed { background: #6b7280; }
        .camp-card .camp-body { padding: 26px 26px 28px; display: flex; flex-direction: column; flex: 1; }
        .camp-card h4 { font-size: 22px; margin-bottom: 10px; }
        .camp-card h4 a:hover { color: var(--theme); }
        .camp-card p { color: var(--text); opacity: .85; margin-bottom: 18px; }
        .camp-progress { height: 10px; background: #e6efe9; border-radius: 10px; overflow: hidden; }
        .camp-progress > span { display: block; height: 100%; background: linear-gradient(90deg, var(--theme), var(--highlight, #BBD540)); border-radius: 10px; }
        .camp-progress.is-full > span { background: var(--theme-2); }
        .camp-meta { display: flex; justify-content: space-between; gap: 10px; font-size: 14px; margin: 10px 0 20px; color: var(--text); }
        .camp-meta strong { color: var(--header); }
        .camp-card .camp-cta { margin-top: auto; }
    </style>
@endpush

@section('content')

    <div class="breadcrumb-wrapper fix bg-cover" style="background-image: url({{ asset('assets/img/inner-page/breadcrumb.png') }});">
        <div class="container">
            <div class="page-heading">
                <div class="breadcrumb-sub-title">
                    <h1 class="wow fadeInUp" data-wow-delay=".3s">Fundraising Campaigns</h1>
                </div>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right"></i></li>
                    <li>Campaigns</li>
                </ul>
            </div>
        </div>
    </div>

    <section class="camp-page section-padding fix">
        <div class="container">
            @if ($campaigns->isEmpty())
                <div class="text-center py-5">
                    <p>There are no campaigns to show right now. Please check back soon.</p>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($campaigns as $campaign)
                        @php
                            $pct = $campaign->percentage_funded;
                            $statusClass = 'is-'.$campaign->status->value;
                            $statusLabel = match ($campaign->status->value) {
                                'active' => 'Active',
                                'capped' => 'Goal reached',
                                'paused' => 'Paused',
                                default => 'Closed',
                            };
                        @endphp
                        <div class="col-xl-4 col-lg-6 col-md-6">
                            <div class="camp-card">
                                <div class="camp-cover">
                                    <img src="{{ $campaign->cover_image ? Storage::disk('public')->url($campaign->cover_image) : asset('assets/img/causes/educational-empowerment.jpg') }}" alt="{{ $campaign->title }}" loading="lazy">
                                    <span class="camp-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                </div>
                                <div class="camp-body">
                                    <h4><a href="{{ route('campaigns.show', $campaign) }}">{{ $campaign->title }}</a></h4>
                                    @if ($campaign->short_description)
                                        <p>{{ \Illuminate\Support\Str::limit($campaign->short_description, 130) }}</p>
                                    @endif
                                    <div class="camp-progress {{ $pct >= 100 ? 'is-full' : '' }}" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                        <span style="width: {{ $pct }}%"></span>
                                    </div>
                                    <div class="camp-meta">
                                        <span><strong>{{ \App\Support\Money::inr($campaign->raised_amount_paise) }}</strong> raised of {{ \App\Support\Money::inr($campaign->goal_amount_paise) }}</span>
                                        <span>{{ $pct }}%</span>
                                    </div>
                                    <div class="camp-meta" style="margin-top:-8px">
                                        <span>{{ $campaign->supporters_count }} {{ \Illuminate\Support\Str::plural('supporter', $campaign->supporters_count) }}</span>
                                    </div>
                                    <a href="{{ route('campaigns.show', $campaign) }}" class="theme-btn camp-cta">
                                        {{ $campaign->is_accepting_donations ? 'Donate Now' : 'View Campaign' }}
                                        <i class="fa-solid fa-arrow-right-long"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{ $campaigns->links('pagination.theme') }}
            @endif
        </div>
    </section>

@endsection
