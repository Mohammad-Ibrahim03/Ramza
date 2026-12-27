<?php

namespace App\Services;

use App\Models\FreelancerProfile;
use App\Models\PortfolioItem;
use App\Services\Ai\AiProvider;
use Illuminate\Support\Facades\DB;

final class TalentIndex
{
    public function __construct(private readonly AiProvider $ai) {}

    public function vector(FreelancerProfile $profile): array
    {
        $titles = PortfolioItem::where('freelancer_id', $profile->user_id)
            ->where('is_public', true)->pluck('title');

        return $this->ai->embedding(implode(' ', [
            $profile->headline, $profile->bio, ...($profile->skills ?? []), ...$titles,
        ]));
    }

    public function refresh(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            $profile = FreelancerProfile::lockForUpdate()->find($id);
            if (!$profile) {
                return false;
            }
            $vector = $this->vector($profile);
            if ($profile->search_embedding === $vector) {
                return false;
            }
            $profile->search_embedding = $vector;
            $profile->saveQuietly();

            return true;
        });
    }
}
