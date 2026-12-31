<?php

namespace App\Services\Payments;

use Stripe\ApiRequestor;
use Stripe\Checkout\Session;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;
use Stripe\Subscription;
use App\Models\Plan;

class StripeGateway
{
    public const SECRET_PREFIX = 'sk_test_';

    public function createSession(array $parameters, string $attempt): Session
    {
        return $this->client()->checkout->sessions->create($parameters, ['idempotency_key' => 'ramza-'.$attempt]);
    }

    public function session(string $id): Session
    {
        return $this->client()->checkout->sessions->retrieve($id);
    }

    public function subscription(string $id): Subscription
    {
        return $this->client()->subscriptions->retrieve($id, ['expand' => ['latest_invoice']]);
    }

    public function invoice(string $id): \Stripe\Invoice
    {
        return $this->client()->invoices->retrieve($id);
    }

    public function cancelAtPeriodEnd(string $id): Subscription
    {
        return $this->client()->subscriptions->update($id, ['cancel_at_period_end' => true]);
    }

    public function previewUpgrade(Subscription $subscription, Plan $plan, int $timestamp): \Stripe\Invoice
    {
        $client = $this->client();
        return $client->invoices->createPreview([
            'subscription' => $subscription->id,
            'subscription_details' => [
                'items' => $this->upgradeItems($client, $subscription, $plan),
                'proration_behavior' => 'always_invoice',
                'proration_date' => $timestamp,
            ],
        ]);
    }

    private function upgradeItems(StripeClient $client, Subscription $subscription, Plan $plan): array
    {
        $item = $subscription->items->data[0];
        $key = 'ramza-membership-'.hash('sha256', implode(':', [$plan->id, $plan->price_cents, $plan->currency]));
        $price = $client->prices->all(['lookup_keys' => [$key], 'active' => true, 'limit' => 1])->data[0] ?? null;
        $price ??= $client->prices->create([
            'product_data' => ['name' => 'RAMZA '.$plan->name],
            'currency' => strtolower($plan->currency),
            'unit_amount' => $plan->price_cents,
            'recurring' => ['interval' => 'month'],
            'lookup_key' => $key,
            'metadata' => ['ramza_plan_id' => (string) $plan->id],
        ], ['idempotency_key' => $key]);

        return [['id' => $item->id, 'price' => $price->id, 'quantity' => 1]];
    }

    public function upgrade(Subscription $subscription, Plan $plan, int $timestamp): Subscription
    {
        $client = $this->client();
        $items = $this->upgradeItems($client, $subscription, $plan);
        return $client->subscriptions->update($subscription->id, [
            'items' => $items,
            'payment_behavior' => 'pending_if_incomplete',
            'proration_behavior' => 'always_invoice',
            'proration_date' => $timestamp,
            'expand' => ['latest_invoice'],
        ], ['idempotency_key' => 'ramza-upgrade-'.hash('sha256', $subscription->id.':'.$items[0]['price'].':'.$timestamp)]);
    }

    private function client(): StripeClient
    {
        $secret = (string) config('services.stripe.secret');
        abort_unless(str_starts_with($secret, self::SECRET_PREFIX), 503, 'Stripe Sandbox is not configured.');
        $http = new CurlClient();
        $http->setConnectTimeout(4);
        $http->setTimeout(12);
        ApiRequestor::setHttpClient($http);

        return new StripeClient($secret);
    }
}
