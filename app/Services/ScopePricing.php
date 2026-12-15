<?php

namespace App\Services;

use App\Models\Service;

class ScopePricing
{
    public static function quantities(string $text): array
    {
        $result = [];
        foreach (['concepts', 'revisions', 'deliverables', 'days'] as $factor) {
            preg_match('/(\d+)\s*'.$factor.'\b/i', $text, $matches);
            $result[$factor] = min(100, (int) ($matches[1] ?? ($factor === 'days' ? 0 : 1)));
        }
        return $result;
    }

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
