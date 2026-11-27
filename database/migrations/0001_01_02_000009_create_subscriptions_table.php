<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE subscriptions (
  id                 char(36) PRIMARY KEY,
  user_id char(36) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  plan_id integer NOT NULL,
  FOREIGN KEY (plan_id) REFERENCES plans(id),
  status             ENUM('active','past_due','canceled','expired') NOT NULL DEFAULT 'active',
  current_period_end datetime NOT NULL,
  provider_ref       varchar(191),
  created_at         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  active_user_id char(36) GENERATED ALWAYS AS (CASE WHEN status = 'active' THEN user_id END) STORED UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE subscriptions');
    }
};
