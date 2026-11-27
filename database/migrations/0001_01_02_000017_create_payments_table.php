<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE payments (
  id            char(36) PRIMARY KEY,
  project_id char(36) NOT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  kind          ENUM('deposit','final','payout','refund','commission') NOT NULL,
  amount_cents  integer NOT NULL CHECK (amount_cents >= 0),
  fee_cents     integer NOT NULL DEFAULT 0,
  status        text NOT NULL DEFAULT 'pending',
  provider      varchar(191),
  provider_ref  varchar(191),
  created_at    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  settled_at    datetime,
  UNIQUE (provider, provider_ref),
  currency char(3) NOT NULL DEFAULT 'USD',
  CHECK (fee_cents >= 0),
  CHECK (status IN ('pending','settled','failed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX payments_project_idx ON payments (project_id, kind)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE payments');
    }
};
