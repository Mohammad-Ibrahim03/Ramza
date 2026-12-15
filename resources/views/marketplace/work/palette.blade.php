        <div class="studio-palette">
            @foreach(explode(',',$block->content) as $hex)
                @php
                    $colour = trim($hex);
                    $valid = preg_match('/^#[a-f0-9]{6}$/i', $colour);
                @endphp
                @if($valid)
                    @php
                        $rgb = array_map(function($value) {
                            $v = hexdec($value)/255;
                            return $v <= .04045 ? $v/12.92 : (($v+.055)/1.055)**2.4;
                        }, str_split(substr($colour,1),2));
                        $light = .2126*$rgb[0] + .7152*$rgb[1] + .0722*$rgb[2] > .179;
                    @endphp
                    <button type="button" data-colour="{{ $colour }}" style="--swatch:{{ $colour }};--ink:{{ $light ? '#000' : '#fff' }}"><span style="background-color:var(--swatch)"></span>{{ $colour }}</button>
                @endif
            @endforeach
        </div>
