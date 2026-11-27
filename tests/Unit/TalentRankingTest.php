<?php

namespace Tests\Unit;

use App\Services\TalentRanking;
use PHPUnit\Framework\TestCase;

class TalentRankingTest extends TestCase
{
    public function test_similarity_combines_with_rank_score_without_penalizing_missing_vectors(): void
    {
        $ranking = new TalentRanking;

        $this->assertSame(120.0, $ranking->score(20, [1, 0], [1, 0]));
        $this->assertSame(20.0, $ranking->score(20, [1, 0], [0, 1]));
        $this->assertSame(20.0, $ranking->score(20, [], [1, 0]));
    }
}
