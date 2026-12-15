<section class="case-section">
    <div class="case-line"><h2>{{ $caption ?: 'Interaction states' }}</h2></div>
    <div class="state-grid" @if(count($swatches)>=4) style="--ink:{{ $swatches[0] }};--action:{{ $swatches[1] }};--highlight:{{ $swatches[2] }};--paper:{{ $swatches[3] }}" @endif>
        @foreach($states[$first->id] as [$label,$description,$kind])
            <article>
                <strong>{{ sprintf('%02d',$loop->iteration) }} &middot; {{ $label }}</strong>
                <div class="state-preview">
                    <b @class(['waiting'=>$kind==='pending','unavailable'=>$kind==='unavailable','confirmed'=>$kind==='success','alternative'=>$kind==='active'])>
                        @if($kind==='pending')<i></i>@elseif($kind==='success')&#10003; @endif
                        {{ $kind==='default' && Str::length($description)<35 ? rtrim($description,'.') : $label }}
                    </b>
                </div>
                <p>{{ $description }}</p>
            </article>
        @endforeach
    </div>
</section>
