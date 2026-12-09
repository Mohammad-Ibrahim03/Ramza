<section class="section">
    <div class="section-head"><h2>Sponsored courses and workshops</h2><button class="btn btn-primary" type="button" data-open-dialog="new-ad">Add ad</button></div>
    <p class="admin-description">Tracking totals. A view counts when at least half of the ad is visible with analytics enabled, once per browser session per ad in 24 hours. Clicks include repeat visits to the ad link.</p>
    <form class="record-filters" method="GET" action="{{ route('admin.ads.index') }}">
        <label class="record-filter-search">Search ads<input class="form-control" type="search" name="ad_search" value="{{ request('ad_search') }}" placeholder="Title or sponsor" maxlength="140"></label>
        @include('marketplace.partials.filter-select', ['label' => 'Status', 'field' => 'ad_status', 'options' => ['' => 'All statuses', 'live' => 'Live', 'scheduled' => 'Scheduled', 'ended' => 'Ended']])
        <noscript><button class="btn btn-primary">Apply filters</button></noscript>
    </form>
    @include('marketplace.admin.ad-editor', ['ad' => null, 'dialogId' => 'new-ad'])
    <div class="tile-grid admin-catalog-grid">
        @forelse($ads as $ad)
            <article class="panel admin-catalog-card">
                @if($ad->image_path)<img class="sponsored-image" src="{{ route('ads.image', $ad) }}" alt="" loading="lazy">@endif
                <div class="section-head">
                    <span class="pill">{{ $ad->category }}</span>
                    <span class="pill">{{ $ad->ends_at?->isPast() ? 'Ended' : ($ad->starts_at?->isFuture() ? 'Scheduled' : 'Live') }}</span>
                </div>
                <h3>{{ $ad->title }}</h3><p>{{ $ad->sponsor_name }} · Position {{ $ad->sort_order }}</p>
                <dl class="ad-metrics">
                    @foreach([
                        ['Counted views', 'eye', number_format($ad->impression_count)],
                        ['Clicks', 'pointer', number_format($ad->click_count)],
                        ['Click-through rate', 'trend', $ad->impression_count ? number_format($ad->click_count / $ad->impression_count * 100, 1).'%' : '—'],
                    ] as [$metricLabel, $metricIcon, $metricValue])
                        <div class="ad-metric" tabindex="0" data-metric-label="{{ $metricLabel }}">
                            <dt><span class="visually-hidden">{{ $metricLabel }}</span>@include('layouts.partials.icon', ['icon' => $metricIcon])</dt>
                            <dd>{{ $metricValue }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if($ad->starts_at)<p>Starts @include('layouts.partials.local-time', ['value' => $ad->starts_at])</p>@endif
                @if($ad->ends_at)<p>Ends @include('layouts.partials.local-time', ['value' => $ad->ends_at])</p>@endif
                <div class="actions">
                    <button class="btn btn-outline-primary" type="button" data-open-dialog="edit-ad-{{ $ad->id }}">Edit ad</button>
                    @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-ad-'.$ad->id, 'deleteUrl' => route('admin.ads.destroy', $ad), 'entryLabel' => 'ad'])
                </div>
                @include('marketplace.admin.ad-editor', ['dialogId' => 'edit-ad-'.$ad->id])
            </article>
        @empty
            <p>No matching ads.</p>
        @endforelse
    </div>
    {{ $ads->links() }}
</section>
