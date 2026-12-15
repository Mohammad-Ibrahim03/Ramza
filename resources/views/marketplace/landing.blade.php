@extends('layouts.app')

@section('title', 'Creative marketplace')
@section('main-class', 'landing-main')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/marketplace-reactions.css') }}">
@endpush

@section('content')
<section class="landing-hero">
    @include('marketplace.partials.star-work')
    <canvas class="hero-pointer-trail" aria-hidden="true" hidden></canvas>
    <div class="container landing-intro">
        <h1>Good work starts<br>with <em>good people.</em></h1>
        <p>Bring your next idea to life with independent creatives.<br class="d-none d-sm-inline">
            Explore their work and find the right fit for your project.</p>
        <div class="hero-links">
            <a class="btn btn-primary" href="{{ route('talent.index') }}">Explore talent <span aria-hidden="true">&nearr;</span></a>
            <a class="text-link" href="#craft">Browse disciplines <span aria-hidden="true">&darr;</span></a>
        </div>
        @include('marketplace.partials.search', ['compact' => true])
    </div>
</section>

<section class="landing-section container" id="craft" data-scroll-reveal>
    <div class="section-head">
        <div><p class="eyebrow">Explore disciplines</p><h2>Find your kind of creative.</h2></div>
        <a class="text-link" href="{{ route('talent.index') }}">View all talent <span aria-hidden="true">&nearr;</span></a>
    </div>
    @include('marketplace.partials.gallery')
</section>

<section class="landing-section container" aria-labelledby="talent-heading" data-scroll-reveal>
    <div class="section-head"><div><p class="eyebrow">RAMZA talent</p><h2 id="talent-heading">Meet the people behind the work.</h2></div></div>
    <div class="tile-grid landing-talent-grid">
        @forelse($talent as $person)
            @include('marketplace.partials.talent-card')
        @empty
            <p class="panel empty-state">No public profiles yet.</p>
        @endforelse
    </div>
</section>

<section class="landing-section container" aria-labelledby="reels-heading" data-reel-collection data-scroll-reveal>
    <div class="section-head">
        <div><p class="eyebrow">Selected footage</p><h2 id="reels-heading">See the work in motion.</h2></div>
        <button type="button" class="btn btn-outline-primary" data-reel-toggle hidden>Pause reels</button>
    </div>
    <div class="tile-grid">
        @foreach($reels as $slug => $reel)
            <article class="panel reel-card" data-reel-card>
                <video class="demo-reel" muted loop playsinline preload="none"
                    poster="{{ asset('demo-media/'.$slug.'.jpg') }}" aria-label="{{ $reel['title'] }}">
                    <source src="{{ route('landing.reel', $slug, absolute: false) }}" type="video/webm">
                </video>
                <h3>{{ $reel['title'] }}</h3>
                <p>{{ $reel['category'] }} · <a href="{{ $reel['source'] }}">{{ $reel['credit'] }}</a></p>
            </article>
        @endforeach
    </div>
</section>

@if($popularWork->isNotEmpty())
    @include('marketplace.partials.popular-work')
    <script src="{{ asset('js/popular-work.js') }}" defer></script>
@endif

<section class="landing-section container" id="how-it-works" data-scroll-reveal>
    <div class="process-panel panel">
        <div class="section-head"><div><p class="eyebrow">How projects work</p><h2>From first brief to final file.</h2></div></div>
        <ol class="project-scrollline" data-project-timeline>
            <li><div><h3>Describe and match</h3><p>Find specialists who fit your brief.</p></div></li>
            <li><div><h3>Agree on a proposal</h3><p>Confirm deliverables, deadlines and fees.</p></div></li>
            <li><div><h3>Pay 50% to start</h3><p>Preview the work before settling the balance.</p></div></li>
            <li><div><h3>Download and review</h3><p>Download after payment and raise issues within 24 hours.</p></div></li>
        </ol>
    </div>
</section>

<section class="landing-section container" id="plans" data-scroll-reveal>
    <div class="section-head"><div><p class="eyebrow">Membership</p><h2>Plans for talent and teams.</h2><p>Talent search and match percentages are always free.</p></div></div>
    @foreach(['freelancer' => 'For freelancers', 'company' => 'For companies'] as $audience => $label)
        @if(($group = $plans->where('audience', $audience))->isNotEmpty())
            <section class="membership-group" aria-labelledby="membership-{{ $audience }}">
                <h3 id="membership-{{ $audience }}">{{ $label }}</h3>
                <div @class(['membership-grid', 'membership-grid-companies' => $audience === 'company'])>
                    @each('marketplace.partials.membership-card', $group, 'plan')
                </div>
            </section>
        @endif
    @endforeach
</section>
@include('marketplace.partials.sponsored-slider')
@include('marketplace.partials.faq')
<script src="{{ asset('js/landing.js') }}" defer></script>
<script src="{{ asset('js/hero-pointer-trail.js') }}?v=dark-only" defer></script>
@endsection
