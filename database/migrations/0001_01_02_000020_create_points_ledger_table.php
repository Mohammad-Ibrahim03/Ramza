<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE points_ledger (
  id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  freelancer_id char(36) NOT NULL,
  FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id),
  project_id char(36),
  FOREIGN KEY (project_id) REFERENCES projects(id),
  delta         integer NOT NULL,
  reason        text NOT NULL,
  created_at    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE points_ledger');
    }
};
