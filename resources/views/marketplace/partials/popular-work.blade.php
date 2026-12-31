<section class="landing-section container" aria-labelledby="popular-work-title">
    <div class="section-head"><h2 id="popular-work-title">Most liked work</h2></div>
    <div class="popular-work-strip" data-popular-work>
        <div class="popular-work-track">
            @php \App\Support\ProfileUrl::preload(collect($popularWork)->pluck('freelancer_id')); @endphp
            @foreach($popularWork as $item)
                @php
                    $preview = $item->media_kind === 'image'
                        ? ($item->storage_path ? route('portfolio.media', $item) : $item->coverPreview($item->media_url))
                        : $item->coverPreview($item->cover_url);
                @endphp
                <a class="popular-work-card" href="{{ \App\Support\ProfileUrl::to([$item->freelancer_id, 'section' => 'portfolio', 'work' => $item->id]) }}">
                    @if($preview)<img @if($variants = \App\Support\ResponsiveImage::srcset($preview, [360,720])) srcset="{{ $variants }}" sizes="320px" @endif src="{{ $preview }}" alt="" loading="lazy" decoding="async">
                    @elseif($item->hasLocalVideo())<video src="{{ route('portfolio.reel', $item) }}" muted playsinline loop preload="none" aria-hidden="true"></video>
                    @endif
                    <span class="popular-work-cover"><strong>{{ $item->title }}</strong><small>{{ $item->reactions_count }} {{ Str::plural('like', $item->reactions_count) }}</small></span>
                </a>
            @endforeach
        </div>
    </div>
</section>
