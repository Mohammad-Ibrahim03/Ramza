@if($featuredWork->isNotEmpty())
    <section class="panel profile-overview-work" aria-labelledby="profile-preview-heading">
        <div class="profile-section-bar">
            <h2 id="profile-preview-heading">Selected work</h2>
            <a class="text-link" href="{{ route('talent.show', [$user->id, 'section' => 'portfolio']) }}">View all</a>
        </div>
        <div class="profile-preview-grid">
            @foreach($featuredWork as $item)
                @php($image = $item->media_kind === 'image' ? ($item->storage_path ? route('portfolio.media', $item) : $item->media_url) : $item->cover_url)
                <a href="{{ route('talent.show', [$user->id, 'section' => 'portfolio', 'work' => $item->id]) }}">
                    <span class="profile-preview-media">
                        @if($image)<img src="{{ $image }}" alt="" loading="lazy" width="320" height="225">@endif
                        @if($item->media_kind === 'video_embed')<span class="portfolio-play" aria-label="Video">&#9654;</span>@endif
                    </span>
                    <strong>{{ $item->title }}</strong>
                </a>
            @endforeach
        </div>
    </section>
@endif
