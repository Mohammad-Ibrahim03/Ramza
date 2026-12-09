@php
    $axes = collect(\App\Models\Review::CRITERIA)->map(fn ($label, $key) => ['label' => $label, 'score' => $reviewCriteria?->{$key}])->values();
    $point = static function (int $index, float $radius): array {
        $angle = deg2rad(72 * $index - 90);
        return [50 + cos($angle) * $radius, 50 + sin($angle) * $radius];
    };
    $position = static fn (array $coords): string => sprintf('--x: %.3F%%; --y: %.3F%%', ...$coords);
    $edge = static function (array $from, array $to) use ($position): string {
        $dx = $to[0] - $from[0];
        $dy = $to[1] - $from[1];
        return $position($from).sprintf('; --length: %.3F%%; --angle: %.3Fdeg', hypot($dx, $dy), rad2deg(atan2($dy, $dx)));
    };
    $points = $axes->map(fn ($axis, $index) => $axis['score'] === null ? null : $point($index, 6 * (float) $axis['score']));
@endphp
@if($points->contains(fn ($coords) => $coords !== null))
    <figure class="review-radar" aria-labelledby="review-radar-title">
        <figcaption>
            <h3 id="review-radar-title">Average by criterion</h3>
            @if($profile->rating_count)
                <strong class="review-radar-overall" aria-label="Overall client rating">{{ number_format($profile->rating_avg, 1) }}<small>/5</small></strong>
            @endif
        </figcaption>
        <div class="review-radar-stage">
            <div class="review-radar-plot" aria-hidden="true">
                @foreach(range(0, 4) as $index)
                    <span class="review-radar-line" style="{{ $edge([50, 50], $point($index, 30)) }}"></span>
                    @foreach(range(1, 5) as $level)
                        <span class="review-radar-line" style="{{ $edge($point($index, 6 * $level), $point(($index + 1) % 5, 6 * $level)) }}"></span>
                    @endforeach
                @endforeach
                @if($points->doesntContain(null))
                    <span class="review-radar-area" style="--shape: polygon({{ $points->map(fn ($coords) => sprintf('%.3F%% %.3F%%', ...$coords))->implode(', ') }})"></span>
                @endif
                @foreach($points as $index => $coords)
                    @if($coords !== null)
                        @php($next = $points[($index + 1) % 5])
                        @if($next !== null)
                            <span class="review-radar-line review-radar-outline" style="{{ $edge($coords, $next) }}"></span>
                        @endif
                        <span class="review-radar-point" style="{{ $position($coords) }}"></span>
                    @endif
                @endforeach
            </div>
            <ul class="review-radar-labels">
                @foreach($axes as $index => $axis)
                    <li style="{{ $position($point($index, $index === 0 ? 42 : ($index === 1 || $index === 4 ? 41 : 44))) }}">
                        <span>{{ $axis['label'] }}</span>
                        <strong>{{ $axis['score'] === null ? 'Not enough data' : number_format($axis['score'], 1).'/5' }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </figure>
@endif
