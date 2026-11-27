<?php

namespace App\Services;

class TalentRanking
{
    public function score(float $base, array $profile, array $brief): float
    {
        if (count($profile) !== count($brief) || !$profile) {
            return $base;
        }
        $dot = 0;
        $a = 0;
        $b = 0;
        foreach ($profile as $index => $value) {
            $dot += $value * $brief[$index];
            $a += $value ** 2;
            $b += $brief[$index] ** 2;
        }

        return $base + ($a && $b ? 100 * $dot / sqrt($a * $b) : 0);
    }
}
