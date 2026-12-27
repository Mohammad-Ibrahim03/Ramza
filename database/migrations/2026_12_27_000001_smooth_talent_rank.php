<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Each rating carries equal weight in the prior. No synthetic review rows.
        $this->replaceView(<<<'SQL'
(fp.rating_count * fp.rating_avg + 10 * COALESCE((
    SELECT SUM(rating_avg * rating_count) / NULLIF(SUM(rating_count), 0)
    FROM freelancer_profiles
), 0)) / (fp.rating_count + 10)
SQL);
    }

    public function down(): void
    {
        $this->replaceView('fp.rating_avg');
    }

    private function replaceView(string $rating): void
    {
        DB::statement(<<<SQL
CREATE OR REPLACE VIEW v_find_talent AS
SELECT fp.user_id, u.full_name, fp.headline, fp.city, fp.rank, fp.points,
       fp.rating_avg, fp.is_verified, fp.search_embedding,
       COALESCE(p.boost_weight, 0) AS boost,
       IF(fp.is_verified AND COALESCE(p.gives_badge, 0), 1, 0) AS has_badge,
       (COALESCE(p.boost_weight, 0) * 10
        + CASE WHEN fp.is_verified THEN 30 ELSE 0 END
        + ($rating) * 10
        + ln((fp.points + 1)) * 3) AS rank_score
FROM freelancer_profiles fp
JOIN users u ON u.id = fp.user_id AND u.is_active
LEFT JOIN subscriptions s ON s.active_user_id = fp.user_id AND s.current_period_end > CURRENT_TIMESTAMP
LEFT JOIN plans p ON p.id = s.plan_id
SQL);
    }
};
