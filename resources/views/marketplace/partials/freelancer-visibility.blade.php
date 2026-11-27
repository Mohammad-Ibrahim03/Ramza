@php($visibility = $summary['visibility'])
<section class="panel studio-visibility" aria-labelledby="studio-visibility">
    <div class="section-head"><h3 id="studio-visibility">Profile visibility</h3><span class="pill">Last {{ $days }} days</span></div>
    <dl class="studio-visibility-grid">
        <div><dt>Profile views</dt><dd>{{ number_format($visibility['views']) }}</dd></div>
        @if($summary['hasVisibilityInsights'])
        <div><dt>Card impressions</dt><dd>{{ number_format($visibility['impressions']) }}</dd></div>
        <div><dt>Reach by session</dt><dd>{{ number_format($visibility['reach']) }}</dd></div>
        <div><dt>Share of impressions</dt><dd>{{ $visibility['share'] === null ? '—' : number_format($visibility['share'], 1).'%' }}</dd></div>
        @endif
    </dl>
    @if($summary['hasVisibilityInsights'] && $visibility['growth'] !== null)
        <p class="mb-2"><strong>{{ $visibility['growth'] > 0 ? '+' : '' }}{{ number_format($visibility['growth'], 1) }}%</strong> profile views vs. the previous {{ $days }} days</p>
    @endif
    @unless($summary['hasVisibilityInsights'])
        <p><a href="{{ route('subscriptions.index') }}">Explore plans for reach and visit trends</a></p>
    @endunless
    <p class="text-muted mb-0">Based on recorded visits with analytics enabled. Reach counts distinct browsing sessions.</p>
</section>
