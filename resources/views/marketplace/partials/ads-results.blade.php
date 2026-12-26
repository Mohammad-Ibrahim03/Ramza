    <div data-filter-output style="display:contents" data-result-count="{{ $ads->total() }}">
    <div class="tile-grid admin-catalog-grid">
        @forelse($ads as $ad)
            <article class="panel admin-catalog-card" data-local-search="{{ $ad->title }} {{ $ad->sponsor_name }}">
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
                    <button class="btn btn-outline-primary" type="button" data-editor-toggle="edit-ad-{{ $ad->id }}" aria-controls="edit-ad-{{ $ad->id }}" aria-expanded="false">Edit ad</button>
                    @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-ad-'.$ad->id, 'deleteUrl' => route('admin.ads.destroy', $ad), 'entryLabel' => 'ad'])
                </div>
                @include('marketplace.admin.ad-editor', ['dialogId' => 'edit-ad-'.$ad->id])
            </article>
        @empty
            <p>No matching ads.</p>
        @endforelse
    </div>
    {{ $ads->links() }}
    </div>
