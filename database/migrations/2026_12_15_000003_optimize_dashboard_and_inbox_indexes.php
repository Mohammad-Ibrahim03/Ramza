<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Keep the time prefix and cover both dashboard periods without reading event payloads.
        DB::statement('ALTER TABLE analytics_events DROP INDEX analytics_time_idx, DROP INDEX analytics_event_idx,
            ADD INDEX analytics_period_idx (created_at, user_id),
            ADD INDEX analytics_dwell_idx (event, created_at, duration_ms)');
        DB::statement('CREATE INDEX payments_period_idx ON payments (settled_at, status(16))');
        DB::statement('CREATE INDEX notifications_inbox_idx ON notifications (user_id, created_at, id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX notifications_inbox_idx ON notifications');
        DB::statement('DROP INDEX payments_period_idx ON payments');
        DB::statement('ALTER TABLE analytics_events DROP INDEX analytics_period_idx, DROP INDEX analytics_dwell_idx,
            ADD INDEX analytics_time_idx (created_at), ADD INDEX analytics_event_idx (event, created_at)');
    }
};
