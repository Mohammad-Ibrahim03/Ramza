@forelse($messages->reverse() as $message)
    @php($senderRole = match ($message->sender_id) {
        $project->client_id => 'Client',
        $project->freelancer_id => 'Freelancer',
        default => 'Support',
    })
    <article @class(['border-bottom mb-3', 'own-reply' => $message->sender_id === auth()->id()])><small>{{ $message->sender_id === auth()->id() ? 'You' : ($senderRole === 'Support' ? 'Support team' : $message->sender?->full_name ?? $senderRole) }}
        @if($senderRole !== 'Support') &middot; {{ $senderRole }} @endif &middot; @include('layouts.partials.local-time', ['value' => $message->created_at])</small>
    <p class="message">{{ $message->body }}</p></article>
@empty <p>No messages yet.</p> @endforelse
{{ $messages->links() }}
