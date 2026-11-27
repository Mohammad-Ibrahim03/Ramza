<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE VIEW v_find_talent AS
SELECT fp.user_id, u.full_name, fp.headline, fp.city, fp.rank, fp.points,
       fp.rating_avg, fp.is_verified, fp.search_embedding,
       COALESCE(p.boost_weight, 0) AS boost,
       IF(fp.is_verified AND COALESCE(p.gives_badge, 0), 1, 0) AS has_badge,
       (COALESCE(p.boost_weight, 0) * 10
        + CASE WHEN fp.is_verified THEN 30 ELSE 0 END
        + fp.rating_avg * 10
        + ln((fp.points + 1)) * 3) AS rank_score
FROM freelancer_profiles fp
JOIN users u ON u.id = fp.user_id AND u.is_active
LEFT JOIN subscriptions s ON s.user_id = fp.user_id AND s.status = 'active' AND s.current_period_end > CURRENT_TIMESTAMP
LEFT JOIN plans p ON p.id = s.plan_id;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW v_find_talent');
    }
};
