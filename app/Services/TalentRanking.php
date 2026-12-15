<?php

namespace App\Services;

class TalentRanking
{
    public function score(float $base, array $profile, array $brief): float
    {
        return $this->forBrief($brief)($base, $profile);
    }

    // The brief vector is constant across all candidates for this request.
    public function forBrief(array $brief): \Closure
    {
        $squared = 0;
        foreach ($brief as $value) {
            $squared += $value * $value;
        }

        return static function (float $base, array $profile) use ($brief, $squared): float {
            if (!$squared || count($profile) !== count($brief)) {
                return $base;
            }
            $dot = $norm = 0;
            foreach ($profile as $index => $value) {
                $dot += $value * $brief[$index];
                $norm += $value * $value;
            }

            return $base + ($norm ? 100 * $dot / sqrt($norm * $squared) : 0);
        };
    }
}
