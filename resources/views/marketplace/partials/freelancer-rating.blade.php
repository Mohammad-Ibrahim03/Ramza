@php
    $count = (int) ($summary['rating']?->rating_count ?? 0);
    $rating = min(5, max(0, (float) ($summary['rating']?->rating_avg ?? 0)));
    $lit = $count ? (int) round($rating / 5 * 21) : 0;
@endphp
<section class="panel studio-rating" aria-labelledby="studio-rating">
    <div class="section-head"><h3 id="studio-rating">Average rating</h3><span class="pill">{{ $count }} {{ Str::plural('review', $count) }}</span></div>
    <div class="studio-rating-gauge">
        <svg viewBox="0 0 240 130" aria-hidden="true">
            @foreach(range(0, 20) as $tick)
                <line @class(['studio-rating-tick', 'is-lit' => $tick < $lit]) x1="120" x2="120" y1="17" y2="{{ $tick % 5 === 0 ? 37 : 31 }}"
                    transform="rotate({{ -90 + 9 * $tick }} 120 120)"/>
            @endforeach
        </svg>
        <div class="studio-rating-value">
            @if($count)<strong>{{ number_format($rating, 1) }}</strong><span>out of 5</span>
            @else<strong>—</strong><span>No ratings yet</span>@endif
        </div>
    </div>
    <div class="studio-rating-scale" aria-hidden="true"><span>0</span><span>5</span></div>
</section>
