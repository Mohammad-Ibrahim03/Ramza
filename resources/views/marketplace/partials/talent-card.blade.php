<article class="panel talent-card" data-profile-impression="{{ $person->user_id }}" @unless(request()->routeIs('landing')) data-scroll-reveal @endunless>
    @if($person->avatar ?? null)
        <a class="talent-card-photo" href="{{ \App\Support\ProfileUrl::to($person->user_id) }}" aria-label="View {{ $person->full_name }}'s profile"><img @if($variants = \App\Support\ResponsiveImage::srcset($person->avatar, [192,360,720])) srcset="{{ $variants }}" sizes="(max-width: 600px) 90vw, 340px" @endif decoding="async" src="{{ $person->avatar }}" alt="" loading="lazy" width="384" height="384"></a>
    @elseif(request()->routeIs('talent.index'))
        <a class="talent-card-photo directory-initials" style="{{ $person->gradient ?? '' }}" href="{{ \App\Support\ProfileUrl::to($person->user_id) }}" aria-label="View {{ $person->full_name }}'s profile">{{ str($person->full_name)->explode(' ')->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}</a>
    @endif
    <div class="talent-card-top">
        @unless(($person->avatar ?? null) || request()->routeIs('talent.index'))<div class="talent-avatar" style="{{ $person->gradient ?? '' }}" aria-hidden="true">{{ str($person->full_name)->explode(' ')->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}</div>@endunless
        <div class="talent-badges">
            @if($person->boost)<span class="pill">Featured</span>@endif
            @if($person->has_badge)<span class="pill badge-verified">Verified</span>@endif
        </div>
    </div>
    <h3>{{ $person->full_name }}</h3>
    @isset($person->matchPercent)<small title="Keyword similarity to your brief, independent of paid visibility">{{ $person->matchPercent }}% match</small>@endisset
    <p>{{ $person->headline ?: 'Independent creative' }}</p>
    <div class="talent-meta"><span>{{ ucfirst($person->rank) }} &middot; {{ $person->city ?? 'Jordan' }}</span><span>@if(request()->routeIs('talent.index') && $person->rating_avg > 0)<span class="directory-star" aria-hidden="true">&#9733;</span> @endif{{ $person->rating_avg > 0 ? $person->rating_avg.'/5' : 'New' }}</span></div>
    <a class="text-link" href="{{ \App\Support\ProfileUrl::to($person->user_id) }}">View profile <span aria-hidden="true">&nearr;</span></a>
</article>
