@extends('layouts.app')

@section('title', 'Find talent')
@section('main-class', 'container page-content talent-directory')

@section('content')
<header class="directory-hero panel">
    <div><p class="eyebrow">RAMZA talent directory</p><h1>{{ $brief ? 'Your brief, understood' : 'Find your creative match.' }}</h1>
        <p>Explore verified talent, compare work, or tell us what you need.</p></div>
    <div class="directory-art" aria-hidden="true"></div>
</header>
<nav class="directory-categories" aria-label="Filter by discipline">
    <a href="{{ route('talent.index', request()->only(['description','deadline_days','verified','sort'])) }}" @if(!request('category')) aria-current="page" @endif>All disciplines</a>
    @foreach($categories as $category)
        <a href="{{ route('talent.index', [...request()->only(['description','deadline_days','verified','sort']), 'category' => $category]) }}"
            @if(request('category') === $category) aria-current="page" @endif>{{ Str::headline($category) }}</a>
    @endforeach
</nav>
<div class="directory-layout">
    <aside class="panel directory-filters" aria-label="Talent search and filters">
        <h2>Refine your search</h2>
        @include('marketplace.partials.search')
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
            <section class="panel section"><h2>Why these freelancers match</h2>
                <ul class="workspace-list">
                    @foreach($recommendations as $match)
                        <li><a class="text-link" href="{{ route('talent.show', $match['person']->user_id) }}">{{ $match['person']->full_name }}</a>
                            <small>Offers {{ $match['service'] }}.
                                @if($match['work'])
                                    {{ $match['count'] }} public {{ Str::plural('example', $match['count']) }} in this service.
                                    <a class="text-link" href="{{ route('talent.show', [$match['person']->user_id, 'section' => 'portfolio', 'work' => $match['work']->id]) }}">{{ $match['work']->title }} &nearr;</a>
                                @endif
                            </small>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <div class="section-head"><h2>Available talent</h2><p>{{ $talent->total() }} {{ Str::plural('profile', $talent->total()) }}</p></div>
        <div class="tile-grid directory-cards">
            @forelse($talent as $person)
                @include('marketplace.partials.talent-card')
            @empty
                <div class="panel empty-state"><h2>No matching profiles found.</h2><p>Try a broader brief or reset your filters.</p><a class="text-link" href="{{ route('talent.index') }}">Reset filters</a></div>
            @endforelse
        </div>
        <div class="mt-4">{{ $talent->links() }}</div>
    </section>
</div>
@endsection
