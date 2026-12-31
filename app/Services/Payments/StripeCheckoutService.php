<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\StripeCheckout;
use App\Models\Subscription;
use App\Models\User;
use App\Services\ProjectWorkflow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session;
use Stripe\Subscription as RemoteSubscription;

class StripeCheckoutService
{
    public function __construct(private StripeGateway $stripe, private ProjectWorkflow $workflow) {}

    public function project(string $id, User $user, string $kind): Session
    {
        $this->ensureConfigured();
        $scope = "project:{$id}:{$kind}";

        return $this->open(DB::transaction(function () use ($id, $user, $kind, $scope) {
            $project = Project::lockForUpdate()->findOrFail($id);
            abort_unless($user->id === $project->client_id, 403);
            $this->require($project->status === ($kind === 'deposit' ? 'awaiting_deposit' : 'awaiting_final_payment'),
                'This payment is unavailable in the current project state.');
            $invoice = Invoice::where('proposal_id', $project->proposal_id)->firstOrFail();
            if ($kind === 'final') {
                $this->workflow->requireDeposit($project, $invoice);
            }
            $deposit = intdiv($invoice->client_total_cents + 1, 2);

            return StripeCheckout::firstOrCreate(['active_scope' => $scope], [
                'kind' => $kind, 'user_id' => $user->id, 'project_id' => $id,
                'amount_cents' => $kind === 'deposit' ? $deposit : $invoice->client_total_cents - $deposit,
                'currency' => $invoice->currency, 'label' => ucfirst($kind).' · '.$project->proposal->displayTitle(),
            ]);
        }), $user);
    }

    public function subscription(Plan $plan, User $user): Session
    {
        $this->ensureConfigured();
        return $this->open(DB::transaction(function () use ($plan, $user) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $plan = Plan::available()->findOrFail($plan->id);
            abort_unless($plan->audience === ($user->role === 'client' ? 'company' : 'freelancer'), 403);
            $this->require($plan->price_cents > 0, 'This plan does not require payment.');
            $this->require(!Subscription::where('user_id', $user->id)->where('provider_ref', 'like', 'sub_%')
                ->whereIn('status', ['active', 'past_due'])->exists(),
                'Cancel the renewal of your current Stripe membership and wait until it ends before switching plans.');
            $checkout = StripeCheckout::firstOrCreate(['active_scope' => 'subscription:'.$user->id], [
                'kind' => 'subscription', 'user_id' => $user->id, 'plan_id' => $plan->id,
                'amount_cents' => $plan->price_cents, 'currency' => $plan->currency, 'label' => $plan->name,
            ]);
            $this->require((int) $checkout->plan_id === (int) $plan->id,
                'Another membership checkout is open. Return to the selected plan or wait for its checkout to expire.');

            return $checkout;
        }), $user);
    }

    public function tip(Project $project, User $user, int $amount): Session
    {
        abort_unless($project->client_id === $user->id, 403);
        $this->ensureConfigured();

        $checkout = DB::transaction(function () use ($project, $user, $amount) {
            $project = Project::lockForUpdate()->findOrFail($project->id);
            $this->require($project->canReceiveTip(), 'You can send a tip after marking the paid project complete.');
            $this->require(!Payment::where('project_id', $project->id)->where('kind', 'tip')->where('status', 'settled')->exists(),
                'A tip has already been paid for this project.');
            $invoice = Invoice::where('proposal_id', $project->proposal_id)->firstOrFail();
            return StripeCheckout::firstOrCreate(['active_scope' => 'project:'.$project->id.':tip'], [
                'kind' => 'tip', 'user_id' => $user->id, 'project_id' => $project->id,
                'amount_cents' => $amount, 'currency' => $invoice->currency, 'label' => 'Tip · '.$project->proposal->displayTitle(),
            ]);
        });
        $this->require($checkout->amount_cents === $amount,
            'You already have a tip checkout open. Continue with '.number_format($checkout->amount_cents / 100, 2, '.', '').' '.$checkout->currency.'.');

        return $this->open($checkout, $user);
    }

    public function resume(string $id, User $user): array
    {
        $checkout = StripeCheckout::where('user_id', $user->id)->where('stripe_session_id', $id)->firstOrFail();
        $session = $this->stripe->session($id);
        $this->complete($session);
        $this->expire($session);

        return [$checkout, $session->status === 'complete' && $session->payment_status === 'paid'
            && $checkout->fresh()->active_scope === null];
    }

    public function destination(Session $session): string
    {
        return ($session->ui_mode ?? null) === Session::UI_MODE_ELEMENTS
            ? route('stripe.checkout', ['session_id' => $session->id])
            : $session->url;
    }

    public function expire(Session $session): void
    {
        if ($session->status === 'expired') {
            StripeCheckout::where('stripe_session_id', $session->id)->update(['active_scope' => null]);
        }
    }

    public function complete(Session $session): void
    {
        $attempt = $session->metadata->ramza_checkout ?? null;
        if (!is_string($attempt) || $session->status !== 'complete' || $session->payment_status !== 'paid') {
            return;
        }
        $checkout = StripeCheckout::find($attempt);
        if (!$checkout || $checkout->active_scope === null) {
            return;
        }
        $isSubscription = $checkout->kind === 'subscription';
        abort_unless($session->livemode === false && $session->id === $checkout->stripe_session_id
            && (int) $session->amount_total === $checkout->amount_cents
            && $session->currency === strtolower($checkout->currency)
            && $session->mode === ($isSubscription ? 'subscription' : 'payment'), 409);
        $remote = $isSubscription ? $this->stripe->subscription((string) $session->subscription) : null;

        DB::transaction(function () use ($checkout, $session, $remote, $isSubscription) {
            // Keep the same lock order as checkout creation and project cancellation.
            if ($isSubscription) {
                User::lockForUpdate()->findOrFail($checkout->user_id);
            } else {
                Project::lockForUpdate()->findOrFail($checkout->project_id);
            }
            $checkout = StripeCheckout::lockForUpdate()->findOrFail($checkout->id);
            if ($checkout->active_scope === null) {
                return;
            }

            if ($remote) {
                $periodEnd = $this->paidPeriodEnd($remote);
                abort_unless($remote->livemode === false && $remote->metadata->ramza_checkout === $checkout->id
                    && $periodEnd?->isFuture(), 409);
                Subscription::where('user_id', $checkout->user_id)->where('status', 'active')->update(['status' => 'canceled']);
                Subscription::create([
                    'user_id' => $checkout->user_id, 'plan_id' => $checkout->plan_id,
                    'provider_ref' => $remote->id, 'current_period_end' => $periodEnd,
                    'cancel_at_period_end' => (bool) $remote->cancel_at_period_end,
                ]);
            } else {
                abort_unless(is_string($session->payment_intent) && str_starts_with($session->payment_intent, 'pi_'), 409);
                if ($checkout->kind === 'tip') {
                    $this->recordTip($checkout, $session->payment_intent);
                } else {
                    $this->workflow->pay($checkout->project_id, $checkout->user_id, $checkout->kind, [
                        'reference' => $session->payment_intent, 'amount' => $session->amount_total, 'currency' => $session->currency,
                    ]);
                }
            }
            $checkout->update(['active_scope' => null]);
        });
    }

    private function recordTip(StripeCheckout $checkout, string $reference): void
    {
        $project = Project::with('proposal:id,conversation_id')->findOrFail($checkout->project_id);
        $payment = new Payment;
        $payment->forceFill([
            'project_id' => $project->id, 'kind' => 'tip', 'amount_cents' => $checkout->amount_cents,
            'currency' => $checkout->currency, 'fee_cents' => 0, 'provider' => 'stripe',
            'provider_ref' => $reference, 'status' => 'settled', 'settled_at' => now(),
        ])->save();
        $events = app(\App\Services\MarketplaceEvents::class);
        $events->record($checkout->user_id, 'payment.tip_paid', 'project', $project->id, ['payment_id' => $payment->id]);
        $events->notify($project->freelancer_id, 'payment.tip_received', [
            'title' => 'Your client sent a tip', 'project_id' => $project->id,
            'conversation_id' => $project->proposal?->conversation_id,
        ]);
    }

    public function syncSubscription(string $reference): void
    {
        $local = Subscription::where('provider_ref', $reference)->first();
        if (!$local) {
            return;
        }
        DB::transaction(function () use ($local, $reference) {
            User::lockForUpdate()->findOrFail($local->user_id);
            $this->applySubscription($local, $this->stripe->subscription($reference));
        });
    }

    private function applySubscription(Subscription $local, RemoteSubscription $remote): void
    {
        abort_unless($remote->livemode === false, 409);

        DB::transaction(function () use ($local, $remote) {
            User::lockForUpdate()->findOrFail($local->user_id);
            $local = Subscription::lockForUpdate()->findOrFail($local->id);
            if (in_array($local->status, ['canceled', 'expired'], true)) {
                return;
            }
            $end = $this->paidPeriodEnd($remote);
            $end = $end && $end->gt($local->current_period_end) ? $end : $local->current_period_end;
            $status = match ($remote->status) {
                'canceled', 'incomplete_expired' => 'canceled',
                'active', 'past_due' => $end->isFuture() ? 'active' : 'past_due',
                default => 'past_due',
            };
            $planId = data_get($remote, 'items.data.0.price.metadata.ramza_plan_id');
            if ($remote->status === 'active' && !($remote->pending_update ?? null) && $end->isFuture()
                && data_get($remote, 'latest_invoice.status') === 'paid' && ctype_digit((string) $planId)) {
                $plan = Plan::whereKey($planId)->first();
                if ($plan && (int) $plan->price_cents === (int) data_get($remote, 'items.data.0.price.unit_amount')
                    && strtolower($plan->currency) === data_get($remote, 'items.data.0.price.currency')) {
                    $local->plan_id = $plan->id;
                }
            }
            $local->forceFill(['status' => $status, 'current_period_end' => $end,
                'cancel_at_period_end' => (bool) $remote->cancel_at_period_end])->save();
        });
    }

    public function cancelRenewal(User $user): void
    {
        DB::transaction(function () use ($user) {
            User::lockForUpdate()->findOrFail($user->id);
            $local = Subscription::currentStripe($user->id);
            $this->require($local !== null, 'You have no Stripe subscription to cancel.');
            $remote = $this->stripe->cancelAtPeriodEnd($local->provider_ref);
            $this->require((bool) $remote->cancel_at_period_end, 'Stripe could not schedule cancellation.');
            $local->update(['cancel_at_period_end' => true]);
        });
    }

    public function reviewUpgrade(Plan $plan, Subscription $local, int $timestamp): array
    {
        $remote = $this->stripe->subscription($local->provider_ref);
        $this->requireUpgradeable($remote);
        if ($remote->pending_update ?? null) {
            return ['invoice_url' => data_get($remote, 'latest_invoice.hosted_invoice_url')];
        }
        $this->requireHigherPlan($remote, $plan);
        $invoice = $this->stripe->previewUpgrade($remote, $plan, $timestamp);

        return ['amount_due' => $invoice->amount_due, 'currency' => strtoupper($invoice->currency),
            'source_price' => $remote->items->data[0]->price->id];
    }

    public function upgrade(User $user, Plan $plan, Subscription $local, array $quote): RemoteSubscription
    {
        return DB::transaction(function () use ($user, $plan, $local, $quote) {
            User::lockForUpdate()->findOrFail($user->id);
            $local = Subscription::lockForUpdate()->findOrFail($local->id);
            $plan = Plan::available()->where('audience', $user->role === 'client' ? 'company' : 'freelancer')->findOrFail($plan->id);
            $remote = $this->stripe->subscription($local->provider_ref);
            $this->requireUpgradeable($remote);
            if ($remote->pending_update ?? null) {
                return $remote;
            }
            $currentPrice = $remote->items->data[0]->price;
            if ((string) ($currentPrice->metadata->ramza_plan_id ?? '') === (string) $plan->id) {
                $this->applySubscription($local, $remote);

                return $remote;
            }
            $this->requireHigherPlan($remote, $plan);
            $this->require($currentPrice->id === $quote['source_price'] && $plan->price_cents === $quote['price_cents'],
                'The membership price changed. Review the upgrade again before paying.');
            $updated = $this->stripe->upgrade($remote, $plan, $quote['timestamp']);
            $invoiceId = data_get($updated, 'latest_invoice.id');
            if ($invoiceId && !\App\Models\AuditLog::where('entity', 'stripe_invoice')->where('entity_id', $invoiceId)
                ->where('action', 'membership.upgrade')->exists()) {
                \App\Models\AuditLog::create(['actor_id' => $user->id, 'action' => 'membership.upgrade',
                    'entity' => 'stripe_invoice', 'entity_id' => $invoiceId, 'details' => [
                        'old_plan_name' => Plan::find($local->plan_id)?->name, 'new_plan_id' => $plan->id,
                    ]]);
            }
            $this->applySubscription($local, $updated);

            return $updated;
        });
    }

    private function requireUpgradeable(RemoteSubscription $remote): void
    {
        $this->require($remote->livemode === false && $remote->status === 'active'
            && count($remote->items->data ?? []) === 1, 'Resolve your existing Stripe membership before upgrading.');
        $this->require(!$remote->cancel_at_period_end, 'Renewal is off. You can choose a new plan after this period ends.');
    }

    private function requireHigherPlan(RemoteSubscription $remote, Plan $plan): void
    {
        $currentPrice = $remote->items->data[0]->price;
        $this->require($plan->price_cents > $currentPrice->unit_amount
            && strtolower($plan->currency) === $currentPrice->currency,
            'Choose a higher plan to upgrade now. For a lower plan, cancel renewal and switch after the current period ends.');
    }

    private function open(StripeCheckout $checkout, User $user): Session
    {
        if ($checkout->stripe_session_id) {
            $session = $this->stripe->session($checkout->stripe_session_id);
            if ($session->status === 'expired') {
                $this->expire($session);
                throw ValidationException::withMessages(['checkout' => 'The previous checkout expired. Try again to start a new one.']);
            }
            if ($session->status === 'complete') {
                $this->complete($session);
                throw ValidationException::withMessages(['checkout' => 'Stripe has already completed this checkout. Refresh the page to see its status.']);
            }

            return $session;
        }

        $this->require($checkout->created_at->gt(now()->subHours(23)),
            'We could not confirm the previous checkout. Contact support before trying again.');
        $subscription = $checkout->kind === 'subscription';
        $metadata = ['ramza_checkout' => $checkout->id];
        $price = ['currency' => strtolower($checkout->currency), 'unit_amount' => $checkout->amount_cents,
            'product_data' => ['name' => $checkout->label]];
        if ($subscription) {
            $price['recurring'] = ['interval' => 'month'];
        }
        $returnUrl = route('stripe.return').'?session_id={CHECKOUT_SESSION_ID}';
        $elements = str_starts_with((string) config('services.stripe.publishable_key'), 'pk_test_');
        $session = $this->stripe->createSession([
            'mode' => $subscription ? 'subscription' : 'payment',
            'allowed_payment_method_types' => ['card'],
            'customer_email' => $user->email,
            'client_reference_id' => $checkout->id,
            'line_items' => [['price_data' => $price, 'quantity' => 1]],
            'metadata' => $metadata,
            ...($subscription ? ['subscription_data' => ['metadata' => $metadata]] : []),
            ...($elements ? [
                'ui_mode' => Session::UI_MODE_ELEMENTS,
                'return_url' => $returnUrl,
                'adaptive_pricing' => ['enabled' => false],
            ] : [
                'success_url' => $returnUrl,
                'cancel_url' => $subscription ? route('subscriptions.index') : route('projects.show', $checkout->project_id),
            ]),
        ], $checkout->id);
        $checkout->update(['stripe_session_id' => $session->id]);

        return $session;
    }

    private function paidPeriodEnd(RemoteSubscription $remote): ?Carbon
    {
        $period = data_get($remote, 'latest_invoice.lines.data.0.period.end');

        return data_get($remote, 'latest_invoice.status') === 'paid' && is_numeric($period)
            ? Carbon::createFromTimestamp((int) $period) : null;
    }

    private function require(bool $condition, string $message): void
    {
        if (!$condition) {
            throw ValidationException::withMessages(['checkout' => $message]);
        }
    }

    private function ensureConfigured(): void
    {
        abort_unless(str_starts_with((string) config('services.stripe.secret'), 'sk_test_'), 503, 'Stripe Sandbox is not configured.');
    }
}
