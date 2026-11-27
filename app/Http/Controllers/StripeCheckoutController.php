<?php

namespace App\Http\Controllers;

use App\Services\Payments\StripeCheckoutService;
use App\Services\Payments\StripeGateway;
use App\Services\Payments\MembershipInvoiceMail;
use App\Models\StripeCheckout;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeCheckoutController
{
    public function show(Request $request, StripeGateway $stripe, StripeCheckoutService $checkout)
    {
        $data = $request->validate(['session_id' => 'required|string|starts_with:cs_test_|max:255']);
        $attempt = StripeCheckout::where('user_id', $request->user()->id)
            ->where('stripe_session_id', $data['session_id'])->firstOrFail();
        $back = $attempt->project_id ? route('projects.show', $attempt->project_id) : route('subscriptions.index');
        $session = $stripe->session($attempt->stripe_session_id);
        abort_unless($session->livemode === false && ($session->metadata->ramza_checkout ?? null) === $attempt->id, 409);
        if ($session->status === 'complete') {
            return redirect()->route('stripe.return', $data);
        }
        if ($session->status === 'expired' || $attempt->active_scope === null) {
            $checkout->expire($session);
            return redirect($back)->withErrors(['checkout' => 'This checkout is closed. Start a new payment to continue.']);
        }
        $publishableKey = (string) config('services.stripe.publishable_key');
        abort_unless($session->status === 'open' && $session->ui_mode === Session::UI_MODE_ELEMENTS
            && $session->client_secret && str_starts_with($publishableKey, 'pk_test_'), 503);

        return response()->view('marketplace.stripe-checkout', compact('attempt', 'session', 'publishableKey', 'back'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function returned(Request $request, StripeCheckoutService $checkout)
    {
        $data = $request->validate(['session_id' => 'required|string|starts_with:cs_test_|max:255']);
        [$attempt, $confirmed] = $checkout->resume($data['session_id'], $request->user());
        $destination = $attempt->project_id ? route('projects.show', $attempt->project_id) : route('subscriptions.index');

        return redirect($destination)->with('status', $confirmed
            ? 'Stripe checkout confirmed.' : 'Waiting for Stripe to confirm payment.');
    }

    public function webhook(Request $request, StripeCheckoutService $checkout)
    {
        $secret = (string) config('services.stripe.webhook_secret');
        abort_unless(str_starts_with($secret, 'whsec_'), 503);
        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature', ''), $secret);
        } catch (\UnexpectedValueException|SignatureVerificationException) {
            abort(400, 'Invalid Stripe webhook.');
        }
        abort_unless($event->livemode === false, 400);

        $object = $event->data->object;
        match ($event->type) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $object instanceof Session ? $this->completeSession($object, $checkout) : null,
            'checkout.session.expired' => $object instanceof Session ? $checkout->expire($object) : null,
            'customer.subscription.updated', 'customer.subscription.deleted', 'customer.subscription.pending_update_applied'
                => $checkout->syncSubscription($object->id),
            'invoice.paid', 'invoice.payment_failed' => $this->syncInvoice($object, $checkout, $event->type === 'invoice.paid'),
            default => null,
        };

        return response()->noContent();
    }

    private function completeSession(Session $session, StripeCheckoutService $checkout): void
    {
        $checkout->complete($session);
        $invoiceId = $session->invoice ?? null;
        $reference = $session->subscription ?? null;
        if ($session->mode === 'subscription' && $session->payment_status === 'paid'
            && is_string($invoiceId) && is_string($reference)) {
            app(MembershipInvoiceMail::class)->send($reference, app(StripeGateway::class)->invoice($invoiceId));
        }
    }

    private function syncInvoice($invoice, StripeCheckoutService $checkout, bool $paid): void
    {
        $reference = $invoice->parent->subscription_details->subscription ?? $invoice->subscription ?? null;
        if (is_string($reference) && str_starts_with($reference, 'sub_')) {
            $checkout->syncSubscription($reference);
            if ($paid && $invoice instanceof \Stripe\Invoice) {
                app(MembershipInvoiceMail::class)->send($reference, $invoice);
            }
        }
    }
}
