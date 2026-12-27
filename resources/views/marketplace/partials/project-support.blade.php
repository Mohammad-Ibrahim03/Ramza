@if($ticket)
    <section class="panel section"><h2>Dispute</h2><span class="pill">{{ Str::headline($ticket->status) }}</span> <a class="text-link" href="{{ route('tickets.show', $ticket) }}">Open support ticket &nearr;</a></section>
@endif
@if($project->canDispute())
    <section class="panel section dispute-card">
        @if($project->status === 'released')
            <h2>Review window</h2>
            <strong class="time-left" data-remaining="{{ max(0, $project->objection_ends_at->getTimestamp() - time()) }}">{{ $project->objection_ends_at->diffForHumans(null, true) }} left</strong>
            <p>Ends @include('layouts.partials.local-time', ['value' => $project->objection_ends_at])</p>
        @else
            <h2>Project support</h2>
        @endif
        <button type="button" class="btn btn-outline-danger" data-open-dialog="report-project-issue">{{ $ticket ? 'Reopen dispute' : 'Open dispute' }}</button>
        <dialog class="operation-dialog" id="report-project-issue" aria-labelledby="dispute-heading" @if($errors->has('reason')) data-auto-dialog @endif>
            <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
            <h2 id="dispute-heading">Project dispute</h2>
            @include('marketplace.partials.dispute-form')
        </dialog>
    </section>
@endif
