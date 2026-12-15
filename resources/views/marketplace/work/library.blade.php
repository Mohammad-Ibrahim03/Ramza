<section class="panel work-library" id="portfolio">
    <div class="section-head"><h2>Portfolio library</h2><p>{{ $items->total() }} {{ Str::plural('item', $items->total()) }}</p></div>
    @if($published->isNotEmpty())
        <details class="mb-3" @if($errors->has('selected.*')) open @endif>
            <summary class="text-link">Edit selected work</summary>
            <form class="form-grid" action="{{ route('portfolio.selected') }}" method="POST">
                @csrf @method('PATCH')
                <small>Choose up to three different public projects in display order.</small>
                @foreach($published->take(3) as $slot => $current)
                    <label>Position {{ $slot + 1 }}
                        <select class="form-select" name="selected[]" required>
                            @foreach($published as $option)
                                <option value="{{ $option->id }}" @selected(old("selected.$slot", $current->id) === $option->id)>{{ $option->title }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
                <button class="btn btn-primary">Save selected work</button>
            </form>
        </details>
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
