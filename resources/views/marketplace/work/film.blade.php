<div class="film-stage" @if(count($swatches ?? []) >= 2) style="--screen:{{ $swatches[0] }};--play:{{ last($swatches) }}" @endif>
    <video controls playsinline preload="metadata" src="{{ route('blocks.show',$block) }}"></video>
    <button hidden type="button" aria-label="Play video">&#9654;</button>
</div>
