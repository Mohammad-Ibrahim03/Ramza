<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class MarketplaceSettings
{
    public function fees(): array
    {
        return Cache::get('marketplace.commission', [
            'client_fee_bps' => config('marketplace.client_fee_bps'),
            'freelancer_fee_bps' => config('marketplace.freelancer_fee_bps'),
        ]);
    }

    public function setFees(array $fees): void
    {
        Cache::forever('marketplace.commission', $fees);
    }
}
