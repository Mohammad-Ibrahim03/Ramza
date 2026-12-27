<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TalentRatingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_prior_changes_only_the_rating_component_of_search_score(): void
    {
        $profiles = [];
        foreach ([[0, 0], [1, 1], [9, 5], [10, 4], [54, 3]] as [$count, $rating]) {
            $profiles[] = FreelancerProfile::factory()->create([
                'rating_count' => $count, 'rating_avg' => $rating, 'points' => 100,
            ]);
        }
        $mean = DB::table('freelancer_profiles')->selectRaw('SUM(rating_count * rating_avg) / SUM(rating_count) AS prior')->first()->prior;
        foreach ($profiles as $profile) {
            $row = DB::table('v_find_talent')->where('user_id', $profile->user_id)->first();
            $adjusted = ($profile->rating_count * $profile->rating_avg + 10 * $mean) / ($profile->rating_count + 10);
            $this->assertEqualsWithDelta(30 + 3 * log(101) + 10 * $adjusted, $row->rank_score, 0.0001);
            $this->assertEquals($profile->rating_avg, $row->rating_avg);
            $this->assertEquals(100, $row->points);
        }
    }
}
