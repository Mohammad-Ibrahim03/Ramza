<dialog id="chat-brief" class="operation-dialog chat-brief" aria-labelledby="chat-brief-title" @if($canUseBriefAssistant) data-brief-url="{{ route('conversations.brief', $conversation) }}" @endif>
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h2 id="chat-brief-title">Brief assistant</h2>
    <p>Organize the client's latest messages and find details worth confirming.</p>
    @if($canUseBriefAssistant)
        <p>Generating a brief may send recent project messages to Google Gemini after masking contact details and links. Review the summary against the original messages.</p>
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
