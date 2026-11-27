<figure class="panel admin-trend admin-dwell">
    <figcaption><h3>Daily dwell time</h3><p>Average seconds per day · Last 30 days</p></figcaption>
    @php
        $ceiling = max(4, ceil($dwell->max() / 4) * 4);
        $points = $dwell->values()->map(fn ($value, $index) => $value === null ? null : [
            'x' => 46 + $index * 360 / 29, 'y' => 145 - $value / $ceiling * 115,
        ]);
        $path = $points->map(fn ($point, $index) => $point === null ? '' :
            ($index > 0 && $points[$index - 1] !== null ? 'L' : 'M').$point['x'].' '.$point['y'])->join(' ');
    @endphp
    @if($points->filter()->isNotEmpty())
        <svg class="admin-chart-line dwell-line" viewBox="0 0 430 185" aria-hidden="true">
            @foreach(range(0, 4) as $step)
                @php($y = 145 - $step * 28.75)
                <line x1="46" x2="406" y1="{{ $y }}" y2="{{ $y }}" class="chart-grid"/>
                <text x="39" y="{{ $y + 4 }}" text-anchor="end">{{ number_format($ceiling * $step / 4) }}</text>
            @endforeach
            <path d="{{ $path }}" fill="none" stroke="#f1abc9" stroke-width="2.6" stroke-linejoin="round" />
            @foreach($points as $index => $point)
                @php($date = $dwell->keys()[$index])
                @if($point)<circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3" fill="#f1abc9"><title>{{ $date }} · {{ $dwell[$date] }} s</title></circle>@endif
                @if(in_array($index, [0, 7, 14, 21, 29], true))
                    <text x="{{ 46 + $index * 360 / 29 }}" y="170" text-anchor="middle">{{ $date }}</text>
                @endif
            @endforeach
        </svg>
        <details class="chart-values"><summary>View daily values</summary>
            <ul>@foreach($dwell as $date => $value)<li><span>{{ $date }}</span><strong>{{ $value === null ? 'No data' : number_format($value, 1).' s' }}</strong></li>@endforeach</ul>
        </details>
    @else <p>No dwell time recorded in the last 30 days.</p> @endif
</figure>
