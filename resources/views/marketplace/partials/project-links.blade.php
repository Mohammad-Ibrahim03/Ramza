        <div class="actions"><a class="text-link" href="{{ route('proposals.show', $proposal) }}">Review agreed scope and terms</a>
        <a class="text-link" href="{{ route('invoices.pdf', $proposal) }}">Download invoice PDF</a>
        <a class="text-link" href="{{ route('conversations.show', $proposal->conversation_id) }}">Open messages</a>
        <a class="text-link" href="{{ route('support.index', ['project' => $project->id]) }}">Support</a></div>
