<dialog id="chat-brief" class="operation-dialog chat-brief" aria-labelledby="chat-brief-title" @if($canUseBriefAssistant && !$needsBoundary) data-brief-url="{{ route('conversations.brief', $conversation) }}" @endif>
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h2 id="chat-brief-title">Brief assistant</h2>
    @if($canUseBriefAssistant && $needsBoundary)
        @php($starts = $messages->getCollection()->filter(fn ($m) => $m->sender_id === $conversation->client_id && $m->id > $startAfter && in_array($m->brief_scope, ['new', 'general', null], true)))
        @if($starts->isEmpty())
            <p>No new client messages since the last proposal. The next brief can start when the client sends a new request.</p>
        @else
            <form method="post" class="form-grid" action="{{ route('conversations.start-request', $conversation) }}">
                @csrf
                <label>First message of the new request
                    <select class="form-select" name="message_id" required>
                        <option value="">Choose a client message</option>
                        @foreach($starts as $start)
                            <option value="{{ $start->id }}">{{ Str::limit($start->body ?: 'Image attachment', 80) }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn-primary">Start project from here</button>
            </form>
        @endif
    @elseif($canUseBriefAssistant)
        <p>Organize the client's latest messages and find details worth confirming.</p>

        <p>Only selected work keywords from recent messages are shared with Gemini. Review the summary against the original messages.</p>
        @if($followUps->isNotEmpty())
            <fieldset class="mb-3">
                <legend class="fs-6">Include related follow-ups</legend>
                <p>Your starting message is included. Select only replies about the new project.</p>
                @foreach($followUps as $reply)
                    <label class="d-flex gap-2 align-items-start mb-2">
                        <input type="checkbox" data-brief-include value="{{ $reply->id }}">
                        <span class="text-break">{{ $reply->body }}</span>
                    </label>
                @endforeach
            </fieldset>
        @endif
        <button type="button" class="btn btn-primary" data-brief-generate>Explain what the client needs</button>
        <p class="mt-3" role="status" data-brief-status></p>
        <div data-brief-result></div>
        @if(auth()->id() === $conversation->freelancer_id)
            <button type="button" class="btn btn-outline-primary mt-3" data-brief-draft hidden>Use requirements in proposal</button>
        @endif
    @else
        <p>Brief assistant is included with an active paid plan.</p>
        <a class="btn btn-primary" href="{{ route('subscriptions.index') }}">View membership plans</a>
    @endif
</dialog>
