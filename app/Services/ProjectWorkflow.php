<?php

namespace App\Services;

use App\Models\User;
use App\Models\Deliverable;
use App\Models\Invoice;
use App\Models\PointsEntry;
use App\Models\Project;
use App\Models\StripeCheckout;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectWorkflow
{
    private const TRANSITIONS = [
        'awaiting_deposit' => ['in_progress', 'cancelled'],
        'in_progress' => ['delivered', 'cancelled', 'disputed'],
        'delivered' => ['awaiting_final_payment'],
        'awaiting_final_payment' => ['released', 'disputed'],
        'released' => ['disputed', 'completed'],
        'disputed' => ['completed', 'in_progress', 'awaiting_final_payment', 'released'],
    ];

    public function __construct(private PaymentLedger $ledger, private MarketplaceEvents $events) {}

    public function pay(string $id, string $actor, string $kind, ?array $receipt = null): void
    {
        DB::transaction(function () use ($id, $actor, $kind, $receipt) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless($project->client_id === $actor, 403);
            $invoice = Invoice::where('proposal_id', $project->proposal_id)->firstOrFail();
            $deposit = intdiv($invoice->client_total_cents + 1, 2);
            if ($receipt) {
                $amount = $kind === 'deposit' ? $deposit : $invoice->client_total_cents - $deposit;
                $this->requireState($amount === $receipt['amount'] && strtolower($invoice->currency) === $receipt['currency'],
                    'Stripe payment does not match the invoice.');
            }

            if ($kind === 'deposit') {
                if ($project->deposit_paid_at) {
                    return;
                }
                $this->requireState($project->status === 'awaiting_deposit', 'Deposit is unavailable at this stage.');
                $this->move($project, 'in_progress', $actor, ['deposit_paid_at' => now()]);
                $this->ledger->record($project, 'deposit', $deposit, $actor, $receipt);

                return;
            }

            if ($project->final_paid_at) {
                return;
            }
            $this->requireState($project->status === 'awaiting_final_payment', 'Final payment is unavailable at this stage.');
            $this->requireDeposit($project, $invoice);
            $this->move($project, 'released', $actor, [
                'final_paid_at' => now(), 'released_at' => now(), 'objection_ends_at' => now()->addHours(24),
            ]);
            $this->ledger->record($project, 'final', $invoice->client_total_cents - $deposit, $actor, $receipt);
            Deliverable::where('project_id', $id)->update(['released_at' => now()]);
        });
    }

    public function deliver(string $id, string $actor, array $file): void
    {
        DB::transaction(function () use ($id, $actor, $file) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless($project->freelancer_id === $actor, 403);
            $this->move($project, 'delivered', $actor, ['delivered_at' => now()]);
            Deliverable::create(['project_id' => $id, ...$file]);
            $this->move($project, 'awaiting_final_payment', $actor);
        });
    }

    public function acknowledgeCompletion(string $id, string $actor): bool
    {
        return DB::transaction(function () use ($id, $actor) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless($project->client_id === $actor, 403);
            $this->requireState($project->canReview(), 'Complete payment and resolve any open dispute first.');
            if (!$project->client_completed_at) {
                $project->forceFill(['client_completed_at' => now()])->save();
                $this->events->record($actor, 'project.client_completed', 'project', $id);
                return true;
            }
            return false;
        });
    }

    public function dispute(string $id, string $actor, string $reason, string $category = 'scope'): void
    {
        DB::transaction(function () use ($id, $actor, $reason, $category) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless(in_array($actor, [$project->client_id, $project->freelancer_id], true), 403);
            $this->requireState($project->canDispute(), 'Disputes are closed for this project.');
            if ($category === 'nonpayment') {
                $this->requireState($actor === $project->freelancer_id && $project->canDisputeNonpayment(),
                    'Unpaid balances can be disputed by the freelancer 72 hours after delivery.');
            }
            $this->requireState(!StripeCheckout::where('project_id', $id)->whereNotNull('active_scope')
                ->where('kind', 'final')->exists(), 'Finish or expire the open payment session before disputing.');
            $ticket = Ticket::where('project_id', $id)->lockForUpdate()->first() ?? new Ticket();
            if ($ticket->exists) {
                $this->requireState($ticket->status === 'resolved', 'Use the open support conversation.');
                $this->events->record($ticket->opened_by, 'ticket.archived', 'ticket', $ticket->id, [
                    'reason' => $ticket->reason, 'opened_at' => $ticket->opened_at, 'resolved_at' => $ticket->resolved_at,
                    'against' => $ticket->opened_by === $project->client_id ? $project->freelancer_id : $project->client_id,
                ]);
            }
            $stage = $project->status;
            $this->move($project, 'disputed', $actor);
            $ticket->forceFill([
                'project_id' => $id, 'opened_by' => $actor, 'reason' => $reason, 'status' => 'open',
                'opened_at' => now(), 'resolve_by' => now()->addHours(48), 'resolved_at' => null,
                'resolved_by' => null, 'freelancer_share_cents' => null, 'client_refund_cents' => null,
                'platform_cut_cents' => null,
            ])->save();
            $this->events->record($actor, 'ticket.opened', 'ticket', $ticket->id, compact('category', 'stage'));
            foreach (User::where('role', 'support')->where('is_active', true)->pluck('id') as $admin) {
                $this->events->notify($admin, 'ticket.opened', ['ticket_id' => $ticket->id, 'title' => $project->proposal->displayTitle()]);
            }
        });
    }

    public const RESPONSIBILITY = [
        'freelancer' => -100,
        'shared' => -60,
        'client' => 0,
        'none' => 0,
    ];

    public function resolve(string $id, string $actor, string $decision, string $responsibility,
        int $revision, int $payout, int $refund, int $commission): void
    {
        DB::transaction(function () use ($id, $actor, $decision, $responsibility, $revision, $payout, $refund, $commission) {
            $project = Project::lockForUpdate()->findOrFail($id);
            $ticket = Ticket::where('project_id', $id)->lockForUpdate()->firstOrFail();
            abort_unless(User::whereKey($actor)->where('role', 'support')->where('is_active', true)->exists(), 403);
            $this->requireState($project->status === 'disputed' && $ticket->status !== 'resolved', 'This case is closed.');
            $opening = $ticket->latestOpening();
            $this->requireState($revision === (int) $opening?->id, 'This case has changed. Refresh the ticket.');
            if ($decision === 'resume') {
                $stage = $opening?->details['stage'] ?? ($project->final_paid_at ? 'released'
                    : ($project->delivered_at ? 'awaiting_final_payment' : 'in_progress'));
                $fields = [];
                if ($stage === 'released') {
                    $remaining = max(0, $project->objection_ends_at->timestamp - $ticket->opened_at->timestamp);
                    $fields['objection_ends_at'] = now()->addSeconds($remaining);
                }
                $ticket->forceFill([
                    'status' => 'resolved', 'resolved_by' => $actor, 'resolved_at' => now(),
                    'freelancer_share_cents' => 0, 'client_refund_cents' => 0, 'platform_cut_cents' => 0,
                ])->save();
                $this->events->record($actor, 'ticket.resumed', 'ticket', $ticket->id, compact('stage', 'revision'));
                $this->move($project, $stage, $actor, $fields);
                return;
            }
            $this->requireState($decision === 'close' && isset(self::RESPONSIBILITY[$responsibility]),
                'Choose a valid resolution and responsibility.');
            $this->requireState(min($payout, $refund, $commission) >= 0 &&
                $payout + $refund + $commission === $this->ledger->held($project), 'The split must equal the held balance.');
            $this->requireState($refund === 0 || !$this->ledger->hasStripePayment($project),
                'Stripe refunds must be handled by support. No refund was recorded.');
            foreach (['payout' => $payout, 'refund' => $refund, 'commission' => $commission] as $kind => $amount) {
                $this->ledger->record($project, $kind, $amount, $actor);
            }
            $this->requireState($this->ledger->held($project) === 0, 'The settlement could not be reconciled.');
            $ticket->forceFill([
                'status' => 'resolved', 'resolved_by' => $actor, 'resolved_at' => now(),
                'freelancer_share_cents' => $payout, 'client_refund_cents' => $refund, 'platform_cut_cents' => $commission,
            ])->save();
            $points = self::RESPONSIBILITY[$responsibility];
            $this->events->record($actor, 'ticket.settled', 'ticket', $ticket->id,
                compact('responsibility', 'points', 'revision', 'payout', 'refund', 'commission'));
            $this->complete($project, $actor, $points);
        });
    }

    // Caller holds the project lock. Status alone cannot prove that funds arrived.
    private function matchesInvoice(Project $project, Invoice $invoice, bool $fullyPaid): bool
    {
        $deposit = intdiv($invoice->client_total_cents + 1, 2);
        $expected = ['deposit' => $deposit];
        if ($fullyPaid) {
            $expected['final'] = $invoice->client_total_cents - $deposit;
        }
        $payments = \App\Models\Payment::where('project_id', $project->id)
            ->where('status', 'settled')->get(['kind', 'amount_cents', 'currency']);
        foreach ($payments as $payment) {
            if (($expected[$payment->kind] ?? null) !== (int) $payment->amount_cents
                || strcasecmp($payment->currency, $invoice->currency) !== 0) {
                return false;
            }
            unset($expected[$payment->kind]);
        }

        return $expected === [];
    }

    public function requireDeposit(Project $project, Invoice $invoice): void
    {
        $this->requireState($this->matchesInvoice($project, $invoice, false),
            'The deposit could not be verified. Contact support before paying the balance.');
    }

    public function expireObjection(string $id): void
    {
        DB::transaction(function () use ($id) {
            $project = Project::lockForUpdate()->findOrFail($id);
            if ($project->status !== 'released' || !$project->objection_ends_at?->isPast()) {
                return;
            }
            $invoice = Invoice::where('proposal_id', $project->proposal_id)->firstOrFail();
            $payout = $invoice->subtotal_cents - (int) round($invoice->subtotal_cents * $invoice->freelancer_fee_bps / 10000);
            if ($payout < 0 || $payout > $invoice->client_total_cents || !$this->matchesInvoice($project, $invoice, true)) {
                if (\Illuminate\Support\Facades\Cache::add('settlement-warning:'.$id, true, now()->addHours(6))) {
                    logger()->warning('Settlement deferred for reconciliation', [
                        'project_id' => $id, 'expected_cents' => $invoice->client_total_cents,
                        'held_cents' => $this->ledger->held($project),
                    ]);
                }

                return;
            }
            $this->ledger->record($project, 'commission', $invoice->client_total_cents - $payout);
            $this->ledger->record($project, 'payout', $payout);
            $this->requireState($this->ledger->held($project) === 0, 'The settlement could not be reconciled.');
            $this->complete($project, null, $project->delivered_at->lte($project->deadline_at) ? 50 : -60);
            $this->syncRating($project);
        });
    }

    public function cancel(string $id, string $actor): void
    {
        DB::transaction(function () use ($id, $actor) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless(in_array($actor, [$project->client_id, $project->freelancer_id], true), 403);
            $this->requireState(!$this->ledger->hasStripePayment($project) && !StripeCheckout::where('project_id', $id)
                ->whereNotNull('active_scope')->exists(),
                'Contact support to cancel a project with a Stripe payment or an open checkout.');
            $this->move($project, 'cancelled', $actor);
            if ($amount = $this->ledger->held($project)) {
                $this->ledger->record($project, 'refund', $amount, $actor);
            }
            if ($actor === $project->freelancer_id) {
                $this->points($project, -100, 'freelancer_cancelled');
            }
        });
    }

    private function complete(Project $project, ?string $actor, int $points): void
    {
        $this->move($project, 'completed', $actor, ['completed_at' => now()]);
        if ($points !== 0) {
            $this->points($project, $points, $actor ? 'dispute_resolution' : 'project_delivery');
        }
    }

    public function syncRating(Project $project): void
    {
        // Caller holds the project lock. Only new on-time deliveries earn bonuses.
        $entries = PointsEntry::where('project_id', $project->id);
        if (!(clone $entries)->where('reason', 'project_delivery')->where('delta', 50)->exists()) {
            return;
        }
        $rating = \App\Models\Review::where('project_id', $project->id)
            ->where('reviewer_id', $project->client_id)->where('reviewee_id', $project->freelancer_id)->value('rating');
        $difference = max(0, ((int) $rating - 1) * 5) - $entries->where('reason', 'rating_adjustment')->sum('delta');
        if ($difference) {
            $this->points($project, $difference, 'rating_adjustment');
        }
    }

    private function points(Project $project, int $delta, string $reason): void
    {
        PointsEntry::create(['freelancer_id' => $project->freelancer_id, 'project_id' => $project->id, 'delta' => $delta, 'reason' => $reason]);
    }

    private function move(Project $project, string $to, ?string $actor, array $fields = []): void
    {
        $from = $project->status;
        $this->requireState(in_array($to, self::TRANSITIONS[$from] ?? [], true), 'This action is unavailable in the current project state.');
        $project->forceFill(['status' => $to, ...$fields])->save();
        $payload = ['project_id' => $project->id, 'from' => $from, 'to' => $to];
        $this->events->record($actor, 'project.'.$to, 'project', $project->id, $payload);
        foreach ([$project->client_id, $project->freelancer_id] as $participant) {
            $this->events->notify($participant, 'project.'.$to, $payload);
        }
    }

    private function requireState(bool $condition, string $message): void
    {
        if (!$condition) {
            throw ValidationException::withMessages(['project' => $message]);
        }
    }
}
