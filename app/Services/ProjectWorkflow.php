<?php

namespace App\Services;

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
        'in_progress' => ['delivered', 'cancelled'],
        'delivered' => ['awaiting_final_payment'],
        'awaiting_final_payment' => ['released'],
        'released' => ['disputed', 'completed'],
        'disputed' => ['completed'],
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
                $this->move($project, 'in_progress', $actor, ['deposit_paid_at' => now()]);
                $this->ledger->record($project, 'deposit', $deposit, $actor, $receipt);

                return;
            }

            if ($project->final_paid_at) {
                return;
            }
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

    public function dispute(string $id, string $actor, string $reason): void
    {
        DB::transaction(function () use ($id, $actor, $reason) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless($project->client_id === $actor, 403);
            $this->requireState($project->objection_ends_at?->isFuture() === true, 'The objection window has closed.');
            $this->move($project, 'disputed', $actor);
            Ticket::create([
                'project_id' => $id, 'opened_by' => $actor, 'reason' => $reason,
                'resolve_by' => $project->objection_ends_at->copy()->addHours(48),
            ]);
        });
    }

    public function resolve(string $id, string $actor, int $payout, int $refund, int $commission): void
    {
        DB::transaction(function () use ($id, $actor, $payout, $refund, $commission) {
            $project = Project::lockForUpdate()->findOrFail($id);
            $ticket = Ticket::where('project_id', $id)->lockForUpdate()->firstOrFail();
            $this->requireState(min($payout, $refund, $commission) >= 0 &&
                $payout + $refund + $commission === $this->ledger->held($project), 'The split must equal the held balance.');
            $this->requireState($project->status === 'disputed', 'This project has no open dispute.');
            $this->requireState($refund === 0 || !$this->ledger->hasStripePayment($project),
                'Stripe refunds must be handled by support. No refund was recorded.');
            foreach (['payout' => $payout, 'refund' => $refund, 'commission' => $commission] as $kind => $amount) {
                $this->ledger->record($project, $kind, $amount, $actor);
            }
            $ticket->forceFill([
                'status' => 'resolved', 'resolved_by' => $actor, 'resolved_at' => now(),
                'freelancer_share_cents' => $payout, 'client_refund_cents' => $refund, 'platform_cut_cents' => $commission,
            ])->save();
            $this->complete($project, $actor, $refund > 0 ? -25 : 0);
        });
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
            $this->ledger->record($project, 'commission', $this->ledger->held($project) - $payout);
            $this->ledger->record($project, 'payout', $payout);
            $this->complete($project, null, $project->delivered_at->lte($project->deadline_at) ? 100 : -25);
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
                $this->points($project, -25, 'freelancer_cancelled');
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
