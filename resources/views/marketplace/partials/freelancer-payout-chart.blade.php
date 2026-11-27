@php($points = $summary['payoutPoints'])
<figure class="studio-money-chart">
    <figcaption>{{ $days === 30 ? 'Weekly payouts' : 'Daily payouts' }} · USD</figcaption>
    <div class="studio-line-layout">
        <div class="studio-line-scale" aria-hidden="true">
            @foreach($summary['payoutTicks'] as $tick)<span>${{ number_format($tick / 100) }}</span>@endforeach
        </div>
        <div>
            <svg class="studio-money-line" viewBox="0 0 600 160" preserveAspectRatio="none" aria-hidden="true">
                @foreach([12, 46, 80, 114, 148] as $y)
                    <line x1="0" x2="600" y1="{{ $y }}" y2="{{ $y }}" />
                @endforeach
                <polyline points="{{ $points->map(fn ($point) => $point['x'].','.$point['y'])->implode(' ') }}" />
                @foreach($points as $point)
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4">
                        <title>{{ $point['date'] }}: ${{ number_format($point['payout'] / 100, 2) }}</title>
                    </circle>
                @endforeach
            </svg>
            <div class="studio-line-axis" aria-hidden="true">
                @foreach($points as $point)<span>{{ $point['date'] }}</span>@endforeach
            </div>
        </div>
    </div>
    <details class="studio-chart-data">
        <summary>View exact amounts</summary>
        <dl>@foreach($points as $point)<div><dt>{{ $point['date'] }}</dt><dd>${{ number_format($point['payout'] / 100, 2) }}</dd></div>@endforeach</dl>
    </details>
</figure>
