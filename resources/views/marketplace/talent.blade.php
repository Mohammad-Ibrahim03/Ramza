@extends('layouts.app')

@section('title', 'Find talent')
@section('main-class', 'container page-content talent-directory')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/talent-directory.css', '?v=original-colours') }}">
@endpush
@php \App\Support\ProfileUrl::preload($talent->getCollection()->pluck('user_id')); @endphp
@section('content')
<div class="talent-brief-layout">
<div class="talent-brief-content">
<header class="directory-hero panel">
    <div><p class="eyebrow">RAMZA talent directory</p><h1>{{ $brief ? 'Your brief, understood' : 'Find your creative match.' }}</h1>
        <p>Explore verified talent, compare work, or tell us what you need.</p>
    </div>
        @if(auth()->user()?->role === 'client')
            <button class="btn btn-primary mt-2" type="button" data-search-brief-open aria-expanded="false" aria-controls="search-brief-review">Review my request</button>
        @endif

</header>
<div class="directory-layout mt-4">
    <aside class="panel directory-filters" aria-label="Talent search and filters">
        @include('marketplace.partials.search', ['reviewBrief' => true])
    </aside>
    <section class="directory-results" aria-label="Talent results">
        @if($brief)
            <section class="panel brief-summary"><h2>What we understood</h2><div class="actions">
                @if($brief['service'])<span class="pill">{{ $brief['service'] }}</span>@endif
                @if($brief['style'])<span class="pill">{{ $brief['style'] }}</span>@endif
                @if($brief['timeline_days'])<span class="pill">{{ $brief['timeline_days'] }} {{ Str::plural('day', $brief['timeline_days']) }}</span>@endif
                @if($brief['estimated_min_price'])<span class="pill">From ${{ number_format($brief['estimated_min_price'] / 100, 2) }}</span>@endif
            </div></section>
        @endif
        @if($recommendations->isNotEmpty())
            <section class="directory-shortlist" aria-labelledby="directory-shortlist-title">
                <h2 id="directory-shortlist-title">Best matches for your brief</h2>
                <ol class="directory-shortlist-grid">
                    @foreach($recommendations as $match)
                        <li>@include('marketplace.partials.talent-match-card', ['position' => $loop->iteration])</li>
                    @endforeach
                </ol>
            </section>
        @endif
        @php($otherTalent = $talent->getCollection()->reject(fn ($person) => $recommendations->has($person->user_id)))
        <div class="section-head"><h2>{{ $recommendations->isNotEmpty() ? 'More talent' : 'Available talent' }}</h2><p>{{ $talent->total() }} matching {{ Str::plural('profile', $talent->total()) }} total</p></div>
        <div class="tile-grid directory-cards">
            @forelse($otherTalent as $person)
                @include('marketplace.partials.talent-card')
            @empty
                @if($recommendations->isEmpty())
                    <div class="panel empty-state"><h2>No matching profiles found.</h2><p>Try a broader brief or reset your filters.</p><a class="text-link" href="{{ route('talent.index') }}">Reset filters</a></div>
                @endif
            @endforelse
        </div>
        <div class="mt-4">{{ $talent->links() }}</div>
    </section>
</div>
</div>
@if(auth()->user()?->role === 'client')
    @include('marketplace.partials.search-brief-review')
@endif
</div>
@endsection
