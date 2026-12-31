@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/admin-marketplace-records.css', '?v=compact2') }}">
    <script src="{{ \App\Support\PageAsset::url('js/admin-marketplace-records.js', '?v=record-layout') }}" defer></script>
@endpush

<div class="marketplace-records-page">
    <div class="marketplace-records-counts">
        @foreach($marketplaceRecords['counts'] as $module => $total)
            <article class="admin-surface marketplace-records-count">
                <h2>{{ ucfirst($module) }}</h2>
                <strong data-count-up="{{ $total }}" data-marketplace-count="{{ $module }}">{{ number_format($total) }}</strong>
            </article>
        @endforeach
    </div>

    <section class="admin-surface marketplace-records-commission" aria-labelledby="settled-commission">
        <h2 id="settled-commission">Settled commission</h2>
        @forelse($marketplaceRecords['settled_commission_cents_by_currency'] as $currency => $amount)
            <p><span>{{ $currency }}</span> <strong>{{ number_format($amount / 100, 2) }}</strong></p>
        @empty
            <p>No settled commission yet.</p>
        @endforelse
    </section>

    <section class="admin-surface marketplace-records-projects" aria-labelledby="recent-marketplace-projects">
        <div class="section-head"><h2 id="recent-marketplace-projects">Recent projects</h2>
            <a class="btn btn-outline-primary" href="{{ route('admin.section', 'projects') }}">All projects</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th scope="col">Project</th><th scope="col">Client</th><th scope="col">Freelancer</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @forelse($recentProjects as $record)
                        <tr><td><a href="{{ route('admin.projects.show', $record) }}">{{ $record->proposal->displayTitle() }}</a></td>
                            <td>{{ $record->client?->full_name }}</td><td>{{ $record->freelancer?->full_name }}</td>
                            <td>@include('marketplace.partials.project-status', ['project' => $record])</td></tr>
                    @empty
                        <tr><td colspan="4">No projects yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-surface" data-record-layout="marketplace-records" data-rest-records data-api="{{ route('api.admin.dashboard', absolute: false) }}" aria-labelledby="rest-records-title">
        <div class="section-head">
            <h2 id="rest-records-title">REST API tables</h2>
            <button type="button" class="btn btn-primary" data-rest-create hidden></button>
        </div>
        <nav class="actions mb-3" aria-label="Record tables">
            @foreach(['users', 'freelancers', 'services', 'projects', 'invoices', 'deliverables'] as $table)
                <button type="button" class="btn btn-outline-primary" data-rest-table="{{ $table }}" aria-pressed="{{ $table === 'users' ? 'true' : 'false' }}">{{ ucfirst($table) }}</button>
            @endforeach
        </nav>
        <p data-rest-status role="status" class="text-muted">Loading records…</p>
        @include('marketplace.partials.record-layout')
        <div class="workspace-skeleton-card workspace-skeleton-wide" data-rest-skeleton aria-hidden="true"><span></span><span></span><span></span></div>
        <div class="table-responsive" data-record-view="table">
            <table class="table align-middle" data-rest-results hidden>
                <thead></thead><tbody></tbody>
            </table>
        </div>
        <div data-record-view="cards" hidden><div class="workspace-projects" data-rest-cards></div></div>
        <nav class="actions justify-content-center" aria-label="Table pages" data-rest-pagination hidden>
            <button type="button" class="btn btn-outline-primary" data-rest-prev>Previous</button>
            <span data-rest-page></span>
            <button type="button" class="btn btn-outline-primary" data-rest-next>Next</button>
        </nav>
        <dialog class="operation-dialog" data-rest-dialog aria-labelledby="rest-dialog-title">
            <form method="dialog" class="dialog-close"><button type="submit" class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
            <h2 id="rest-dialog-title" data-rest-dialog-title></h2>
            <p data-rest-dialog-status role="status"></p>
            <pre data-rest-json hidden></pre>
            <form class="form-grid" data-rest-form hidden>
                <div class="form-grid" data-rest-fields></div>
                <button type="submit" class="btn btn-primary" data-rest-submit></button>
            </form>
        </dialog>
    </section>
</div>
