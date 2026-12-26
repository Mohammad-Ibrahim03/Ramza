<section class="section">
    <div class="section-head"><h2>Sponsored courses and workshops</h2><button class="btn btn-primary" type="button" data-editor-toggle="new-ad" aria-controls="new-ad" aria-expanded="false">Add ad</button></div>
    <p class="admin-description">Tracking totals. A view counts when at least half of the ad is visible with analytics enabled, once per browser session per ad in 24 hours. Clicks include repeat visits to the ad link.</p>
    <form class="record-filters" method="GET" action="{{ route('admin.ads.index') }}">
        <label class="record-filter-search">Search ads<input class="form-control" type="search" name="ad_search" value="{{ request('ad_search') }}" placeholder="Title or sponsor" maxlength="140"></label>
        @include('marketplace.partials.filter-select', ['label' => 'Status', 'field' => 'ad_status', 'options' => ['' => 'All statuses', 'live' => 'Live', 'scheduled' => 'Scheduled', 'ended' => 'Ended']])
        <noscript><button class="btn btn-primary">Apply filters</button></noscript>
    </form>
    @include('marketplace.admin.ad-editor', ['ad' => null, 'dialogId' => 'new-ad'])
    @include('marketplace.partials.ads-results')
</section>
