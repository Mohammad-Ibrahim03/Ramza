<?php

namespace App\Services\Payments;

class MockPaymentProvider implements PaymentProvider
{
    public function settle(string $reference, string $kind, int $amount): array
    {
        return ['provider' => 'mock', 'provider_ref' => $reference, 'fee_cents' => 0];
    }
}
