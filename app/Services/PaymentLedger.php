<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Project;
use App\Services\Payments\PaymentProvider;

class PaymentLedger
{
    public function __construct(private PaymentProvider $provider, private MarketplaceEvents $events) {}

    public function record(Project $project, string $kind, int $amount, ?string $actor = null, ?array $receipt = null): void
    {
        $reference = $receipt['reference'] ?? $project->id.':'.$kind;
        if (Payment::where('provider_ref', $reference)->exists()) {
            return;
        }

        $provider = match (true) {
            $receipt !== null => ['provider' => 'stripe', 'provider_ref' => $reference, 'fee_cents' => 0, 'currency' => strtoupper($receipt['currency'])],
            $this->hasStripePayment($project) => ['provider' => 'ledger', 'provider_ref' => $reference, 'fee_cents' => 0],
            default => $this->provider->settle($reference, $kind, $amount),
        };
        $payment = new Payment([
            'project_id' => $project->id, 'kind' => $kind, 'amount_cents' => $amount, 'settled_at' => now(),
            ...$provider,
        ]);
        $payment->status = 'settled';
        $payment->save();
        $this->events->record($actor, 'payment.'.$kind, 'project', $project->id, ['amount_cents' => $amount]);
    }

    public function hasStripePayment(Project $project): bool
    {
        return Payment::where('project_id', $project->id)->where('provider', 'stripe')->exists();
    }

    public function held(Project $project): int
    {
        $totals = Payment::where('project_id', $project->id)->where('status', 'settled')
            ->selectRaw('kind, SUM(amount_cents) AS total')->groupBy('kind')->pluck('total', 'kind');

        return ($totals['deposit'] ?? 0) + ($totals['final'] ?? 0) -
            ($totals['refund'] ?? 0) - ($totals['payout'] ?? 0) - ($totals['commission'] ?? 0);
    }
}
