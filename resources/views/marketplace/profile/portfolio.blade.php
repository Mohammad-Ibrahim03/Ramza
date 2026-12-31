<header class="profile-section-bar profile-portfolio-heading">
    <div><h1 id="profile-section-heading">My work</h1><p>{{ $items->total() }} {{ Str::plural('project', $items->total()) }} in this portfolio</p></div>
    <nav class="profile-layout-picker" aria-label="Portfolio display">
        @foreach(['mosaic', 'grid'] as $layout)
            <a href="{{ \App\Support\ProfileUrl::to([$user->id, 'section' => 'portfolio', 'layout' => $layout]) }}"
                @if($display === $layout) aria-current="true" @endif>{{ ucfirst($layout) }}</a>
        @endforeach
    </nav>
    @if($isOwner)
        <div class="actions">
            @component('marketplace.profile.edit-section', ['id' => 'edit-portfolio-layout', 'title' => 'Edit default layout', 'action' => route('portfolio.update')])
                <label>Default layout<select class="form-select" name="portfolio_layout">
                    @foreach(['mosaic', 'grid'] as $layout)
                        <option value="{{ $layout }}" @selected(old('portfolio_layout', $profile->portfolio_layout === 'mosaic' ? 'mosaic' : 'grid') === $layout)>{{ ucfirst($layout) }}</option>
                    @endforeach
                </select></label>
            @endcomponent
            <a class="btn btn-primary" href="{{ route('portfolio.create') }}">Add work</a>
        </div>
    @endif
</header>
<div @class(['portfolio-catalogue', 'is-mosaic' => $display === 'mosaic'])>
    @forelse($items as $item)
        @php
            $cover = $item->media_kind === 'image'
                ? ($item->storage_path ? route('portfolio.media', $item) : $item->coverPreview($item->media_url))
                : $item->coverPreview($item->cover_url);
        @endphp
        <article class="panel portfolio-cover-card">
        <a class="portfolio-card-link" href="{{ \App\Support\ProfileUrl::to([$user->id, 'section' => 'portfolio', 'layout' => $display, 'work' => $item->id, 'page' => $items->currentPage()]) }}">
            <div class="portfolio-cover">
                @if($cover)<img loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" @if($variants = \App\Support\ResponsiveImage::srcset($cover, [360,720,1440])) srcset="{{ $variants }}" sizes="(max-width: 768px) 95vw, 580px" @endif src="{{ $cover }}" alt="">@endif
                @if($item->media_kind === 'video_embed')<span class="portfolio-play" aria-label="Video">&#9654;</span>
                @elseif(!$cover)<span class="portfolio-play" aria-hidden="true">&nearr;</span>@endif
            </div>
            <div class="portfolio-cover-caption"><span class="pill">{{ match($item->media_kind) { 'video_embed' => 'Motion', 'image' => 'Visual project', default => 'External project' } }}</span>
                <h2>{{ $item->title }}</h2>
                @if($isOwner)<span class="pill">{{ $item->is_public ? 'Public' : 'Private' }}</span>@endif
                <span class="text-link">View project <span aria-hidden="true">&nearr;</span></span>
            </div>
        </a>
        @if($item->is_public)
            @include('marketplace.partials.reaction', ['record' => $item, 'icon' => 'heart', 'action' => route('portfolio.reaction', $item)])
        @endif
        @if($isOwner) @include('marketplace.work.item-actions', ['profileLayout' => $display]) @endif
        </article>
    @empty
        <p class="panel empty-state">{{ $isOwner ? 'No portfolio items yet.' : 'No public portfolio items yet.' }}</p>
    @endforelse
</div>
@if($items->hasPages())<div class="mt-4">{{ $items->links() }}</div>@endif
