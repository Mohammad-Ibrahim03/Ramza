<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE tickets (
  id                     char(36) PRIMARY KEY,
  project_id char(36) NOT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  opened_by char(36) NOT NULL,
  FOREIGN KEY (opened_by) REFERENCES users(id),
  reason                 text NOT NULL,
  status                 ENUM('open','in_review','resolved') NOT NULL DEFAULT 'open',
  opened_at              datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolve_by             datetime,
  freelancer_share_cents integer,
  client_refund_cents    integer,
  platform_cut_cents     integer,
  resolved_by char(36),
  FOREIGN KEY (resolved_by) REFERENCES users(id),
  resolved_at            datetime,
  CHECK (status <> 'resolved' OR (freelancer_share_cents IS NOT NULL
         AND client_refund_cents IS NOT NULL AND platform_cut_cents IS NOT NULL)),
  UNIQUE (project_id),
  CHECK (freelancer_share_cents >= 0 AND client_refund_cents >= 0 AND platform_cut_cents >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX tickets_queue_idx ON tickets (status, resolve_by)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE tickets');
    }
};
