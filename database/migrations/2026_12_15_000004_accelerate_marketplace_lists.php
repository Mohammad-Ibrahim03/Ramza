<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const INDEXES = [
        'job_openings' => ['jobs' => 'deleted_at, created_at, id'],
        'job_applications' => ['candidates' => 'job_opening_id, created_at, id'],
        'tickets' => ['tickets' => 'opened_at, id, status'],
        'applications' => ['recent' => 'submitted_at, id', 'pending' => 'status, submitted_at, id'],
        'analytics_events' => [
            'activity' => 'user_id, event, created_at, duration_ms',
            'profile' => 'path(48), created_at',
        ],
    ];

    public function up(): void
    {
        $this->indexes(true);
        $this->talentView('s.active_user_id = fp.user_id');
    }

    public function down(): void
    {
        $this->talentView("s.user_id = fp.user_id AND s.status = 'active'");
        $this->indexes(false);
    }

    private function indexes(bool $create): void
    {
        // One ALTER per table, including when multiple keys change.
        foreach (self::INDEXES as $table => $indexes) {
            $changes = [];
            foreach ($indexes as $name => $columns) {
                $changes[] = $create ? "ADD INDEX ramza_list_$name ($columns)" : "DROP INDEX ramza_list_$name";
            }
            DB::statement("ALTER TABLE $table ".implode(', ', $changes));
        }
    }

    private function talentView(string $subscriptionJoin): void
    {
        // The unique generated active_user_id is NULL for every non-active subscription.
        DB::statement(<<<SQL
CREATE OR REPLACE VIEW v_find_talent AS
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
LEFT JOIN subscriptions s ON $subscriptionJoin AND s.current_period_end > CURRENT_TIMESTAMP
LEFT JOIN plans p ON p.id = s.plan_id
SQL);
    }
};
