<section class="panel my-3" aria-labelledby="participant-history">
    <h3 id="participant-history">Lifetime dispute history</h3>
    <p class="text-muted">All projects, including this ticket and resolved cases.</p>
    <div class="row g-3">
        @foreach($history as $role => $stats)
            @php($person = $role === 'Client' ? $project->client : $project->freelancer)
            <div class="col-12 col-xl-6">
                <article class="admin-surface p-3 h-100">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <span class="eyebrow">{{ $role }}</span>
                        @if($ticket->opened_by === $person->id)<span class="pill">Opened this ticket</span>@endif
                    </div>
                    <h4 class="text-break">{{ $person->full_name }}</h4>
                    <dl class="row g-2 mt-2 mb-0">
                        @foreach(['projects_count' => 'Projects', 'filed' => 'Disputes filed', 'received' => 'Filed against them', 'reported' => 'Comments they reported', 'flagged' => 'Their comments reported by others'] as $key => $label)
                            <div class="col-6">
                                <dt class="small text-muted fw-normal">{{ $label }}</dt>
                                <dd class="fs-4 fw-bold mb-0">{{ number_format($stats->{$key}) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @include('marketplace.admin.participant-reports')
                </article>
            </div>
        @endforeach
    </div>
</section>
