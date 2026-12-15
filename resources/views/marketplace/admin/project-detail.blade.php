<a class="text-link page-back" href="{{ auth()->user()->role === 'support' ? route('admin.support.index') : route('admin.section', 'projects') }}">&larr; Back</a>
<section class="panel section">
    <div class="section-head"><h2>Project details</h2>@include('marketplace.partials.project-status')</div>
    <dl class="contract-details">
        <div><dt>Project reference</dt><dd>{{ $project->id }}</dd></div>
        <div><dt>Client</dt><dd>{{ $project->client?->full_name }}</dd></div>
        <div><dt>Freelancer</dt><dd>{{ $project->freelancer?->full_name }}</dd></div>
        <div><dt>Deadline</dt><dd>@include('layouts.partials.local-time', ['value' => $project->deadline_at])</dd></div>
        <div><dt>Invoice</dt><dd>{{ $project->proposal?->invoice?->number ?? 'Pending' }}</dd></div>
    </dl>
    @if($ticket)<a class="text-link page-back" href="{{ route('admin.support.show', $ticket) }}">Open support ticket &nearr;</a>@endif
</section>
<section class="panel section">
    <h2>Deliverables</h2>
    @forelse($deliverables as $deliverable)
        <article class="mb-3">
            <h3>Version {{ $deliverable->version }}</h3>
            @if($deliverable->preview_url)
                <img class="file-preview" loading="lazy" src="{{ route('admin.projects.preview', [$project, $deliverable]) }}" alt="Delivery preview">
            @endif
        </article>
    @empty
        <p>No deliverables recorded.</p>
    @endforelse
    {{ $deliverables->links() }}
</section>
<section class="panel section"><h2>Scope and agreement</h2>
    @php($terms = $project->proposal?->invoice?->terms_snapshot ?? [])
    @forelse($terms['requirements'] ?? $project->proposal?->requirements ?? [] as $requirement)
        <p class="message">{{ $requirement['task'] ?? '' }}</p>
    @empty <p>No scope recorded.</p> @endforelse
    @if($terms['agreement'] ?? null)<p class="message">{{ $terms['agreement'] }}</p>@endif
</section>
<section class="panel section"><h2>Payment history</h2>
    <div class="table-responsive"><table class="table">
        <thead><tr><th scope="col">Payment</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
        <tbody>@forelse($payments as $payment)
            <tr><td>{{ Str::headline($payment->kind) }}</td><td>${{ number_format($payment->amount_cents / 100, 2) }}</td>
                <td>{{ Str::headline($payment->status) }}</td><td>@include('layouts.partials.local-time', ['value' => $payment->created_at])</td></tr>
        @empty <tr><td colspan="4">No payments recorded.</td></tr> @endforelse</tbody>
    </table></div>{{ $payments->links() }}
</section>
