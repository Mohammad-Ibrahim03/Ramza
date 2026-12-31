@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-case.css', '?v=private4') }}">
@endpush
@php
    $staff = $adminTicket ?? false;
    $peer = $side === 'client' ? $project->client : $project->freelancer;
    $ticketRoute = $staff ? 'admin.support.show' : 'tickets.show';
    $projectUrl = route($staff ? 'admin.projects.show' : 'projects.show', $project);
@endphp
<div class="case-page {{ $staff ? 'staff-case' : '' }}">
    <a class="text-link" href="{{ $projectUrl }}">&larr; Back to project</a>
    <header class="case-heading">
        <div>
            <span class="pill">{{ Str::headline($ticket->status) }}</span> · Dispute · {{ $invoice->number }}
            <h1>Support ticket</h1>
            <strong>{{ $proposal->displayTitle() }}</strong>
            @if($service)<small> · {{ $service }}</small>@endif
        </div>
        <div class="case-people">
            @if($staff && $ticket->resolve_by && $ticket->status !== 'resolved')
                <div class="case-due">Resolve by<br>@include('layouts.partials.local-time', ['value' => $ticket->resolve_by])</div>
            @endif
            @foreach($participants as $person)
                @include('marketplace.partials.user-avatar')
            @endforeach
            <span class="case-avatar">RZ</span>
            <small>Project participants</small>
        </div>
    </header>
    <div class="case-columns">
        <div class="case-main">
        <section class="panel" id="support-conversation">
            <nav class="case-tabs" aria-label="Ticket conversations">
                @if($staff)
                    @foreach(['client', 'freelancer'] as $channel)
                        <a class="btn {{ !$archiveMode && $side === $channel ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route($ticketRoute, [$ticket, 'side' => $channel]) }}#support-conversation">
                            {{ ucfirst($channel) }}
                            @if($unread[$channel] ?? 0)<span class="badge rounded-pill text-bg-danger">{{ $unread[$channel] }} unread</span>@endif
                        </a>
                    @endforeach
                @elseif($archiveMode)
                    <a class="text-link" href="{{ route($ticketRoute, $ticket) }}#support-conversation">Back to private chat</a>
                @endif
                @if($hasHistory && !$archiveMode)
                    <a class="text-link" href="{{ route($ticketRoute, [$ticket, 'history' => 1, 'side' => $side]) }}#support-conversation">Shared history</a>
                @endif
                <strong>{{ $archiveMode ? 'Previously shared messages (read only)' : ($staff ? 'Private chat with '.$peer->full_name : 'Private chat with support') }}</strong>
            </nav>
            <h2 class="visually-hidden">Support conversation</h2>
            <div class="case-log" tabindex="0" aria-label="Ticket messages">
                <p class="case-event">{{ $ticket->status === 'resolved' ? 'Dispute resolved' : 'Dispute opened · Payout on hold' }}</p>
                @if(!$archiveMode && $peer->id === $ticket->opened_by)
                <article class="case-reason"><strong>Reason for dispute</strong><p class="message">{{ $ticket->reason }}</p></article>
                @endif
    @include('marketplace.partials.messages')
    </div>
    @if(!$archiveMode && $ticket->status !== 'resolved' && auth()->user()->role !== 'admin')
    <form data-draft-channel="private-{{ $side }}" class="form-grid" method="POST" action="{{ route(($adminTicket ?? false) ? 'admin.support.message' : 'tickets.message', $ticket) }}">@csrf
        <input type="hidden" name="draft_ticket" value="{{ $ticket->id }}">
        @if($staff)<input type="hidden" name="side" value="{{ $side }}">@endif
        <label><span class="visually-hidden">Message</span><textarea placeholder="Write a message…" class="form-control" name="body" required maxlength="5000">{{ old('draft_ticket') === $ticket->id && old('side') === ($staff ? $side : null) ? old('body') : '' }}</textarea></label><button class="btn btn-primary">Send to {{ $staff ? $side : 'support' }}</button>
    </form>
    @elseif($ticket->status === 'resolved')
        <p class="text-muted">This ticket is resolved. The conversation is available to read.</p>
    @endif
</section>

        @if($staff)
        <section class="panel case-brief">
            <h3>Support brief</h3>
            <ul class="brief-grid">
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
            @include('marketplace.partials.case-details')
            @include('marketplace.partials.project-contract')
        @endif
        </div>
        <aside>
            <section class="panel">
                <h2>Status</h2>
                @include('marketplace.partials.case-progress')
            </section>
            @if($ticket->status !== 'resolved' && auth()->user()->role === 'support')
            <section class="panel settlement">
                <span class="pill">Frozen invoice</span>
                <h3>Resolve dispute</h3>
                <div class="held-total">Held balance<strong>${{ number_format($held / 100, 2) }} USD</strong>
                    <progress max="{{ max(1, $held) }}" value="0"></progress>
                    <output aria-live="polite"></output>
                </div>
                <p>Enter the split in dollars. The three amounts must add up to the held balance.</p>
        <form data-held="{{ $held }}" class="form-grid" method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}" data-confirm-action="Close the project and record this final settlement?">@csrf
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
        <form method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}" data-confirm-action="Resume this project without distributing funds?">@csrf
            <input type="hidden" name="revision" value="{{ $opening?->id ?? 0 }}">
            <input type="hidden" name="decision" value="resume">
            <button class="btn btn-outline-primary">Resume project</button>
        </form>
        <p class="mt-2">Resume the previous stage without moving funds or adjusting points.</p>
            </section>
                <script defer src="{{ \App\Support\PageAsset::url('js/case-split.js') }}"></script>
            @endif
        @if($staff)
            @include('marketplace.admin.dispute-history')
        @else
            <section class="panel case-summary">
                <h2>Project</h2>
                <dl>
                    @foreach($participants as $id => $person)
                        @if($id !== auth()->id())
                            <div><dt>{{ $id === $project->client_id ? 'Client' : 'Freelancer' }}</dt><dd>{{ $person->full_name }}</dd></div>
                        @endif
                    @endforeach
                    <div><dt>Delivery deadline</dt><dd>@include('layouts.partials.local-time', ['value' => $project->deadline_at])</dd></div>
                    <div><dt>Total incl. client fee</dt><dd>${{ number_format($invoice->client_total_cents / 100, 2) }} {{ $invoice->currency }}</dd></div>
                </dl>
                @if(auth()->id() === $project->client_id && $project->delivered_at)
                    <a class="text-link" href="{{ route('projects.delivery-review', $project) }}">Review latest delivery</a>
                @endif
                <a class="text-link" href="#project-contract">Agreed scope and terms</a>
            </section>
        @endif
        </aside>
    </div>
    @unless($staff)
        @include('marketplace.partials.case-details')
        @include('marketplace.partials.project-contract')
    @endunless
</div>
