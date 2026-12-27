    <div id="case-details">
<section class="panel"><h2>Case details</h2>@include('marketplace.partials.support-references', ['project' => $project, 'ticket' => $ticket])
    <p>Proposal ID {{ $project->proposal_id }}</p>
    @if($ticket->resolve_by)<p>Resolve by @include('layouts.partials.local-time', ['value' => $ticket->resolve_by])</p>@endif
    <p><a class="text-link" href="{{ route(($adminTicket ?? false) ? 'admin.projects.show' : 'projects.show', $project) }}">Open full project &nearr;</a></p>
    <p>Frozen invoice {{ $invoice->number }}@unless($adminTicket ?? false) &middot; <a class="text-link" href="{{ route('proposals.show', $proposal) }}">View approved proposal &nearr;</a>@endunless</p>
    @if($opening && ($staff || auth()->id() === $ticket->opened_by))
        <p>Issue · {{ $opening->details['category'] === 'nonpayment' ? 'Unpaid final balance' : 'Scope or delivery' }}</p>
    @endif
    @if($resumed)
        <h3>Project resumed</h3><p>This decision did not distribute any funds or change points.</p>
        @if(!($adminTicket ?? false) && $project->canDispute())
            <a class="text-link" href="{{ route('support.index', ['project' => $project->id]) }}">Reopen dispute</a>
        @endif
    @elseif($ticket->status === 'resolved')
        <h3>Resolution</h3>
        @if($settlement)
            <p>Responsibility · {{ $settlement->details['responsibility'] === 'none' ? 'No fault' : ucfirst($settlement->details['responsibility']) }}
                · Freelancer points adjustment {{ $settlement->details['points'] }}</p>
        @endif
        @include('marketplace.partials.chart', ['label' => 'Split (USD)', 'displayUsd' => true, 'values' => collect(['Freelancer' => $ticket->freelancer_share_cents, 'Client refund' => $ticket->client_refund_cents, 'Platform' => $ticket->platform_cut_cents])])
    @endif
</section>
    </div>
