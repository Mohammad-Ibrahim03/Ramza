<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE analytics_events (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  user_id     char(36),
  session_id  char(36) NOT NULL,
  event       varchar(191) NOT NULL,
  path        text,
  duration_ms integer,
  props       json NOT NULL DEFAULT ('{}'),
  created_at  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX analytics_time_idx ON analytics_events (created_at)
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX analytics_event_idx ON analytics_events (event, created_at)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE analytics_events');
    }
};
