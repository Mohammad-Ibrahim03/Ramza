<?php

namespace App\Services\Payments;

use App\Mail\MembershipInvoice;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Stripe\Invoice;

class MembershipInvoiceMail
{
    public function send(string $reference, Invoice $invoice): void
    {
        if (($invoice->status ?? null) !== 'paid' || ($invoice->livemode ?? null) !== false || !$invoice->id) {
            return;
        }
        Cache::lock('membership-invoice-mail:'.$invoice->id, 180)->block(5, function () use ($reference, $invoice) {
            $ledger = AuditLog::where('entity', 'stripe_invoice')->where('entity_id', $invoice->id);
            if ((clone $ledger)->where('action', 'membership.invoice.sent')->exists()) {
                return;
            }
            $subscription = Subscription::where('provider_ref', $reference)->first();
            if (!$subscription) {
                return;
            }
            $user = User::find($subscription->user_id);
            $change = (clone $ledger)->where('action', 'membership.upgrade')->latest('id')->first()?->details ?? [];
            $plan = Plan::find($change['new_plan_id'] ?? $subscription->plan_id);
            if (!$user || !$plan) {
                return;
            }
            $zone = $user->timezone ?: 'UTC';
            $paidAt = data_get($invoice, 'status_transitions.paid_at') ?? $invoice->created;
            $money = fn (int $amount, string $currency) => strtoupper($currency).' '.number_format($amount / 100, 2);
            $receipt = [
                'name' => $user->full_name,
                'number' => $invoice->number ?: $invoice->id,
                'plan' => $plan->name,
                'previous_plan' => $change['old_plan_name'] ?? null,
                'benefits' => $plan->features['benefits'] ?? [],
                'paid' => $money($invoice->amount_paid, $invoice->currency),
                'paid_at' => $paidAt ? Carbon::createFromTimestamp($paidAt, $zone)->toFormattedDateString() : null,
                'monthly' => $money($plan->price_cents, $plan->currency),
                'period_end' => $subscription->current_period_end->copy()->setTimezone($zone)->toFormattedDateString(),
                'renews' => !$subscription->cancel_at_period_end,
                'invoice_url' => $invoice->hosted_invoice_url,
                'pdf_url' => $invoice->invoice_pdf,
            ];
            Mail::to($user->email)->send(new MembershipInvoice($receipt));
            AuditLog::create(['actor_id' => $user->id, 'action' => 'membership.invoice.sent',
                'entity' => 'stripe_invoice', 'entity_id' => $invoice->id, 'details' => []]);
        });
    }
}
