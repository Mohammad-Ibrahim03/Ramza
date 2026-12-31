@extends('layouts.app')

@section('title', 'Project workspace')

@section('content')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-proof.css', '?v=6') }}">
@if($project->canReview() || $project->status === 'disputed' || !$invoice)
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-final.css') }}">
@endif
@endpush
<div class="project-desk">

    <a class="text-link page-back" href="{{ route(auth()->user()->role === 'freelancer' ? 'workspace.projects' : 'home') }}">&larr; All projects</a>
    @include('marketplace.partials.project-heading')
@if($project->status === 'disputed' || !$invoice)
    @include('marketplace.partials.project-record', ['staffView' => false])
@elseif($project->canReview())
    @include('marketplace.partials.project-final')
@else
@php
    $deliveryStage = $project->status === 'in_progress' && auth()->id() === $project->freelancer_id
        ? (Cache::get('delivery:state:'.$project->id)['stage'] ?? 'idle') : 'idle';
    $pendingDelivery = in_array($deliveryStage, ['queued', 'checking', 'saving'], true);
    $proofItems = in_array($project->status, \App\Services\ProjectProofs::VISIBLE, true) ? app(\App\Services\ProjectProofs::class)->all($project) : [];
    $editing = $project->status === 'in_progress' && !$project->delivered_at && auth()->id() === $project->freelancer_id;
@endphp
<div class="desk-layout">
<div class="desk-stack">
@include('marketplace.partials.project-proof')
@include('marketplace.partials.project-contract', ['agreementOnly'=>true])
</div>
<div class="desk-stack desk-side">
    <section class="panel"><div class="section-head"><h2>Delivery</h2>@if($files->isEmpty())<small class="pill" data-delivery-badge>{{ $pendingDelivery ? 'Delivery in progress' : 'Waiting for delivery' }}</small>@endif</div><p class="desk-deadline">Deadline @include('layouts.partials.local-time', ['value' => $project->deadline_at])</p>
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
                <div data-pending-delivery @if(!$pendingDelivery) hidden @endif>
                    <strong data-inline-stage>{{ $deliveryStage === 'queued' ? 'Upload received · Waiting for a security check' : 'Checking your delivery' }}</strong>
                    <p class="mt-2">Your files are private. You can leave this page. We’ll notify you when the check finishes.</p>
                    <button class="btn btn-primary" type="button" data-view-delivery>View progress</button>
                </div>
                <fieldset data-delivery-fields class="form-grid p-0 m-0 border-0" @if($pendingDelivery) hidden disabled @endif>
                <p>Upload the requested originals in a ZIP (up to 20 MB). A single PDF, JPG or PNG will be packaged automatically. For other formats, include the source files inside your ZIP.</p>
                <label>Final file<input class="w-100 mw-100" type="file" name="deliverable" accept=".pdf,.jpeg,.jpg,.png,.zip" required></label>
                <label>Low-resolution preview (optional, up to 640 × 480)<input class="w-100 mw-100" type="file" name="preview" accept=".jpg,.jpeg,.png"></label>
                <button class="btn btn-primary" data-submit-delivery data-status-url="{{ route('projects.delivery-status', $project) }}" data-stage="{{ $deliveryStage }}">Submit delivery</button>
                </fieldset>
                <dialog class="delivery-progress" data-delivery-progress aria-labelledby="delivery-stage">
                    <small class="eyebrow">Project delivery</small>
                    <h2 class="h4 mt-2" id="delivery-stage" role="status">Uploading files</h2>
                    <progress max="100" value="0" aria-labelledby="delivery-stage"></progress>
                    <p class="mt-3 mb-0">Keep this page open until delivery is confirmed.</p>
                    <button type="button" class="btn btn-primary mt-3" hidden>Close</button>
                </dialog>
            </form>
        @endif
    </section>
    @if($project->status === 'in_progress' && auth()->id() === $project->freelancer_id)
        <section class="panel" @if($pendingDelivery) hidden @endif data-delivery-checklist="{{ json_encode(array_values(array_filter(array_column($invoice->terms_snapshot['requirements'] ?? $proposal->requirements, 'task'))), JSON_INVALID_UTF8_SUBSTITUTE) }}">
                    <h3>Agreed deliverables</h3>
                    <p class="text-muted" data-delivery-note>Select a file to check its format against the agreed scope.</p>
                    <ul class="workspace-list" data-delivery-results></ul>
                </section>
    @endif
    <section class="panel" id="project-invoice"><h2>Invoice</h2>
        @php($deposit = intdiv($invoice->client_total_cents + 1, 2))
        <div class="desk-stats"><div>Deposit<strong>${{ number_format($deposit / 100, 2) }}</strong></div><div>Balance<strong>${{ number_format(($invoice->client_total_cents - $deposit) / 100, 2) }}</strong></div></div>
        @include('marketplace.partials.project-links')
        @if(auth()->id() === $project->client_id && in_array($project->status, ['awaiting_deposit', 'awaiting_final_payment']))
            <form class="form-grid" method="POST" action="{{ route('projects.pay', $project) }}" data-analytics="payment_started">@csrf
                <input type="hidden" name="kind" value="{{ $project->status === 'awaiting_deposit' ? 'deposit' : 'final' }}">
                <button class="btn btn-primary">{{ $project->status === 'awaiting_deposit' ? 'Pay deposit' : 'Pay remaining balance' }}</button>
                <small>Test mode · Use a test card.</small>
            </form>
        @endif
        @if(in_array($project->status, ['awaiting_deposit', 'in_progress']) && !$payments->contains('provider', 'stripe'))
            <form class="mt-3" method="POST" action="{{ route('projects.cancel', $project) }}" data-confirm-action="Cancel this project?">@csrf
                <button class="btn btn-outline-danger">Cancel project{{ $project->deposit_paid_at ? ' and refund deposit' : '' }}</button>
            </form>
        @elseif($project->status === 'in_progress')
            <p class="text-muted">Contact support to cancel this paid project.</p>
        @endif
    </section>
</div>
@if($project->status === 'in_progress' && auth()->id() === $project->freelancer_id)
    <script src="{{ \App\Support\PageAsset::url('js/delivery-checklist.js', '?v=7') }}" defer></script>
@endif
@include('marketplace.partials.project-contract',['paymentsOnly'=>true])
@include('marketplace.partials.project-support')
</div></div>
@endif
</div>
@endsection
