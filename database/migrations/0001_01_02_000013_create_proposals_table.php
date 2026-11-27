<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE proposals (
  id                  char(36) PRIMARY KEY,
  conversation_id char(36) NOT NULL,
  FOREIGN KEY (conversation_id) REFERENCES conversations(id),
  service_id integer NOT NULL,
  FOREIGN KEY (service_id) REFERENCES services(id),
  requirements        json NOT NULL,
  price_cents         integer NOT NULL,
  ai_min_price_cents  integer NOT NULL,
  currency            char(3) NOT NULL DEFAULT 'USD',
  deadline_at         datetime NOT NULL,
  status              ENUM('draft','sent','approved','rejected','expired') NOT NULL DEFAULT 'draft',
  no_use_agreement_at datetime,
  approved_at         datetime,
  created_at          datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (price_cents >= ai_min_price_cents),
  CHECK (status <> 'approved' OR (no_use_agreement_at IS NOT NULL AND approved_at IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE proposals');
    }
};
