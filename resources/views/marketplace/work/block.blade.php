@php
    $src = route('blocks.show',$block);
    $caption = $block->metadata['caption'] ?? $item->title;
@endphp
<div class="studio-media">
@switch($block->type)
    @case('image')
        <a href="{{ $src }}" target="_blank" rel="noopener"><img loading="lazy" decoding="async" src="{{ $src }}" alt="{{ $caption }}"></a>
        @break
    @case('text')
        @php($words = count(preg_split('/\s+/u',trim($block->content),-1,PREG_SPLIT_NO_EMPTY)))
        <article class="studio-reading"><small>{{ $words }} words &middot; {{ max(1,ceil($words/200)) }} min read</small><p dir="auto">{{ $block->content }}</p></article>
        @break
    @case('palette')
        @include('marketplace.work.palette')
        @break
    @case('compare')
        <div class="studio-compare">
            <img loading="lazy" decoding="async" src="{{ $src }}" alt="Before — {{ $caption ?: $item->title }}">
            <img loading="lazy" decoding="async" src="{{ route('blocks.show',[$block,'after']) }}" alt="After — {{ $caption ?: $item->title }}">
            <span class="compare-label compare-before" aria-hidden="true">Before</span>
            <span class="compare-label compare-after" aria-hidden="true">After</span>
            <input type="range" min="0" max="100" value="50" data-compare aria-label="Before / After" aria-valuetext="50% before, 50% after">
            <span class="compare-divider" aria-hidden="true"></span>
            <span class="compare-grip" aria-hidden="true">
                <svg viewBox="0 0 20 16" width="20" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 5 3 8l3 3M14 5l3 3-3 3"/>
                </svg>
            </span>
        </div>
        @break
    @case('video')
        @include('marketplace.work.film')
        @break
    @case('audio')
        <canvas width="800" height="110" aria-hidden="true" hidden></canvas>
        <audio controls preload="none" src="{{ $src }}"></audio>
        @break
    @case('pdf')
        @include('marketplace.work.pdf-button', ['document' => $block])

        @break
    @case('model')
    @case('panorama')
        <button class="btn btn-outline-primary" type="button" data-viewer="{{ $block->type }}" data-src="{{ $src }}">{{ $block->type==='model' ? 'Explore in 3D' : 'Look around 360°' }}</button>
        @break
@endswitch
</div>
