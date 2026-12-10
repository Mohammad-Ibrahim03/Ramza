<article class="portfolio-detail">
    <header><p class="eyebrow">{{ match($item->media_kind) { 'video_embed' => 'Motion', 'image' => 'Visual project', default => 'External project' } }}</p>
        <h1>{{ $item->title }}</h1><p>By {{ $user->full_name }}</p>
    </header>
    <div class="portfolio-detail-grid">
        <div class="panel portfolio-detail-media">
            @if($item->media_kind === 'image')
                <img loading="lazy" src="{{ $item->storage_path ? route('portfolio.media', $item) : $item->media_url }}" alt="{{ $item->title }}">
            @elseif($item->isDemoReel())
                @include('marketplace.partials.demo-reel')
            @elseif($item->media_kind === 'video_embed')
                <iframe loading="lazy" src="{{ $item->media_url }}" title="{{ $item->title }}" referrerpolicy="strict-origin" allowfullscreen></iframe>
            @elseif($item->cover_url)
                <img loading="lazy" src="{{ $item->cover_url }}" alt="">
            @else
                <a class="btn btn-primary" href="{{ $item->media_url }}" rel="noreferrer">Open external project &nearr;</a>
            @endif
        </div>
        <section class="panel"><h2>Project details</h2>
            @if($isOwner)<p><span class="pill">{{ $item->is_public ? 'Public' : 'Private' }}</span></p>@endif
            @if($item->description)<p class="message">{{ $item->description }}</p>@else<p>No description has been added for this work.</p>@endif
            @if($item->media_kind === 'link' && $item->cover_url)<a class="text-link" href="{{ $item->media_url }}" rel="noreferrer">Open external project &nearr;</a>@endif
            @if($item->is_public)
                @include('marketplace.partials.reaction', ['record' => $item, 'icon' => 'heart', 'alignLeft' => true, 'action' => route('portfolio.reaction', $item)])
            @endif
            @if($isOwner) @include('marketplace.work.item-actions', ['profileLayout' => $display]) @endif
        </section>
    </div>
</article>
