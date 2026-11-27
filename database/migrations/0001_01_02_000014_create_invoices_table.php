<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE invoices (
  id                   char(36) PRIMARY KEY,
  proposal_id char(36) NOT NULL UNIQUE,
  FOREIGN KEY (proposal_id) REFERENCES proposals(id),
  number               varchar(255) NOT NULL UNIQUE,
  subtotal_cents       integer NOT NULL,
  client_fee_bps       integer NOT NULL DEFAULT 1000,
  freelancer_fee_bps   integer NOT NULL DEFAULT 500,
  client_total_cents   integer NOT NULL,
  terms_snapshot       json NOT NULL,
  issued_at            datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  currency char(3) NOT NULL DEFAULT 'USD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE invoices');
    }
};
