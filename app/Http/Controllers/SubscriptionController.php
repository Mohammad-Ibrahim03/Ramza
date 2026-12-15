<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function index(Request $request, StripeCheckoutService $checkout)
    {
        $user = $request->user();
        $plans = Plan::available()->where('audience', $user->role === 'client' ? 'company' : 'freelancer')
            ->orderBy('price_cents')->orderBy('id')->paginate(9);
        $stripe = Subscription::currentStripe($user->id);
        $pending = $request->session()->get('membership_upgrade_pending');
        $checkingUpgrade = is_array($pending) && $pending['expires_at'] > now()->timestamp;
        if (!$checkingUpgrade) {
            $request->session()->forget('membership_upgrade_pending');
        }
        if ($stripe && (!$stripe->current_period_end->isFuture() || $checkingUpgrade)) {
            $checkout->syncSubscription($stripe->provider_ref);
            $stripe = Subscription::currentStripe($user->id);
            if (!$stripe || ($checkingUpgrade && (int) $stripe->plan_id === (int) $pending['plan_id'])) {
                $request->session()->forget('membership_upgrade_pending');
            }
        }
        $subscription = $stripe ?? Subscription::where('user_id', $user->id)->where(function ($query) {
            $query->where(fn ($active) => $active->where('status', 'active')->where('current_period_end', '>', now()))
                ->orWhere(fn ($stripe) => $stripe->where('provider_ref', 'like', 'sub_%')->whereIn('status', ['active', 'past_due']));
        })->latest()->first();

        $currentPlan = $subscription ? Plan::find($subscription->plan_id) : null;
        return view('marketplace.subscriptions', compact('plans', 'subscription', 'stripe', 'currentPlan'));
    }

    public function store(Request $request, Plan $plan, StripeCheckoutService $checkout)
    {
        abort_unless($plan->audience === ($request->user()->role === 'client' ? 'company' : 'freelancer'), 403);
        $current = Subscription::currentStripe($request->user()->id);
        if ($current && !$current->current_period_end->isFuture()) {
            $checkout->syncSubscription($current->provider_ref);
            $current = Subscription::currentStripe($request->user()->id);
        }
        if ($current && $plan->price_cents > 0) {
            $request->validate(['confirmation' => 'accepted']);
            $quote = $request->session()->get('membership_upgrade');
            if (!$quote || $quote['plan_id'] !== $plan->id || $quote['subscription_id'] !== $current->id
                || $quote['timestamp'] < now()->subMinutes(10)->timestamp) {
                return redirect()->route('subscriptions.index')->withErrors(['checkout' => 'Review the upgrade again to get the current amount.']);
            }
            $remote = $checkout->upgrade($request->user(), $plan, $current, $quote);
            if ($remote->pending_update ?? null) {
                $request->session()->put('membership_upgrade_pending', [
                    'plan_id' => $plan->id,
                    'expires_at' => data_get($remote, 'pending_update.expires_at') ?? now()->addHour()->timestamp,
                ]);
                $invoiceUrl = data_get($remote, 'latest_invoice.hosted_invoice_url');
                if ($invoiceUrl) {
                    return redirect()->away($invoiceUrl);
                }
                throw ValidationException::withMessages(['checkout' => 'Stripe is waiting for payment on the upgrade invoice. Check your Stripe invoice before trying again.']);
            }
            if ((int) $current->fresh()->plan_id !== (int) $plan->id) {
                throw ValidationException::withMessages(['checkout' => 'Stripe is still confirming the upgrade. Check Membership again shortly.']);
            }

            $request->session()->forget('membership_upgrade');
            return redirect()->route('subscriptions.index')->with('status', 'Membership upgraded.');
        }
        if ($plan->price_cents > 0 && (!app()->environment('testing') || config('services.stripe.secret'))) {
            $session = $checkout->subscription($plan, $request->user());

            return redirect()->to($checkout->destination($session));
        }
        DB::transaction(function () use ($request, $plan) {
            $plan = Plan::available()->lockForUpdate()->findOrFail($plan->id);
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            if (Subscription::where('user_id', $user->id)->where('provider_ref', 'like', 'sub_%')
                ->whereIn('status', ['active', 'past_due'])->exists()) {
                throw ValidationException::withMessages(['checkout' => 'Cancel Stripe renewal and wait for your membership to end before changing plans.']);
            }
            $current = Subscription::where('user_id', $user->id)->where('status', 'active')->first();
            if ($current?->plan_id === $plan->id && $current->current_period_end->isFuture()) {
                return;
            }
            $current?->forceFill(['status' => 'canceled'])->save();
            Subscription::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'current_period_end' => now()->addMonthNoOverflow(),
                'provider_ref' => $plan->price_cents > 0 ? 'mock:'.\Illuminate\Support\Str::uuid() : null]);
        });

        return back()->with('status', 'Membership activated.');
    }

    public function quote(Request $request, Plan $plan, StripeCheckoutService $checkout)
    {
        abort_unless(!$plan->deleted_at && $plan->audience === ($request->user()->role === 'client' ? 'company' : 'freelancer'), 404);
        $current = Subscription::currentStripe($request->user()->id);
        abort_unless($current, 404);
        $timestamp = now()->timestamp;
        $quote = $checkout->reviewUpgrade($plan, $current, $timestamp);
        if (array_key_exists('invoice_url', $quote)) {
            if ($quote['invoice_url']) {
                return redirect()->away($quote['invoice_url']);
            }
            return back()->withErrors(['checkout' => 'Stripe is preparing the upgrade invoice. Try again shortly.']);
        }
        $request->session()->put('membership_upgrade', [...$quote, 'timestamp' => $timestamp,
            'plan_id' => $plan->id, 'price_cents' => $plan->price_cents, 'subscription_id' => $current->id]);
        return redirect()->route('subscriptions.review', $plan);
    }

    public function review(Request $request, Plan $plan)
    {
        $quote = $request->session()->get('membership_upgrade');
        $current = Subscription::currentStripe($request->user()->id);
        if (!$quote || $quote['plan_id'] !== $plan->id || $quote['subscription_id'] !== $current?->id
            || $quote['timestamp'] < now()->subMinutes(10)->timestamp) {
            return redirect()->route('subscriptions.index')->withErrors(['checkout' => 'Review the upgrade again to get the current amount.']);
        }
        $currentPlan = Plan::findOrFail($current->plan_id);
        return response()->view('marketplace.subscription-upgrade', compact('plan', 'quote', 'currentPlan'))->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, StripeCheckoutService $checkout)
    {
        $request->validate(['confirmation' => 'accepted']);
        $checkout->cancelRenewal($request->user());

        return back()->with('status', 'Renewal canceled. Membership remains available through the paid period.');
    }

}
