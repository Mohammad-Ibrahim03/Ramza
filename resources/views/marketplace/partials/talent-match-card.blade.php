@php($person = $match['person'])
<article class="panel directory-match-card directory-match-{{ $position }}" data-profile-impression="{{ $person->user_id }}">
    <div class="directory-match-heading">
        @if($person->avatar ?? null)
            <img @if($variants = \App\Support\ResponsiveImage::srcset($person->avatar, [96,192])) srcset="{{ $variants }}" sizes="64px" @endif src="{{ $person->avatar }}" width="64" height="64" loading="lazy" decoding="async" alt="">
        @else
            <span class="person-avatar" aria-hidden="true" style="{{ $person->gradient ?? '' }}">{{ mb_substr($person->full_name, 0, 1) }}</span>
        @endif
        <div>
            <h3><a href="{{ \App\Support\ProfileUrl::to($person->user_id) }}">{{ $person->full_name }}</a></h3>
    @isset($person->matchPercent)<small title="Keyword similarity to your brief, independent of paid visibility">{{ $person->matchPercent }}% match</small>@endisset
            <small>{{ $person->city ?? 'Jordan' }} @if($person->rating_avg > 0) · ★ {{ number_format($person->rating_avg, 1) }} @endif</small>
        </div>
        <span class="directory-match-position" aria-label="Match position {{ $position }}">{{ $position }}</span>
    </div>
    <p>{{ $person->headline ?: 'Independent creative' }}</p>
    <div class="directory-match-evidence">
        <strong>{{ $match['service'] }}</strong>
        @if($match['work'])
            <a class="text-link" href="{{ \App\Support\ProfileUrl::to([$person->user_id, 'section' => 'portfolio', 'work' => $match['work']->id]) }}">{{ $match['work']->title }} &nearr;</a>
        @endif
    </div>
</article>
