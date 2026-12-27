<section class="panel work-library" id="portfolio">
    <div class="section-head"><h2>Portfolio library</h2><p>{{ $items->total() }} {{ Str::plural('item', $items->total()) }}</p></div>
    @if($published->isNotEmpty())
        @include('marketplace.work.selection')
    @endif
    <div class="work-library-grid">
    @forelse($items as $item)
        <article class="work-library-item">
            <div class="actions"><span class="pill">{{ Str::headline($item->media_kind) }}</span><span class="pill">{{ $item->is_public ? 'Public' : 'Private' }}</span></div>
            <h3>{{ $item->title }}</h3>
            <p>{{ Str::limit($item->description ?? '', 100) }}</p>
            @include('marketplace.work.item-actions')
        </article>
    @empty
        <p>Your published and private pieces will appear here.</p>
    @endforelse
    </div>
    {{ $items->withQueryString()->links() }}

</section>
