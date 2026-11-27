@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-marketplace-records.css') }}">
@endpush

<div class="marketplace-records-page">
    <div class="marketplace-records-counts">
        @foreach($marketplaceRecords['counts'] as $module => $total)
            <article class="admin-surface marketplace-records-count">
                <h2>{{ ucfirst($module) }}</h2>
                <strong data-count-up="{{ $total }}">{{ number_format($total) }}</strong>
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
</div>
