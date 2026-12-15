@php
    $isFreelancer = auth()->id() === $conversation->freelancer_id;
    $initialTool = $errors->has('tip_amount') ? 'chat-tips'
        : ($isFreelancer && $errors->hasAny(['scope','title','requirements','service_id','price_cents','deadline_at'])
            ? 'chat-proposal' : (request()->has('proposals') ? 'chat-invoices' : ''));
@endphp
<aside id="chat-tools" class="chat-tools" aria-label="Conversation actions" data-initial-tool="{{ $initialTool }}" hidden>
    <div class="chat-tools-bar">
        <button type="button" class="text-link" data-tools-back hidden>&larr; All actions</button>
        <strong data-tools-label>Conversation actions</strong>
        <button type="button" class="chat-tools-close" aria-label="Close conversation actions">&times;</button>
    </div>
    <div class="chat-tools-content">
        <nav aria-label="Project actions" data-tools-list>
            @if($isFreelancer)
                <button type="button" data-tool="chat-proposal">Create proposal</button>
            @endif
            <button type="button" data-tool="chat-invoices">Proposals and invoices</button>
            @if($tipProjects->isNotEmpty())
                <button type="button" data-tool="chat-tips">{{ $isFreelancer ? 'View tips' : 'Send or view a tip' }}</button>
            @endif
        </nav>
        @if($isFreelancer)
        <section id="chat-proposal" hidden>
            <h2 tabindex="-1">Create proposal</h2>
        <form class="form-grid" method="POST" action="{{ route('proposals.store', $conversation) }}" data-proposal-form data-analytics="proposal_sent">@csrf
            @include('marketplace.chat.topic', ['label'=>'Related to'])
            @if($topics->isNotEmpty())<small>Only quote new deliverables. Revisions already included belong in the original project.</small>@endif
            <label>Project title<input class="form-control" name="title" required maxlength="150" value="{{ old('title') }}"></label>
            <label>Service<select class="form-select" name="service_id" required>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }} &middot; base ${{ number_format($service->min_price_cents / 100, 2) }}</option>@endforeach</select></label>
            <label>Requirements<textarea class="form-control" name="requirements" required maxlength="10000" aria-describedby="proposal-scope-help">{{ old('requirements') }}</textarea></label>
            <small id="proposal-scope-help">Write the title and scope in English. Use one line per deliverable to create separate checklist items.</small>
            <label>Price (USD cents)<input class="form-control" type="number" name="price_cents" min="1" max="100000000" value="{{ old('price_cents') }}" required></label>
            <label>Deadline (local time)<input class="form-control" type="datetime-local" name="deadline_at" value="{{ old('deadline_at') }}" required></label>
            <button class="btn btn-primary">Send proposal</button>
        </form>
        </section>
        @endif
        <section id="chat-invoices" hidden>
            <h2 tabindex="-1">Proposals and invoices</h2>
        <p>A project invoice is created when the client approves its proposal.</p>
        <ul class="workspace-list">
        @forelse($proposals as $proposal)
            <li><strong>{{ Str::limit(data_get($proposal->requirements, '0.task', 'Project proposal'), 90) }}</strong>
                <small>${{ number_format($proposal->price_cents/100,2) }} USD &middot; {{ ucfirst($proposal->status) }}</small>
                <details>
                    <summary class="text-link">Details</summary>
                    <p>{{ $proposal->displayTitle() }}</p>
                    <ul>
                        @foreach($proposal->requirements as $requirement)
                            <li>{{ data_get($requirement, 'task') }}</li>
                        @endforeach
                    </ul>
                    @if($proposal->deadline_at)<p>Deadline · @include('layouts.partials.local-time', ['value' => $proposal->deadline_at])</p>@endif
                    @if($proposal->invoice)<p>Invoice {{ $proposal->invoice->number }} · {{ $proposal->invoice->currency }}</p>@endif
                </details>
                <div class="actions">
                    @if($proposal->parent_proposal_id)
                        <a class="text-link" href="{{ route('proposals.show', $proposal->parent_proposal_id) }}">Original proposal</a>
                    @endif
                    <a class="text-link" href="{{ route('proposals.show', $proposal) }}">{{ $proposal->invoice ? 'View invoice '.$proposal->invoice->number : (auth()->id() === $conversation->client_id && $proposal->status === 'sent' ? 'Review and approve to create invoice' : 'View proposal') }}</a>
                    @if($proposal->project)<a class="text-link" href="{{ route('projects.show', $proposal->project) }}">Project workspace</a>@endif
                </div>
            </li>
        @empty
            <li>No proposals in this conversation yet.</li>
        @endforelse
        </ul>
        {{ $proposals->links() }}
        </section>
        @if($tipProjects->isNotEmpty())
        <section id="chat-tips" hidden>
            <h2 tabindex="-1">Project tips</h2>
        @foreach($tipProjects as $tipProject)
            @if($tipPayment = $tipsByProject->get($tipProject->id))
                <p><a href="{{ route('projects.show', $tipProject) }}">{{ $tipProject->proposal->displayTitle() }}</a>
                    · Tip paid · {{ $tipPayment->currency }} {{ number_format($tipPayment->amount_cents / 100, 2) }}</p>
            @else
                @include('marketplace.partials.tip-form', ['tipTitle' => $tipProject->proposal->displayTitle(), 'tipCurrency' => $tipProject->proposal->invoice->currency])
            @endif
        @endforeach
        </section>
        @endif
    </div>
</aside>
