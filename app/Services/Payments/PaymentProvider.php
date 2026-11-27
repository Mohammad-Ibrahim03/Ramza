<?php

namespace App\Services\Payments;

interface PaymentProvider
{
    public function settle(string $reference, string $kind, int $amount): array;
}
