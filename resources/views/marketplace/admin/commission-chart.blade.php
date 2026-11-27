<section class="panel admin-chart" aria-labelledby="commission-heading">
    <div class="section-head"><div><h2 id="commission-heading">Commission over time</h2><p>Settled commission by week · USD</p></div><strong>${{ number_format($weeklyTotals->sum(), 2) }}</strong></div>
    @php
        $ceiling = max(1, $weeklyTotals->max());
        $labels = $weeklyTotals->keys();
        $points = $weeklyTotals->values()->map(fn ($value, $index) => [
            'x' => 64 + ($weeklyTotals->count() === 1 ? 390 : $index * 780 / ($weeklyTotals->count() - 1)),
            'y' => 210 - ($value / $ceiling * 165),
        ]);
        $line = $points->map(fn ($point) => $point['x'].','.$point['y'])->join(' ');
    @endphp
    <svg viewBox="0 0 900 256" class="admin-chart-line" aria-hidden="true">
        <defs><linearGradient id="commission-fill" x2="0" y2="1" gradientUnits="objectBoundingBox"><stop stop-color="#bb80e5" stop-opacity=".4"/><stop offset="1" stop-color="#bb80e5" stop-opacity=".02"/></linearGradient></defs>
        @foreach(range(0, 4) as $step)
            @php($y = 210 - $step * 41.25)
            <line x1="64" x2="844" y1="{{ $y }}" y2="{{ $y }}" class="chart-grid"/>
            <text x="55" y="{{ $y + 4 }}" text-anchor="end">{{ number_format($ceiling * $step / 4, 0) }}</text>
        @endforeach
        <polygon points="{{ $points->first()['x'] }},210 {{ $line }} {{ $points->last()['x'] }},210" fill="url(#commission-fill)"/>
        <polyline points="{{ $line }}" fill="none" stroke="#e1a9fa" stroke-width="3" stroke-linejoin="round"/>
        @foreach($points as $index => $point)
            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" fill="#e1a9fa"><title>{{ $labels[$index] }} · ${{ number_format($weeklyTotals[$labels[$index]], 2) }}</title></circle>
            @if($points->count() <= 7 || $index % 2 === 0)
                <text x="{{ $point['x'] }}" y="236" text-anchor="middle">{{ $labels[$index] }}</text>
            @endif
        @endforeach
    </svg>
    <details class="chart-values"><summary>View weekly values</summary><dl>
        @foreach($weeklyTotals as $week => $amount)<div><dt>{{ $week }}</dt><dd>${{ number_format($amount, 2) }}</dd></div>@endforeach
    </dl></details>
</section>
