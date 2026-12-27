    <header class="panel desk-header">
    <div class="desk-top"><div>
    <div class="actions">@include('marketplace.partials.project-status')<span>{{ $invoice?->number ?? 'Invoice unavailable' }}</span>@if($project->canReview() && $project->client_completed_at)
        <span class="pill">Marked complete by client</span>
    @endif</div>
    <h1>{{ $proposal->displayTitle() }}</h1></div>
    <div class="desk-stats">
        <div>Project status<strong>{{ \App\Models\Project::STATUS_LABELS[$project->status] ?? Str::headline($project->status) }}</strong></div>
        <div>Delivery versions<strong>{{ $versionCount ?? $files->count() }}</strong></div>
        <div>Payment records<strong>{{ $payments->total() }}</strong></div>
    </div></div>
    @include('marketplace.partials.project-stages')
    <p @class(["project-next", "payout-hold" => $project->status === "disputed"])>{{ match($project->status) {
        'awaiting_deposit' => 'Next: the client pays the deposit to start the project.',
        'in_progress' => 'Next: the freelancer submits the deliverables.',
        'delivered', 'awaiting_final_payment' => 'Next: the client settles the remaining balance.',
        'released' => !$project->canDispute() ? 'Review window closed. Final settlement is pending.' : 'The original files have been released and the review window is open.',
        'disputed' => 'The payout is on hold while support reviews the dispute.',
        'completed' => 'The project has reached its final settlement.',
        'cancelled' => 'This project was cancelled.',
        default => 'Check the project files and invoice for updates.',
    } }}</p>
</header>