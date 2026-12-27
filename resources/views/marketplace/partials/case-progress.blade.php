@php($resolved = $ticket->status === 'resolved')
<ol class="case-progress">
    <li class="done">Dispute opened<small>Support received the request</small></li>
    <li class="{{ $resolved ? 'done' : ($ticket->status === 'in_review' ? 'active' : '') }}">Support review
        <small>{{ $resolved ? 'Finished' : ($ticket->status === 'in_review' ? 'In progress' : 'Awaiting review') }}</small>
    </li>
    <li class="{{ $resolved ? 'done' : '' }}">Resolution<small>{{ $resolved ? 'Resolved' : 'Pending' }}</small></li>
</ol>
