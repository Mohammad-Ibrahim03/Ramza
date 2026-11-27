<div data-workspace-loading aria-busy="true">
    <p class="visually-hidden" role="status">Loading workspace data</p>
    <div class="workspace-skeleton-grid" aria-hidden="true">
        @for($i = 0; $i < 4; $i++)
            <div class="workspace-skeleton-card"><span></span><span></span></div>
        @endfor
    </div>
    <div class="workspace-skeleton-card workspace-skeleton-wide" aria-hidden="true"><span></span><span></span><span></span></div>
    <noscript><a href="{{ request()->fullUrlWithQuery(['full' => 1]) }}">Load workspace data</a></noscript>
</div>
