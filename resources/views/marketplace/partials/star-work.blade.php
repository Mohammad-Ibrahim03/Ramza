@php \App\Support\ProfileUrl::preload(collect($stars)->pluck('freelancer_id')); @endphp
@foreach($stars as $work)
    <button class="work-star star-{{ $loop->iteration }}" type="button" popovertarget="star-{{ $work->id }}" aria-label="Discover {{ $work->title }}"><span aria-hidden="true">&#10022;</span>
        <svg class="portal-bird" aria-hidden="true" viewBox="0 0 108 92" fill="none">
            <g fill="#352851">
                <path class="far-wing" d="M34 45C31 24 49 8 76 1Q55 18 55 35L60 44Z"/>
                <path d="M52 42Q72 45 95 29L72 46 95 63Q72 47 52 50Z"/>
                <path d="M10 46L21 43Q25 36 35 40Q49 37 68 46Q49 55 35 52Q25 56 21 49Z"/>
                <g class="near-wing">
                    <path d="M34 47C28 69 51 87 79 91Q53 75 55 57L60 48Z"/>
                    <path d="M35 50Q34 73 69 87Q42 70 44 51Z" fill="var(--feather)"/>
                </g>
            </g>
        </svg>
    </button>
    <aside popover class="star-preview" id="star-{{ $work->id }}" aria-labelledby="title-{{ $work->id }}">
        <button type="button" class="star-close" popovertarget="star-{{ $work->id }}" popovertargetaction="hide" aria-label="Close">&times;</button>
        <img loading="lazy" @if($variants = \App\Support\ResponsiveImage::srcset($work->storage_path ? route('portfolio.media', $work) : $work->coverPreview($work->media_url), [360,720])) srcset="{{ $variants }}" sizes="360px" @endif decoding="async" src="{{ $work->storage_path ? route('portfolio.media', $work) : $work->coverPreview($work->media_url) }}" alt="">
        <h3 id="title-{{ $work->id }}">{{ $work->title }}</h3>
        <p>&#9829; {{ number_format($work->likes) }} {{ Str::plural('like', $work->likes) }} @if($work->opens) &middot; {{ number_format($work->opens) }} unique {{ Str::plural('session', $work->opens) }} @endif</p>
        <a class="btn btn-primary" href="{{ \App\Support\ProfileUrl::to([$work->freelancer_id, 'section'=>'portfolio','work'=>$work->id]) }}">Explore project &nearr;</a>
    </aside>
@endforeach
