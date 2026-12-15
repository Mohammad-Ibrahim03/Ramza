@extends('layouts.app')
@section('title', 'Overview')
@section('content')
@php
    $counts = $summary['counts'];
    $timeline = $summary['timeline'];
    $recorded = $timeline->sum('payout');
    $delivered = $timeline->sum('deliveries');
    $peak = max(1, $timeline->max('deliveries'));
@endphp
<header class="panel studio-hero">
    <div>
        <p class="eyebrow">Freelancer overview</p>
        <h1>Welcome back, {{ Str::before(auth()->user()->full_name, ' ') }}.</h1>
        <p>{{ $delivered }} {{ Str::plural('delivery', $delivered) }} and ${{ number_format($recorded / 100, 2) }} USD in recorded payouts in the last {{ $days }} days.</p>
        <nav class="actions" aria-label="Workspace shortcuts">
            <a class="btn btn-primary" href="{{ route('workspace.projects') }}">Open projects &nearr;</a>
            <a class="btn btn-outline-primary" href="{{ route('calendar.index') }}">Calendar</a>
            <a class="btn btn-outline-primary" href="{{ route('cv-lab.index') }}">CV Lab</a>
        </nav>
        @if(auth()->user()->freelancerProfile?->cv_url && blank(auth()->user()->freelancerProfile->skills))
            <p><a href="{{ route('cv-lab.index') }}">Review skills from your application CV</a> in CV Lab. Nothing changes until you approve.</p>
        @endif
    </div>
    <div class="studio-overview-due">
        <span>Pending settlement</span>
        <strong class="studio-number"><span data-count-up="{{ $summary['due'] / 100 }}" data-count-prefix="$" data-count-decimals="2">${{ number_format($summary['due'] / 100, 2) }}</span> <small>USD</small></strong>
        <span class="text-muted">Funded projects in review</span>
    </div>
</header>
@include('marketplace.partials.freelancer-page-stats')
@if(config('services.weather.enabled'))
    @include('marketplace.partials.freelancer-weather')
@endif
<section class="studio-period section" aria-labelledby="studio-activity">
    <div><h2 id="studio-activity">Workspace activity</h2><p class="text-muted">{{ $timeline->first()['date'] }} – {{ $timeline->last()['date'] }} · UTC</p></div>
    <nav class="studio-range" aria-label="Activity period">
        @foreach([7, 30] as $range)
            <a href="{{ route('home', ['range' => $range]) }}" @if($days === $range) aria-current="true" @endif>{{ $range }} days</a>
        @endforeach
    </nav>
</section>
<div class="studio-board">
    <section class="panel studio-earnings" aria-labelledby="studio-payouts">
        <div class="section-head"><h3 id="studio-payouts">Recorded payouts</h3><span class="pill">USD</span></div>
        <strong class="studio-number" data-count-up="{{ $recorded / 100 }}" data-count-prefix="$" data-count-decimals="2">${{ number_format($recorded / 100, 2) }}</strong>
        <p class="text-muted">Period total · ${{ number_format($summary['recorded'] / 100, 2) }} all time</p>
        @if($summary['tips']->isNotEmpty())
            <p>Tips paid by clients in this period:
                {{ $summary['tips']->map(fn ($total, $currency) => $currency.' '.number_format($total / 100, 2))->implode(' · ') }}
            </p>
        @endif
        @include('marketplace.partials.freelancer-payout-chart')
    </section>
    <section class="panel studio-pipeline" aria-labelledby="studio-pipeline">
        <div class="section-head"><h3 id="studio-pipeline">Project pipeline</h3><span class="pill">All time</span></div>
        <div class="studio-donut" style="--segments: {{ $summary['segments'] ?: '#493854 0% 100%' }}" aria-hidden="true">
            <div><strong data-count-up="{{ $counts->sum() }}">{{ $counts->sum() }}</strong><small>Projects</small></div>
        </div>
        <ul class="studio-legend">
            @foreach($summary['pipeline'] as [$label, $color, $count])
                <li><span class="legend-dot" style="--segment: {{ $color }}"></span><span>{{ $label }}</span><strong>{{ $count }}</strong></li>
            @endforeach
        </ul>
    </section>
    @include('marketplace.partials.freelancer-visibility')
    @include('marketplace.partials.freelancer-rating')
    @include('marketplace.partials.freelancer-activity-chart')
    <section class="panel studio-deadlines" aria-labelledby="studio-deadlines">
        <div class="section-head"><h3 id="studio-deadlines">Next 7 days</h3><a class="text-link" href="{{ route('calendar.index') }}">Calendar &nearr;</a></div>
        <ul class="workspace-list">
            @forelse($summary['upcoming'] as $project)
                <li>
                    <a class="text-link" href="{{ route('calendar.index', ['month' => $project->deadline_at->copy()->setTimezone(\App\Support\LocalTime::zone(request()))->format('Y-m'), 'project' => $project->id]) }}#project-checklist">{{ $project->proposal->displayTitle() }}</a>
                    <small>@include('layouts.partials.local-time', ['value' => $project->deadline_at])</small>
                </li>
            @empty
                <li>No upcoming deadlines.</li>
            @endforelse
        </ul>
    </section>
    <section class="panel studio-deliveries" aria-labelledby="studio-deliveries">
        <div class="section-head"><h3 id="studio-deliveries">Delivery activity</h3><span class="pill">{{ $delivered }} delivered</span></div>
        <ol class="studio-heatmap" aria-label="Deliveries by day">
            @foreach($timeline as $point)
                <li title="{{ $point['date'] }}: {{ $point['deliveries'] }} deliveries" aria-label="{{ $point['date'] }}: {{ $point['deliveries'] }} deliveries"
                    style="--intensity: {{ $point['deliveries'] ? .25 + .75 * $point['deliveries'] / $peak : 0 }}">
                    <span>{{ $point['deliveries'] ?: '·' }}</span><small>{{ $point['date'] }}</small>
                </li>
            @endforeach
        </ol>
    </section>
</div>
<footer class="studio-weather-source" data-weather-source hidden>
    Weather data by <a href="https://open-meteo.com/" rel="noreferrer">Open-Meteo</a>
    (<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>)
</footer>
@endsection
