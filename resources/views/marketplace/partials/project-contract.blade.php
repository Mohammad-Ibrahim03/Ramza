@unless($paymentsOnly ?? false)
<section class="panel section project-contract" id="project-contract">
    <div class="section-head"><h2>{{ ($staffView ?? false) ? 'Scope and agreement' : 'Project agreement' }}</h2><span class="pill">{{ $invoice?->number ?? 'Invoice unavailable' }}</span></div>
    <div class="project-parties">
        @foreach(['Client' => $project->client_id, 'Freelancer' => $project->freelancer_id] as $role => $id)
        <div>@include('marketplace.partials.user-avatar', ['person' => $participants[$id]])<div><small>{{ $role }}</small><strong>@if($role==='Client' && request()->routeIs('projects.show'))<a class="text-link" href="{{ route('account.member',$id) }}">{{ $participants[$id]->full_name }}</a>@else{{ $participants[$id]->full_name }}@endif</strong></div></div>
        @endforeach
    </div>
    <div class="agreement-copy">
    <h3>Agreed scope</h3>
    <ul>@foreach(\Illuminate\Support\Arr::wrap(data_get($invoice?->terms_snapshot, 'requirements', $proposal->requirements)) as $requirement)
        <li class="message">{{ is_string($requirement) ? $requirement : ($requirement['task'] ?? '') }}</li>
    @endforeach</ul>
    @if(data_get($invoice?->terms_snapshot, 'agreement'))
    <h3>Accepted terms</h3>
    <p class="message">{{ data_get($invoice?->terms_snapshot, 'agreement') }}</p>
    @endif
    </div>
    <dl class="contract-details">
        <div><dt>Accepted by client</dt><dd>@include('layouts.partials.local-time', ['value' => $proposal->no_use_agreement_at, 'fallback' => 'Recorded on invoice'])</dd></div>
        <div><dt>Delivery deadline</dt><dd>@include('layouts.partials.local-time', ['value' => $project->deadline_at])</dd></div>
        @if($invoice)
        <div><dt>Subtotal</dt><dd>${{ number_format($invoice->subtotal_cents / 100, 2) }} USD</dd></div>
        <div><dt>Total incl. client fee</dt><dd>${{ number_format($invoice->client_total_cents / 100, 2) }} USD</dd></div>
        @endif
    </dl>
</section>
@endunless
@unless($agreementOnly ?? false)
<section class="panel section">
    <h2>Payment activity</h2>
    <div class="table-responsive"><table class="table"><thead><tr><th>Payment</th><th>Amount</th><th>State</th><th>Date</th></tr></thead><tbody>
        @forelse($payments as $payment)
            <tr><td>{{ Str::headline($payment->kind) }}</td><td>{{ $payment->currency }} {{ number_format($payment->amount_cents / 100, 2) }}</td><td>{{ Str::headline($payment->status) }}</td><td>@include('layouts.partials.local-time', ['value' => $payment->created_at])</td></tr>
        @empty <tr><td colspan="4">No payments recorded yet.</td></tr>@endforelse
    </tbody></table></div>
    {{ $payments->links() }}
</section>

@endunless
