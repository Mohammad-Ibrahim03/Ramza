@php
    $model = $block->type === 'model';
    $interactive = $model || $block->type === 'panorama';
    $notes = $block->metadata['notes'] ?? null;
    $heading = explode(' / ', trim($block->metadata['caption'] ?? '') ?: ucfirst($block->type), 2);
@endphp
<section class="case-section spatial-panel">
    <div class="case-line">
        <h2>{{ $heading[0] }}@isset($heading[1]) <em>/</em> {{ $heading[1] }}@endisset</h2>
        @if($interactive)
            <div class="case-actions">
                @if($model)<button type="button" class="btn btn-outline-primary" data-reset-view hidden>Reset view</button>@endif
                <button class="btn btn-primary" type="button" data-viewer="{{ $block->type }}" data-src="{{ route('blocks.show',$block) }}" aria-expanded="false" aria-controls="stage-{{ $block->id }}">{{ $model ? 'Explore in 3D' : 'Look around 360°' }}</button>
            </div>
        @endif
    </div>
    @if($interactive)
        <div class="studio-media spatial-stage" id="stage-{{ $block->id }}" hidden>
            <span>{{ $model ? 'Drag to rotate · Scroll to zoom' : 'Drag to look around' }}</span>
        </div>
    @elseif($notes && $block->type === 'image')
        <div class="material-pair">
            @include('marketplace.work.block')
            <aside class="case-facts"><strong>Notes</strong><h2>{{ $notes['title'] }}</h2><p>{{ $notes['body'] }}</p></aside>
        </div>
    @else
        @include('marketplace.work.block')
    @endif
</section>
