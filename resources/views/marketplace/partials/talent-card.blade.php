<article class="panel talent-card" data-profile-impression="{{ $person->user_id }}" @unless(request()->routeIs('landing')) data-scroll-reveal @endunless>
    @if($person->avatar ?? null)
        <a class="talent-card-photo" href="{{ route('talent.show', $person->user_id) }}" aria-label="View {{ $person->full_name }}'s profile"><img src="{{ $person->avatar }}" alt="" loading="lazy" width="384" height="384"></a>
    @endif
    <div class="talent-card-top">
        @unless($person->avatar ?? null)<div class="talent-avatar" aria-hidden="true">{{ str($person->full_name)->explode(' ')->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}</div>@endunless
        <div class="talent-badges">
            @if($person->boost)<span class="pill">Featured</span>@endif
            @if($person->has_badge)<span class="pill badge-verified">Verified</span>@endif
        </div>
    </div>
    <h3>{{ $person->full_name }}</h3>
    <p>{{ $person->headline ?: 'Independent creative' }}</p>
    <div class="talent-meta"><span>{{ ucfirst($person->rank) }} &middot; {{ $person->city ?? 'Jordan' }}</span><span>{{ $person->rating_avg > 0 ? $person->rating_avg.'/5' : 'New' }}</span></div>
    <a class="text-link" href="{{ route('talent.show', $person->user_id) }}">View profile <span aria-hidden="true">&nearr;</span></a>
</article>
