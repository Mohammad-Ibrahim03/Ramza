@if($tipProjects->isNotEmpty())
    <dialog class="operation-dialog" id="chat-tips" aria-labelledby="chat-tips-title" @if($errors->has('tip_amount')) data-auto-dialog @endif>
        <form class="dialog-close" method="dialog"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
        <h2 id="chat-tips-title">Project tips</h2>
        @foreach($tipProjects as $tipProject)
            @if($tipPayment = $tipsByProject->get($tipProject->id))
                <p><a href="{{ route('projects.show', $tipProject) }}">{{ $tipProject->proposal->displayTitle() }}</a>
                    · Tip paid · {{ $tipPayment->currency }} {{ number_format($tipPayment->amount_cents / 100, 2) }}</p>
            @else
                @include('marketplace.partials.tip-form', ['tipTitle' => $tipProject->proposal->displayTitle(), 'tipCurrency' => $tipProject->proposal->invoice->currency])
            @endif
        @endforeach
    </dialog>
@endif
@if(auth()->id() === $conversation->freelancer_id)
<dialog class="terms-dialog glass-surface" id="chat-proposal" aria-labelledby="chat-proposal-heading">
    <div class="terms-dialog-header"><h2 id="chat-proposal-heading">Create proposal</h2><form method="dialog"><button class="round-arrow" aria-label="Close proposal">&times;</button></form></div>
    <div class="terms-dialog-body">
        <form class="form-grid" method="POST" action="{{ route('proposals.store', $conversation) }}" data-proposal-form data-analytics="proposal_sent">@csrf
            <label>Project title<input class="form-control" name="title" required maxlength="150" value="{{ old('title') }}"></label>
            <label>Service<select class="form-select" name="service_id" required>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }} &middot; base ${{ number_format($service->min_price_cents / 100, 2) }}</option>@endforeach</select></label>
            <label>Requirements<textarea class="form-control" name="requirements" required maxlength="10000" aria-describedby="proposal-scope-help">{{ old('requirements') }}</textarea></label>
            <small id="proposal-scope-help">Write the title and scope in English. Use one line per deliverable to create separate checklist items.</small>
            <label>Price (USD cents)<input class="form-control" type="number" name="price_cents" min="1" value="{{ old('price_cents') }}" required></label>
            <label>Deadline (local time)<input class="form-control" type="datetime-local" name="deadline_at" value="{{ old('deadline_at') }}" required></label>
            <button class="btn btn-primary">Send proposal</button>
        </form>
    </div>
</dialog>
@endif
<dialog class="terms-dialog glass-surface" id="chat-invoices" aria-labelledby="chat-invoices-heading" @if(request()->has('proposals')) data-auto-dialog @endif>
    <div class="terms-dialog-header"><h2 id="chat-invoices-heading">Proposals and invoices</h2><form method="dialog"><button class="round-arrow" aria-label="Close invoices">&times;</button></form></div>
    <div class="terms-dialog-body">
        <p>A project invoice is created when the client approves its proposal.</p>
        <ul class="workspace-list">
        @forelse($proposals as $proposal)
            <li><strong>{{ Str::limit(data_get($proposal->requirements, '0.task', 'Project proposal'), 90) }}</strong>
                <small>${{ number_format($proposal->price_cents/100,2) }} USD &middot; {{ ucfirst($proposal->status) }}</small>
                <div class="actions">
                    <a class="text-link" href="{{ route('proposals.show', $proposal) }}">{{ $proposal->invoice ? 'View invoice '.$proposal->invoice->number : (auth()->id() === $conversation->client_id && $proposal->status === 'sent' ? 'Review and approve to create invoice' : 'View proposal') }}</a>
                    @if($proposal->project)<a class="text-link" href="{{ route('projects.show', $proposal->project) }}">Project workspace</a>@endif
                </div>
            </li>
        @empty
            <li>No proposals in this conversation yet.</li>
        @endforelse
        </ul>
        {{ $proposals->links() }}
    </div>
</dialog>
