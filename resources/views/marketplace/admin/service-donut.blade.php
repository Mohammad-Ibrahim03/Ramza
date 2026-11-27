<figure class="panel admin-trend">
    <figcaption><h3>Projects by service</h3><p>Selected period · {{ $days }} days</p></figcaption>
    @php
        $services = $serviceShare->sortDesc();
        $total = $services->sum();
        $colors = ['#e9a9df', '#b99cf4', '#8e7fea', '#78b8e2', '#ecb69c', '#a3d0bc'];
        $segments = [];
        $cumulative = 0;
        foreach ($services->values() as $index => $count) {
            $previous = $cumulative;
            $cumulative += 100 * $count / $total;
            $segments[] = $colors[$index % count($colors)]." {$previous}% {$cumulative}%";
        }
    @endphp
    @if($total)
        <div class="trend-donut" style="--donut-segments: {{ implode(', ', $segments) }}" aria-hidden="true">
            <div><strong>{{ number_format($total) }}</strong><span>Projects</span></div>
        </div>
        <ul class="trend-donut-legend" @if($services->count() > 6) tabindex="0" aria-label="Projects by service values" @endif>
            @foreach($services as $name => $count)
                <li><span><i aria-hidden="true" style="--service-color: {{ $colors[$loop->index % count($colors)] }}"></i>{{ $name }}</span>
                    <strong>{{ number_format($count) }} <small>{{ number_format(100 * $count / $total, 1) }}%</small></strong></li>
            @endforeach
        </ul>
    @else <p>No projects for this period.</p> @endif
</figure>
