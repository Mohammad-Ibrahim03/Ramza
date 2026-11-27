<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE briefs (
  id            char(36) PRIMARY KEY,
  client_id char(36) NOT NULL,
  FOREIGN KEY (client_id) REFERENCES users(id),
  description   text NOT NULL,
  deadline_days integer,
  ai_extracted  json,
  embedding     json,
  matches       json NOT NULL DEFAULT ('[]'),
  created_at    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX briefs_client_idx ON briefs (client_id, created_at)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE briefs');
    }
};
