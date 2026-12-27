@forelse($messages->reverse() as $message)
    @php($senderRole = match ($message->sender_id) {
        $project->client_id => 'Client',
        $project->freelancer_id => 'Freelancer',
        default => 'Support',
    })
    <div @class(['case-reply', 'mine' => $message->sender_id === auth()->id()])>
    @if($senderRole === 'Support')
        <span class="case-avatar">RZ</span>
    @else
        @include('marketplace.partials.user-avatar', ['person' => $participants[$message->sender_id]])
    @endif
    <article @class([ 'own-reply' => $message->sender_id === auth()->id()])><small>{{ $message->sender_id === auth()->id() ? 'You' : ($senderRole === 'Support' ? 'Support team' : $message->sender?->full_name ?? $senderRole) }}
        @if($senderRole !== 'Support') &middot; {{ $senderRole }} @endif &middot; @include('layouts.partials.local-time', ['value' => $message->created_at])</small>
    <p class="message">{{ $message->body }}</p></article></div>
@empty <p>No messages yet.</p> @endforelse
{{ $messages->links() }}
