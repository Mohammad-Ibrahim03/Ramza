<section class="case-section">
    <div class="case-line"><h2>{{ str_contains($caption, ':') ? Str::before($caption, ':') : ($caption && !str_contains($caption, ',') ? $caption : 'Interface tokens') }}</h2><small>Colour palette</small></div>
    <div class="token-grid">
        @foreach($roles as $i=>$role)
            <button type="button" data-colour="{{ $swatches[$i] }}"><span style="background:{{ $swatches[$i] }}"></span><b>{{ $role }}</b>{{ $swatches[$i] }}</button>
        @endforeach
    </div>
</section>
