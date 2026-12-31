@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/work-selection.css') }}">
@endpush
<script src="{{ \App\Support\PageAsset::url('js/work-selection.js') }}" defer></script>
<button class="btn btn-outline-primary mb-3" type="button" data-open-dialog="work-selection">Edit selected work</button>
<dialog id="work-selection" aria-labelledby="selection-title">
    <form action="{{ route('portfolio.selected') }}" method="POST" data-no-draft>
        @csrf @method('PATCH')
        <header>
            <h2 id="selection-title">Selected work</h2>
            <button type="button" data-dismiss aria-label="Close">×</button>
        </header>
        <p>Drag the handles or use the arrows. The first three appear on your profile. The first also leads Mosaic.</p>
        <div class="selection-layout">
            <section>
                <div class="selection-tools">
                    <strong>Live preview</strong>
                    <button type="button" data-reset>Use newest</button>
                </div>
                <div class="selection-tabs" aria-label="Preview layout" role="group">
                    <button type="button" data-mode="selected" aria-pressed="true">Selected</button>
                    <button type="button" data-mode="mosaic" aria-pressed="false">Mosaic</button>
                    <button type="button" data-mode="grid" aria-pressed="false">Grid</button>
                </div>
                <div class="selection-preview"></div>
                <small role="status"></small>
            </section>
            <ol aria-label="Public projects">
                @foreach($published as $item)
                    @php($image = $item->media_kind === 'image' ? ($item->storage_path ? route('portfolio.media', $item) : $item->media_url) : $item->cover_url)
                    <li data-id="{{ $item->id }}" data-position="{{ $item->position }}">
                        <span class="selection-handle" aria-hidden="true">⠿</span>
                        <span class="selection-art">
                            @if($image)
                                <img loading="lazy" src="{{ $item->coverPreview($image) }}" alt="">
                            @else
                                {{ Str::headline($item->media_kind) }}
                            @endif
                        </span>
                        <span class="selection-name">{{ $item->title }}</span>
                        <button type="button" data-shift="-1" aria-label="Move {{ $item->title }} up">↑</button>
                        <button type="button" data-shift="1" aria-label="Move {{ $item->title }} down">↓</button>
                    </li>
                @endforeach
            </ol>
        </div>
        <div data-values></div>
        <div class="actions">
            <button type="button" data-dismiss>Cancel</button>
            <button class="btn btn-primary">Save selected work</button>
        </div>
    </form>
</dialog>
