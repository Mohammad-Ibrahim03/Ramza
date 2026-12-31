<script src="{{ \App\Support\PageAsset::url('js/project-final.js') }}" defer></script>
@php
    $settled = $project->status === 'completed';
    $deposit = intdiv($invoice->client_total_cents + 1, 2);
    $paidInFull = $payments->total() === $payments->count()
        && !$payments->contains('kind', 'refund')
        && $payments->where('status', 'settled')->whereIn('kind', ['deposit', 'final'])->sum('amount_cents') === $invoice->client_total_cents;
@endphp
<div @class(['final-layout', 'is-settled' => $settled])>
    @include('marketplace.partials.project-delivered')
    @if(!$settled)
        <div class="final-side">
        @include('marketplace.partials.project-support')
        <section class="panel final-invoice" id="project-invoice">
            <h2>Invoice</h2>
            <div class="desk-stats">
                <div>Deposit<strong>${{ number_format($deposit / 100, 2) }}</strong></div>
                <div>Balance<strong>${{ number_format(($invoice->client_total_cents - $deposit) / 100, 2) }}</strong></div>
            </div>
            @include('marketplace.partials.project-links')
        </section>
    @endif
    <section class="panel final-ledger" @if($settled) id="project-invoice" @endif>
        @if($settled)
            <div class="section-head">
                <h2>Final settlement</h2>
                @if($paidInFull)<span class="pill final-paid">Paid in full</span>@endif
            </div>
            <strong class="final-sum">${{ number_format($invoice->client_total_cents / 100, 2) }} <small>{{ $invoice->currency }}</small></strong>
            <p>Total incl. client fee · subtotal ${{ number_format($invoice->subtotal_cents / 100, 2) }} {{ $invoice->currency }}</p>
        @endif
        <h2 @class(['visually-hidden' => $settled])>Payment activity</h2>
        @foreach($payments as $payment)
            <div class="final-payment">
                <strong>{{ Str::headline($payment->kind) }}</strong>
                <strong>{{ $payment->currency }} {{ number_format($payment->amount_cents / 100, 2) }}</strong>
                <small>{{ Str::headline($payment->status) }} · @include('layouts.partials.local-time', ['value' => $payment->created_at])</small>
            </div>
        @endforeach
        {{ $payments->links() }}
        @if($settled)
            @include('marketplace.partials.project-links')
        @endif
    </section>
    @unless($settled)
        </div>
    @endunless
    @include('marketplace.partials.project-contract', ['agreementOnly' => true])
    @if($settled)
        @include('marketplace.partials.review-editor')
        @include('marketplace.partials.project-support')
    @endif
    @include('marketplace.partials.project-extras')
</div>
<div class="final-reviews">
    @include('marketplace.partials.project-received')
    @unless($settled)
        @include('marketplace.partials.review-editor')
    @endunless
</div>
