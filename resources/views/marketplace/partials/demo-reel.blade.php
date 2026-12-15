@php($reelUrl = route('portfolio.reel', $item, absolute: false))
<video class="demo-reel" @if($ambient ?? false) muted loop @else controls @endif playsinline preload="{{ ($ambient ?? false) ? 'none' : 'metadata' }}"
    @if($item->cover_url) poster="{{ $item->coverPreview($item->cover_url) }}" @endif
    aria-label="{{ $item->title }}">
    <source src="{{ $reelUrl }}" type="video/webm">
    <a href="{{ $reelUrl }}">Download this reel</a>
</video>
