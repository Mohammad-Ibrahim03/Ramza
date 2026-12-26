@extends('layouts.app')

@section('title', 'Project workspace')

@section('content')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/project-proof.css') }}?v=5">
@endpush
<div class="project-desk">

    <a class="text-link page-back" href="{{ route(auth()->user()->role === 'freelancer' ? 'workspace.projects' : 'home') }}">&larr; All projects</a>
    <header class="panel desk-header">
    <div class="desk-top"><div>
    <div class="actions">@include('marketplace.partials.project-status')<span>{{ $invoice->number }}</span></div>
    <h1>{{ $proposal->displayTitle() }}</h1></div>
    <div class="desk-stats">
        <div>Project status<strong>{{ \App\Models\Project::STATUS_LABELS[$project->status] ?? Str::headline($project->status) }}</strong></div>
        <div>Delivery versions<strong>{{ $files->count() }}</strong></div>
        <div>Payment records<strong>{{ $payments->total() }}</strong></div>
    </div></div>
    @include('marketplace.partials.project-stages')
    <p class="project-next">{{ match($project->status) {
        'awaiting_deposit' => 'Next: the client pays the deposit to start the project.',
        'in_progress' => 'Next: the freelancer submits the deliverables.',
        'delivered', 'awaiting_final_payment' => 'Next: the client settles the remaining balance.',
        'released' => 'The original files have been released and the review window is open.',
        'disputed' => 'The payout is on hold while support reviews the dispute.',
        'completed' => 'The project has reached its final settlement.',
        'cancelled' => 'This project was cancelled.',
        default => 'Check the project files and invoice for updates.',
    } }}</p>
</header>
@php
    $proofItems = in_array($project->status, \App\Services\ProjectProofs::VISIBLE, true) ? app(\App\Services\ProjectProofs::class)->all($project) : [];
    $editing = $project->status === 'in_progress' && !$project->delivered_at && auth()->id() === $project->freelancer_id;
@endphp
<div class="desk-layout">
<div class="desk-stack">
@include('marketplace.partials.project-proof')
@include('marketplace.partials.project-contract', ['agreementOnly'=>true])
</div>
<div class="desk-stack desk-side">
    <section class="panel"><div class="section-head"><h2>Delivery</h2>@if($files->isEmpty())<small class="pill">Waiting for delivery</small>@endif</div><p class="desk-deadline">Deadline @include('layouts.partials.local-time', ['value' => $project->deadline_at])</p>
        @forelse($files as $file)
            <p><strong>Version {{ $file->version }}</strong>
            @if($canDownload)<a class="btn btn-primary" href="{{ URL::temporarySignedRoute('projects.download', now()->addMinutes(10), [$project, $file]) }}">Download original (ZIP)</a>
            @else<span class="pill">Original unavailable</span>@endif</p>
            @if($file->preview_url)
                <img class="file-preview" loading="lazy" src="{{ URL::temporarySignedRoute('projects.preview', now()->addMinutes(10), [$project, $file]) }}" alt="Low-resolution delivery preview">
            @endif
        @empty @endforelse
        @if(auth()->id() === $project->client_id && $files->isNotEmpty())
            <a class="btn btn-outline-primary mt-3" href="{{ route('projects.delivery-review', $project) }}">Review latest delivery</a>
        @endif
        @if($project->status === 'in_progress' && auth()->id() === $project->freelancer_id)
            <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('projects.deliver', $project) }}">@csrf
                <p>Upload the requested originals in a ZIP (up to 20 MB). A single PDF, JPG or PNG will be packaged automatically. For other formats, include the source files inside your ZIP.</p>
                <label>Final file<input class="w-100 mw-100" type="file" name="deliverable" accept=".pdf,.jpeg,.jpg,.png,.zip" required></label>
                <label>Low-resolution preview (optional, up to 640 × 480)<input class="w-100 mw-100" type="file" name="preview" accept=".jpg,.jpeg,.png"></label>
                <button class="btn btn-primary">Submit delivery</button>
            </form>
        @endif
    </section>
    @if($project->status === 'in_progress' && auth()->id() === $project->freelancer_id)
        <section class="panel" data-delivery-checklist="{{ json_encode(array_values(array_filter(array_column($invoice->terms_snapshot['requirements'] ?? $proposal->requirements, 'task'))), JSON_INVALID_UTF8_SUBSTITUTE) }}">
                    <h3>Agreed deliverables</h3>
                    <p class="text-muted" data-delivery-note>Select a file to check its format against the agreed scope.</p>
                    <ul class="workspace-list" data-delivery-results></ul>
                </section>
    @endif
    <section class="panel" id="project-invoice"><h2>Invoice</h2>
        @php($deposit = intdiv($invoice->client_total_cents + 1, 2))
        <div class="desk-stats"><div>Deposit<strong>${{ number_format($deposit / 100, 2) }}</strong></div><div>Balance<strong>${{ number_format(($invoice->client_total_cents - $deposit) / 100, 2) }}</strong></div></div>
        <div class="actions"><a class="text-link" href="{{ route('proposals.show', $proposal) }}">Review agreed scope and terms</a>
        <a class="text-link" href="{{ route('invoices.pdf', $proposal) }}">Download invoice PDF</a>
        <a class="text-link" href="{{ route('conversations.show', $proposal->conversation_id) }}">Open messages</a>
        <a class="text-link" href="{{ route('support.index', ['project' => $project->id]) }}">Support</a></div>
        @if(auth()->id() === $project->client_id && in_array($project->status, ['awaiting_deposit', 'awaiting_final_payment']))
            <form class="form-grid" method="POST" action="{{ route('projects.pay', $project) }}" data-analytics="payment_started">@csrf
                <input type="hidden" name="kind" value="{{ $project->status === 'awaiting_deposit' ? 'deposit' : 'final' }}">
                <button class="btn btn-primary">{{ $project->status === 'awaiting_deposit' ? 'Pay deposit' : 'Pay remaining balance' }} with Stripe</button>
                <small>Stripe Sandbox · Use a test card.</small>
            </form>
        @endif
        @if(in_array($project->status, ['awaiting_deposit', 'in_progress']) && !$payments->contains('provider', 'stripe'))
            <form class="mt-3" method="POST" action="{{ route('projects.cancel', $project) }}" data-confirm-action="Cancel this project?">@csrf
                <button class="btn btn-outline-danger">Cancel project{{ $project->deposit_paid_at ? ' and refund deposit' : '' }}</button>
            </form>
        @elseif($project->status === 'in_progress')
            <p class="text-muted">Contact support to cancel a project paid through Stripe.</p>
        @endif
    </section>
</div>
@if($project->status === 'in_progress' && auth()->id() === $project->freelancer_id)
    <script src="{{ asset('js/delivery-checklist.js') }}?v=2" defer></script>
@endif
@include('marketplace.partials.project-contract',['paymentsOnly'=>true])
@if(auth()->id() === $project->client_id && $project->canReceiveTip() && !$tip)
    <section class="panel section" aria-label="Project tip">
        <button type="button" class="btn btn-outline-primary" data-open-dialog="project-tip">Send a tip</button>
    </section>
    <dialog class="operation-dialog" id="project-tip" aria-labelledby="project-tip-heading"
        @if(session('offer_project_tip') === $project->id || $errors->has('tip_amount')) data-auto-dialog @endif>
        <form class="dialog-close" method="dialog"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
        <h2 id="project-tip-heading">Send a tip?</h2>
        <p>Thank your freelancer with an optional tip. Ramza takes no commission on tips.</p>
        @include('marketplace.partials.tip-form', ['tipProject' => $project, 'tipTitle' => $proposal->displayTitle(), 'tipCurrency' => $invoice->currency])
        <form method="dialog"><button class="btn btn-outline-primary">Not now</button></form>
    </dialog>
@endif
@if($ticket)
    <section class="panel section"><h2>Dispute</h2><span class="pill">{{ Str::headline($ticket->status) }}</span> <a class="text-link" href="{{ route('tickets.show', $ticket) }}">Open support ticket &nearr;</a></section>
@endif
@if($project->canDispute())
    <section class="panel section">
        @if($project->status === 'released')
            <h2>Review window</h2>
            <p>Ends @include('layouts.partials.local-time', ['value' => $project->objection_ends_at]) · {{ $project->objection_ends_at->diffForHumans() }}</p>
        @else
            <h2>Project support</h2>
        @endif
        <button type="button" class="btn btn-outline-danger" data-open-dialog="report-project-issue">{{ $ticket ? 'Reopen dispute' : 'Open dispute' }}</button>
        <dialog class="operation-dialog" id="report-project-issue" aria-labelledby="dispute-heading" @if($errors->has('reason')) data-auto-dialog @endif>
            <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
            <h2 id="dispute-heading">Project dispute</h2>
            @include('marketplace.partials.dispute-form')
        </dialog>
    </section>
@endif
</div></div>
@if($project->canReview())
    @if($project->client_completed_at)
        <p class="pill">Marked complete by client</p>
    @elseif(auth()->id() === $project->client_id && $project->status === 'released')
        <section class="panel section">
            <h2>Finish your project</h2>
            <p>Mark your work complete. You can still open a support case before the original deadline.</p>
            <form method="POST" action="{{ route('projects.complete', $project) }}">@csrf
                <button class="btn btn-primary">Mark project complete</button>
            </form>
        </section>
    @endif
    @if(auth()->id() === $project->freelancer_id && (!$ticket || $ticket->wasResumed()) && $files->contains(fn ($file) => $file->preview_url))
        <form class="section" method="POST" action="{{ route('portfolio.completed', $project) }}">@csrf
            <button class="btn btn-outline-primary">Add preview to My Work</button>
        </form>
    @endif
    @include('marketplace.partials.review-editor')
    @if($receivedReview)
        <section class="panel section"><h2>Review from {{ $participants[$revieweeId]->full_name }}</h2>
            <span class="review-rating" aria-label="{{ $receivedReview->rating }} out of 5 stars">{{ str_repeat('★', $receivedReview->rating) }}</span>
            @if($receivedReview->comment_hidden_at)<p>Comment hidden.</p>
            @elseif($receivedReview->comment)<p class="message">{{ $receivedReview->comment }}</p>@include('marketplace.partials.report-review', ['review' => $receivedReview])@endif
        </section>
    @endif
@endif
</div>
@endsection
