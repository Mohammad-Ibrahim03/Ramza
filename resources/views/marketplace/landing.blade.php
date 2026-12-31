@extends('layouts.app')

@php($showcase = request()->routeIs('preview.ramza') || $rankedGroups !== null)
@section('title', 'Creative marketplace')
@section('main-class', 'landing-main')

@push('styles')
    @if($rankedGroups !== null)<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/talent-directory.css', '?v=original-colours') }}">@endif
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/marketplace-reactions.css') }}">
    @if($showcase)
        <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/ramza-preview.css', '?v=studio21') }}">
        <script type="module" src="{{ \App\Support\PageAsset::url('studio/ramza.js', '?v=studio22') }}"></script>
    @endif
@endpush

@section('content')
@if($showcase)
<div @class(['ramza-story','logo-story' => $rankedGroups !== null])>
    <div class="ramza-object" aria-hidden="true"></div>
@endif
<section class="landing-hero">
    @include('marketplace.partials.star-work')
    <canvas class="hero-pointer-trail" aria-hidden="true" hidden></canvas>
    <div class="container landing-intro">
        @if($showcase)<span class="eyebrow">RAMZA &nbsp; / &nbsp; Independent creatives</span>@endif
        <h1>@if($rankedGroups)Creative services.<br><em>On your terms.</em>@else Hire Jordan’s<br><em>creative talent.</em>@endif</h1>
        <p>Describe your project to find freelancers for free.<br class="d-none d-sm-inline">
            Compare portfolios, agree on a price and pay in stages.</p>
        <div class="hero-links">
            <a class="btn btn-primary" href="{{ route('talent.index') }}">Explore talent <span aria-hidden="true">&nearr;</span></a>
            <a class="text-link" href="#how-it-works">See how it works <span aria-hidden="true">&darr;</span></a>
        </div>
        @include('marketplace.partials.search', ['compact' => true])
    </div>
</section>

@if($showcase)
    @unless($rankedGroups) @include('marketplace.partials.preview-strip') @endunless
    <div class="container ramza-manifesto">
        @if($rankedGroups !== null)
            <div class="logo-destination" aria-hidden="true"><img src="/images/ramza-icon-light.png" alt=""></div>
            <p class="eyebrow">About RAMZA</p>
            <h2>One place for<br><em>creative work.</em></h2>
            <p>Order design, video, audio and writing services from freelancers in Jordan. Compare portfolios, agree on a price and follow the work through to delivery.</p>
        @else
        <p class="eyebrow">The collaboration</p>
        <h2>One brief.<br>Many ways<br><em>to make it.</em></h2>
        <p>A filmmaker sees a sequence. A designer sees a shape. Choose the perspective that fits your project.</p>
        @endif
    </div>
</div>
@if($rankedGroups)
    @include('marketplace.partials.talent-demo')
@endif
@endif
@if($rankedGroups)
    @include('marketplace.partials.order-story')
@else
<section class="landing-section container" id="how-it-works"  data-scroll-reveal>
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

@endif
<section class="landing-section container" id="craft" data-scroll-reveal>
    <div class="section-head">
        <div><p class="eyebrow">Explore disciplines</p><h2>Find your kind of creative.</h2></div>
        <a class="text-link" href="{{ route('talent.index') }}">View all talent <span aria-hidden="true">&nearr;</span></a>
    </div>
    @include($rankedGroups !== null ? 'marketplace.partials.craft-masonry' : 'marketplace.partials.gallery')
</section>

<section class="landing-section container" aria-labelledby="talent-heading" data-scroll-reveal>
    <div class="section-head"><div><p class="eyebrow">{{ $rankedGroups !== null ? 'Top ranked talent' : 'RAMZA talent' }}</p><h2 id="talent-heading">Meet the people behind the work.</h2></div></div>
    @if($rankedGroups !== null)
        @include('marketplace.partials.ranked-portraits')
    @else
    <div class="tile-grid landing-talent-grid">
        @forelse($talent as $person)
            @include('marketplace.partials.talent-card')
        @empty
            <p class="panel empty-state">No public profiles yet.</p>
        @endforelse
    </div>
    @endif
</section>

@if($reels)
<section class="landing-section container" aria-labelledby="reels-heading" data-reel-collection data-scroll-reveal>
    <div class="section-head">
        <div><p class="eyebrow">Selected footage</p><h2 id="reels-heading">See the work in motion.</h2></div>
        @unless($rankedGroups)<button type="button" class="btn btn-outline-primary" data-reel-toggle hidden>Pause reels</button>@endunless
    </div>
    <div class="{{ $rankedGroups !== null ? 'film-deck' : 'tile-grid' }}">
        @foreach($reels as $slug => $reel)
            <article class="{{ $rankedGroups !== null ? 'film-panel' : 'panel reel-card' }}" data-reel-card @if($rankedGroups !== null && $loop->first) data-active @endif>
                @isset($reel['project'])<a class="film-video-link" href="{{ $reel['project'] }}" aria-label="Open {{ $reel['title'] }}" tabindex="-1">@endisset
                <video class="demo-reel" muted loop playsinline preload="none"
                    poster="{{ asset('demo-media/'.$slug.'.jpg') }}" aria-label="{{ $reel['title'] }}">
                    <source src="{{ $reel['video'] ?? route('landing.reel', $slug, absolute: false) }}" type="video/webm">
                </video>
                @isset($reel['project'])</a>@endisset
                @if(isset($reel['project']))
                    <a class="film-author" href="{{ $reel['profile'] }}">{{ $reel['creator'] }}</a>
                    <h3><a href="{{ $reel['project'] }}" data-reel-work>{{ $reel['title'] }} ↗</a></h3>
                    <p>{{ $reel['category'] }}</p>
                @else
                    <h3>{{ $reel['title'] }}</h3>
                    <p>{{ $reel['category'] }} · {{ $reel['credit'] }}</p>
                @endif
                @if($rankedGroups !== null)
                    <button class="film-play" type="button" aria-label="Preview {{ $reel['title'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">▶</button>
                @endif
            </article>
        @endforeach
    </div>
</section>
@endif

@if($rankedGroups && $quotes->isNotEmpty())
    <section class="landing-section container" id="client-notes">
        <div class="section-head"><div><p class="eyebrow">Five-star reviews</p><h2>What clients say.</h2></div></div>
        <div class="review-window"><div class="review-belt">
            @foreach($quotes as $quote)
                <a class="client-review" href="{{ auth()->user()?->is_active ? route('account.member', $quote->reviewer_id) : (($quote->member_slug ?? null) && ($quote->member_public ?? false) ? route('members.named',$quote->member_slug) : route('landing', ['company'=>$quote->reviewer_id])) }}">
                    <div class="client-identity">
                        @if($quote->picture)
                            <img src="{{ $quote->picture }}" width="54" height="54" alt="" loading="lazy" decoding="async" fetchpriority="low">
                        @else
                            <span aria-hidden="true" class="client-monogram" style="--hue:{{ crc32($quote->reviewer) % 360 }}">{{ str($quote->reviewer)->explode(' ')->filter()->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode('') }}</span>
                        @endif
                        <strong>{{ $quote->reviewer }}</strong>
                        <span class="client-stars" aria-label="5 stars">★★★★★</span>
                    </div>
                    <blockquote dir="auto">{{ $quote->comment }}</blockquote>
                    <span class="review-link">View company <span aria-hidden="true">↗</span></span>
                </a>
            @endforeach
        </div></div>
    </section>
@elseif($popularWork->isNotEmpty())
    @include('marketplace.partials.popular-work')
    <script src="{{ \App\Support\PageAsset::url('js/popular-work.js') }}" defer></script>
@endif

@if($showcase && !$rankedGroups)
    <div class="ramza-statement"><img src="/demo-media/ibrahim-amman.webp" loading="lazy" alt=""><h2>Made in Jordan.<br><em>Seen everywhere.</em></h2></div>
@endif
@if($rankedGroups)
    <div id="plans"></div>
@else
<section class="landing-section container" id="plans" data-scroll-reveal>
    <div class="section-head"><div><p class="eyebrow">Membership</p><h2>Plans for talent and teams.</h2><p>Talent search and match percentages are always free.</p></div></div>
@endif
    @foreach(['freelancer'  => 'For freelancers', 'company' => 'For companies'] as $audience => $label)
        @if(($group = $plans->where('audience', $audience))->isNotEmpty())
            <section @if($rankedGroups) id="plans-{{ $audience }}" @endif @class(['membership-group', 'landing-section container plan-section' => $rankedGroups !== null]) aria-labelledby="membership-{{ $audience }}">
                @if($rankedGroups)
                    <div class="section-head"><div>
                        <p class="eyebrow">Membership</p>
                        <h2 id="membership-{{ $audience }}">{{ $audience === 'company' ? 'Plans for companies' : 'Plans for freelancers' }}</h2>
                        <p>{{ $audience === 'company' ? 'Talent search and match percentages are always free.' : 'Compare portfolio visibility and tools for managing client projects.' }}</p>
                    </div></div>
                @else
                    <h3 id="membership-{{ $audience }}">{{ $label }}</h3>
                @endif
                <div @class(['membership-grid', 'membership-grid-companies' => $audience === 'company'])>
                    @each('marketplace.partials.membership-card', $group, 'plan')
                </div>
            </section>
        @endif
    @endforeach
@unless($rankedGroups)</section>@endunless
@include('marketplace.partials.sponsored-slider')
@include('marketplace.partials.faq')
<script src="{{ \App\Support\PageAsset::url('js/landing.js', '?v=studio15') }}" defer></script>
<script src="{{ \App\Support\PageAsset::url('js/hero-pointer-trail.js', '?v=dark-only') }}" defer></script>
@endsection
