@php
    $primary = [
        'Gross payment volume (USD)' => ['Payment volume', 'billing', '$'],
        'Commission (USD)' => ['Settled commission', 'billing', '$'],
        'Active users' => ['Active users', 'profile', ''],
        'Projects in escrow' => ['Projects in escrow', 'workspace', ''],
    ];
@endphp
<nav class="admin-period" aria-label="Reporting period">
    @foreach([7, 30, 60, 90] as $range)
        <a href="{{ route('admin.index', ['days' => $range]) }}" @if($days === $range) aria-current="page" @endif>{{ $range }} days</a>
    @endforeach
</nav>
<div class="admin-kpis">
    @foreach($primary as $name => [$label, $icon, $prefix])
        @php($previous = $comparison[$name] ?? null)
        <article class="admin-surface admin-kpi">
            <div><h2>{{ $label }}</h2><span class="admin-kpi-icon">@include('layouts.partials.icon', ['icon' => $icon])</span></div>
            <strong data-count-up="{{ $metrics[$name] }}" data-count-prefix="{{ $prefix }}" data-count-decimals="{{ $prefix ? 2 : 0 }}">{{ $prefix }}{{ number_format($metrics[$name], $prefix ? 2 : 0) }}</strong>
            <small>{{ $previous !== null ? 'Previous period '.$prefix.number_format($previous, $prefix ? 2 : 0) : 'Awaiting settlement' }}</small>
        </article>
    @endforeach
</div>

<div class="admin-insights">
    @include('marketplace.admin.commission-chart')
    <section class="admin-surface admin-attention" aria-labelledby="attention-heading">
        <h2 id="attention-heading">Needs attention</h2>
        @foreach([
            ['applications','profile','Pending applications',$pendingApplications],
            ['disputes','message','Open disputes',$openDisputes],
            ['reported-reviews','shield','Reported reviews',$reviewReportCount],
            ['moderation','shield','Data deletion requests',$deletionRequestCount],
        ] as [$destination,$icon,$label,$count])
            <a href="{{ route('admin.section', ['section' => $destination, 'days' => $days]) }}">
                <span class="admin-queue-icon">@include('layouts.partials.icon', ['icon' => $icon])</span>
                <span>{{ $label }}</span><strong>{{ $count }}</strong><span aria-hidden="true">&rsaquo;</span>
            </a>
        @endforeach
    </section>
</div>

<section class="admin-secondary" aria-labelledby="trends-heading">
    <h2 id="trends-heading">Marketplace trends</h2>
    <div class="tile-grid admin-trends">
        @include('marketplace.admin.service-donut')
        @include('marketplace.admin.trend-chart', ['label' => 'Activity by event', 'values' => $funnel->sortDesc(), 'unit' => 'events', 'accent' => 'violet'])
        @include('marketplace.admin.dwell-chart')
    </div>
</section>
<section class="admin-surface admin-detail-metrics" aria-labelledby="detail-metrics-heading">
    <h2 id="detail-metrics-heading">Operational metrics</h2>
    <dl>
        @foreach(collect($metrics)->except(array_keys($primary)) as $name => $value)
            <?php
                [$metricLabel, $unit] = match ($name) {
                    'Average dwell time (seconds)' => ['Average dwell time', 's'],
                    'Average dispute resolution (hours)' => ['Average dispute resolution', 'h'],
                    default => [$name, ''],
                };
                $precision = $unit === '' ? 0 : 1;
            ?>
            <div class="admin-operational-card">
                <dt>{{ $metricLabel }}</dt>
                <dd>{{ number_format($value, $precision) }} @if($unit)<span>{{ $unit }}</span>@endif
                    <small>{{ isset($comparison[$name]) ? 'Previous period · '.number_format($comparison[$name], $precision).($unit ? ' '.$unit : '') : 'Current count' }}</small>
                </dd>
            </div>
        @endforeach
    </dl>
</section>
