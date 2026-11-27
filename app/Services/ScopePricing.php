<?php

namespace App\Services;

use App\Models\Service;

class ScopePricing
{
    public function minimum(Service $service, array $scope): int
    {
        $minimum = $service->min_price_cents;
        foreach (['concepts', 'revisions', 'deliverables', 'days'] as $factor) {
            $units = max(0, min(100, (int) ($scope[$factor] ?? 1)) - 1);
            $minimum += $units * max(0, (int) ($service->pricing_rules[$factor] ?? 0));
        }

        return $minimum;
    }
}
