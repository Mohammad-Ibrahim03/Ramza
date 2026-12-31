@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-case.css') }}">
@endpush
<script src="{{ \App\Support\PageAsset::url('js/project-final.js') }}" defer></script>
<div class="final-layout record-layout">
    @include('marketplace.partials.project-delivered', ['settled' => false])
    @if($ticket)
        <section class="panel case-state">
            <div class="section-head"><h2>Dispute</h2><span class="pill">{{ Str::headline($ticket->status) }}</span></div>
            @if($project->status === 'disputed')<p>The payout is on hold until support resolves this dispute.</p>@endif
            @include('marketplace.partials.case-progress')
            <a class="btn btn-primary" href="{{ route($staffView ? 'admin.support.show' : 'tickets.show', $ticket) }}">Open support ticket ↗</a>
        </section>
    @endif
    @include('marketplace.partials.project-contract', ['agreementOnly'=>true])
    <div class="final-side">
        <section class="panel final-invoice" id="project-invoice">
            <h2>{{ $project->status === 'completed' ? 'Final settlement' : 'Invoice' }}</h2>
            @if($invoice)
                @php($deposit = intdiv($invoice->client_total_cents + 1, 2))
                <div class="desk-stats">
                    <div>Deposit<strong>${{ number_format($deposit / 100, 2) }}</strong></div>
                    <div>Balance<strong>${{ number_format(($invoice->client_total_cents - $deposit) / 100, 2) }}</strong></div>
                </div>
                @unless($staffView)
                    @include('marketplace.partials.project-links')
                @endunless
            @else
                <p>No invoice is available for this project.</p>
            @endif
            @if($staffView)<small>Project reference · {{ $project->id }}</small>@endif
        </section>
        <section class="panel final-ledger">
            <h2>{{ $staffView ? 'Payment history' : 'Payment activity' }}</h2>
            @forelse($payments as $payment)
                <div class="final-payment">
                    <strong>{{ Str::headline($payment->kind) }}</strong>
                    <strong>{{ $payment->currency }} {{ number_format($payment->amount_cents / 100, 2) }}</strong>
                    <small>{{ Str::headline($payment->status) }} · @include('layouts.partials.local-time', ['value' => $payment->created_at])</small>
                </div>
            @empty
                <p>No payments recorded.</p>
            @endforelse
            {{ $payments->links() }}
        </section>
    </div>
</div>
