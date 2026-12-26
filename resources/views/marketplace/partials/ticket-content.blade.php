<header class="panel workspace-banner"><a class="text-link page-back" href="{{ route(($adminTicket ?? false) ? 'admin.support.index' : 'support.index') }}">&larr; Project support</a><p class="eyebrow">Project resolution</p>
    @if($adminTicket ?? false)<h2>{{ $project->proposal?->displayTitle() ?? 'Dispute ticket' }}</h2>
    @else<h1>{{ $project->proposal?->displayTitle() ?? 'Dispute ticket' }}</h1>@endif
    <div class="actions"><span class="pill">Ticket {{ str($ticket->status)->headline() }}</span>
        <span class="pill">Project {{ \App\Models\Project::STATUS_LABELS[$project->status] ?? Str::headline($project->status) }}</span></div>
    @if($service)<p>{{ $service }}</p>@endif
    @include('marketplace.partials.support-references', ['project' => $project, 'ticket' => $ticket])
    @include('marketplace.partials.project-stages')
</header>
@if($adminTicket ?? false)
    @include('marketplace.admin.dispute-history')
@endif
@include('marketplace.partials.freelancer-page-stats')
<div class="workspace-grid">
<section class="panel"><h2>Case details</h2><p class="message">{{ $ticket->reason }}</p>
    @if($adminTicket ?? false)
        <section class="section">
            <h3>Support brief</h3>
            <ul class="workspace-list">
                <li><strong>Agreed</strong>
                    @foreach(array_slice($invoice->terms_snapshot['requirements'] ?? $proposal->requirements, 0, 3) as $item)
                        <small>{{ Str::limit($item['task'] ?? '', 180) }}</small>
                    @endforeach
                    <small>Full scope on invoice {{ $invoice->number }}.</small>
                </li>
                <li><strong>Delivered</strong><small>{{ $deliveryRecords }} recorded {{ Str::plural('version', $deliveryRecords) }} @if($project->delivered_at) · @include('layouts.partials.local-time', ['value' => $project->delivered_at]) @endif</small></li>
                <li><strong>Disputed</strong><small>{{ Str::limit($ticket->reason, 300) }}</small></li>
            </ul>
            @if($caseHighlights->isNotEmpty())
                <h4>Latest replies</h4>
                @foreach($caseHighlights as $reply)<p><strong>{{ $reply->sender?->full_name ?? 'Participant' }}</strong> · {{ Str::limit($reply->body, 220) }}</p>@endforeach
            @endif
        </section>
    @endif
    @if($ticket->resolve_by)<p>Resolve by @include('layouts.partials.local-time', ['value' => $ticket->resolve_by])</p>@endif
    <p><a class="text-link" href="{{ route(($adminTicket ?? false) ? 'admin.projects.show' : 'projects.show', $project) }}">Open full project &nearr;</a></p>
    <p>Frozen invoice {{ $invoice->number }}@unless($adminTicket ?? false) &middot; <a class="text-link" href="{{ route('proposals.show', $proposal) }}">View approved proposal &nearr;</a>@endunless</p>
    @if($opening)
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
    @elseif(auth()->user()->role === 'support')
        <h3>Resolve dispute</h3>
        <p>Held balance <strong>${{ number_format($held / 100, 2) }} USD</strong>. Enter the split in dollars. The three amounts must add up to the held balance.</p>
        <form method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}" data-confirm-action="Resume this project without distributing funds?">@csrf
            <input type="hidden" name="revision" value="{{ $opening?->id ?? 0 }}">
            <input type="hidden" name="decision" value="resume">
            <button class="btn btn-outline-primary">Resume project</button>
        </form>
        <p class="mt-2">Resume the previous stage without moving funds or adjusting points.</p>
        <form class="form-grid" method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}" data-confirm-action="Close the project and record this final settlement?">@csrf
            <input type="hidden" name="revision" value="{{ $opening?->id ?? 0 }}">
            <input type="hidden" name="decision" value="close">
            <label>Responsibility<select name="responsibility" required class="form-select">
                <option value="">Choose responsibility</option>
                @foreach(\App\Services\ProjectWorkflow::RESPONSIBILITY as $key => $points)
                    <option value="{{ $key }}">{{ $key === 'none' ? 'No fault' : ucfirst($key) }} · {{ $points }} freelancer points</option>
                @endforeach
            </select></label>
            @if($stripePaid)<p>Stripe refunds require separate support processing. Payouts here are ledger entries.</p>@endif
            @foreach(['payout' => 'Freelancer share', 'refund' => 'Client refund', 'commission' => 'Platform cut'] as $key => $label)
                <label>{{ $label }} (USD)<input class="form-control" type="number" name="{{ $key }}_usd" @if($stripePaid && $key === 'refund') readonly value="0" @endif min="0" max="{{ number_format(min($held, 200000000) / 100, 2, '.', '') }}" step="0.01" inputmode="decimal" value="{{ old($key.'_usd') }}" required></label>
            @endforeach
            <button class="btn btn-primary">Resolve and close</button>
        </form>
    @endif
</section>
<section class="panel" id="support-conversation"><h2>Support conversation</h2><p class="text-break"><strong>{{ $project->proposal?->displayTitle() }}</strong> · Proposal ID {{ $project->proposal_id }}</p><p class="text-muted">The client, freelancer and support team can read replies in this ticket.</p>
    @include('marketplace.partials.messages')
    @if($ticket->status !== 'resolved' && auth()->user()->role !== 'admin')
    <form class="form-grid" method="POST" action="{{ route(($adminTicket ?? false) ? 'admin.support.message' : 'tickets.message', $ticket) }}">@csrf
        <label>Message<textarea class="form-control" name="body" required maxlength="5000">{{ old('body') }}</textarea></label><button class="btn btn-primary">Send message</button>
    </form>
    @elseif($ticket->status === 'resolved')
        <p class="text-muted">This ticket is resolved. The conversation is available to read.</p>
    @endif
</section>
</div>
@include('marketplace.partials.project-contract')
