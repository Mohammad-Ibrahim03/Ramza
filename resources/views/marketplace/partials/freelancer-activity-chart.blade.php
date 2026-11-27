<section class="panel studio-platform-activity" aria-labelledby="studio-time">
    <div class="section-head"><h3 id="studio-time">Recorded platform time</h3><span class="pill">Last 7 days</span></div>
    @if($summary['hasActivity'])
        @php
            $maximum = max(1, $summary['activity']->max('minutes'));
            $average = $summary['activity']->avg('minutes');
        @endphp
        <div class="studio-time-summary">
            <div><strong>{{ number_format($average, 1) }} min</strong><small>Daily average</small></div>
            <div><strong>{{ number_format($summary['activity']->sum('minutes'), 1) }} min</strong><small>Week total</small></div>
        </div>
        <ol class="studio-time-bars" aria-label="Recorded page time per day" style="--time-average: {{ $average / $maximum * 100 }}%">
            @foreach($summary['activity'] as $point)
                <li>
                    <span>{{ $point['date'] }}</span>
                    <span class="studio-time-track" aria-hidden="true">
                        <span style="--time-width: {{ $point['minutes'] / $maximum * 100 }}%"></span>
                    </span>
                    <strong>{{ number_format($point['minutes'], 1) }} min</strong>
                </li>
            @endforeach
        </ol>
        <p class="studio-time-note mb-0"><span aria-hidden="true"></span> Daily average marker · Recorded page time</p>
    @else
        <p class="text-muted mb-0 mt-2">No activity time was recorded for this week.</p>
    @endif
</section>
