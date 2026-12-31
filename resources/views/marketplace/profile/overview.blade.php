<div class="profile-overview">
    <section class="profile-identity panel" aria-labelledby="profile-section-heading">
        <div class="profile-cover-media">
            <img @if($variants = \App\Support\ResponsiveImage::srcset($customCover ?? ($cover ? ($cover->storage_path ? route('portfolio.media', $cover) : $cover->media_url) : asset('images/sanaa-canyon.webp')), [360,720,1440])) srcset="{{ $variants }}" sizes="100vw" @endif decoding="async" src="{{ $customCover ?? ($cover ? ($cover->storage_path ? route('portfolio.media', $cover) : $cover->media_url) : asset('images/sanaa-canyon.webp')) }}" alt="" width="1000" height="450" fetchpriority="high">
            @if($isOwner) @include('marketplace.profile.identity-editor') @endif
        </div>
        <div class="profile-identity-body">
            <div class="profile-person">
                @include('marketplace.profile.avatar', ['class' => 'profile-portrait'])
                <div class="profile-person-badges"><span class="pill">{{ ucfirst($profile->rank) }}</span>@if($badge)<span class="pill badge-verified">Verified</span>@endif</div>
            </div>
            <div class="profile-intro">
                    <h1 id="profile-section-heading" tabindex="-1">{{ $user->full_name }}</h1>
                    <p class="profile-headline">{{ $profile->headline ?: 'Independent creative' }}</p>
                    <p class="profile-location">{{ $profile->city ?? 'Jordan' }} &middot; {{ number_format($profile->points) }} points</p>
                    <div class="profile-action-row">
                        @if(auth()->user()?->role === 'client')
                            <form method="POST" data-start-chat action="{{ route('conversations.store', $user) }}">@csrf <button class="btn btn-primary">Message me <span aria-hidden="true">&nearr;</span></button></form>
                        @elseif(auth()->guest())
                            <a class="btn btn-primary" href="{{ route('login') }}">Log in to message <span aria-hidden="true">&nearr;</span></a>
                        @endif
                        <a class="btn btn-outline-primary" href="{{ \App\Support\ProfileUrl::to([$user->id, 'section' => 'portfolio']) }}">
                            Selected work <span aria-hidden="true">&nearr;</span>
                        </a>
                        @if($profile->public_cv && $profile->cv_url)
                            <a class="btn btn-outline-primary" href="{{ route('portfolio.cv', $profile) }}">Download CV</a>
                        @elseif($isOwner)
                            <span class="pill">{{ $profile->cv_url ? 'CV uploaded · Private' : 'No CV uploaded' }}</span>
                        @endif
                    </div>
            </div>
            <dl class="profile-numbers">
                <div><dt>Completed projects</dt><dd>{{ $completed }}</dd></div>
                <div><dt>On-time delivery</dt><dd>{{ $completed ? round($onTime / $completed * 100).'%' : 'Not rated' }}</dd></div>
                <div><dt>Client rating @if($profile->rating_count) &middot; {{ $profile->rating_count }} {{ Str::plural('review', $profile->rating_count) }} @endif</dt><dd>{{ $profile->rating_count ? number_format($profile->rating_avg, 1).'/5' : 'New' }}</dd></div>
            </dl>
        </div>
    </section>
    <div class="profile-overview-details">
        <div class="profile-overview-about">@include('marketplace.profile.about')</div>
        @if($startingPrice !== null)
            <section class="panel profile-starting-price" aria-label="Starting price">
                <p>Starting from</p>
                <strong>${{ number_format($startingPrice / 100, 2) }} <small>USD</small></strong>
                @if(auth()->user()?->role === 'client')
                    <form method="POST" data-start-chat action="{{ route('conversations.store', $user) }}">@csrf
                        <button class="btn btn-primary">Message {{ Str::before($user->full_name, ' ') }}</button>
                    </form>
                @elseif(auth()->guest())
                    <a class="btn btn-primary" href="{{ route('login') }}">Log in to message</a>
                @endif
            </section>
        @endif
        @include('marketplace.profile.selected-preview')
        <div class="profile-overview-services">@include('marketplace.profile.services')</div>
        <div class="profile-overview-reviews">@include('marketplace.profile.reviews')</div>
        @include('marketplace.profile.review-radar')
    </div>
</div>
