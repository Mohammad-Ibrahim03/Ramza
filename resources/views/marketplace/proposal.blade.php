@extends('layouts.app')

@section('title', 'Proposal and invoice')

@section('content')
<header class="panel workspace-banner">
    @if($proposal->parent_proposal_id)
        <a class="text-link" href="{{ route('proposals.show', $proposal->parent_proposal_id) }}">Additional work · View original proposal</a>
    @endif
    <p class="eyebrow">RAMZA · Project proposal</p><h1>{{ $proposal->displayTitle() }}</h1>
    <div class="actions">
        <span class="pill">{{ ucfirst($proposal->status) }}</span>
        <a class="btn btn-outline-primary" href="{{ route('proposals.pdf', $proposal) }}">Download proposal PDF</a>
        @if($invoice)<a class="btn btn-primary" href="{{ route('invoices.pdf', $proposal) }}">Download invoice PDF</a>@endif
    </div>
</header>
@include('marketplace.partials.freelancer-page-stats')
<section class="panel section">
    <h2>Parties</h2>
    <dl class="contract-details"><div><dt>Client</dt><dd><a class="text-link" href="{{ route('account.member',$conversation->client_id) }}">{{ $client }}@if($company) · {{ $company }}@endif</a></dd></div>
        <div><dt>Freelancer</dt><dd>{{ $freelancer }}</dd></div></dl>
    <h2>Scope of work</h2>
    @foreach($proposal->requirements as $requirement)<p class="message">{{ $requirement['task'] }}</p>@endforeach
    @php($total = $invoice?->client_total_cents ?? ($proposal->price_cents + round($proposal->price_cents * $feeBps / 10000)))
    <dl class="detail-list"><dt>Deadline</dt><dd>@include('layouts.partials.local-time', ['value' => $proposal->deadline_at])</dd>
        <dt>Scope minimum</dt><dd>${{ number_format($proposal->ai_min_price_cents / 100, 2) }}</dd>
        <dt>Project price</dt><dd>${{ number_format($proposal->price_cents / 100, 2) }}</dd>
        <dt>Client total including commission</dt><dd>${{ number_format($total / 100, 2) }} USD</dd>
        <dt>50% deposit</dt><dd>${{ number_format(ceil($total / 2) / 100, 2) }} USD</dd></dl>
    @if($invoice)<p>Invoice {{ $invoice->number }}</p>@endif
    @if($project)<a class="btn btn-primary" href="{{ route('projects.show', $project) }}">Open workspace</a>
    @elseif(auth()->id() === $conversation->client_id && $proposal->status === 'sent')
        <form class="form-grid" method="POST" action="{{ route('proposals.approve', $proposal) }}">@csrf
            <label class="choice"><input type="checkbox" name="agreement" value="1" required> {{ $agreement }}</label>
            <label>Type “I agree”<input class="form-control" name="agreement_text" required></label>
            <button class="btn btn-primary">Approve proposal</button>
        </form>
    @endif
</section>
@endsection
