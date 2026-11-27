<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE projects (
  id                 char(36) PRIMARY KEY,
  proposal_id char(36) NOT NULL UNIQUE,
  FOREIGN KEY (proposal_id) REFERENCES proposals(id),
  client_id char(36) NOT NULL,
  FOREIGN KEY (client_id) REFERENCES users(id),
  freelancer_id char(36) NOT NULL,
  FOREIGN KEY (freelancer_id) REFERENCES users(id),
  status             ENUM('awaiting_deposit','in_progress','delivered', 'awaiting_final_payment','released','completed','disputed','cancelled') NOT NULL DEFAULT 'awaiting_deposit',
  deadline_at        datetime NOT NULL,
  deposit_paid_at    datetime,
  delivered_at       datetime,
  final_paid_at      datetime,
  released_at        datetime,
  objection_ends_at  datetime,
  completed_at       datetime
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX projects_status_idx ON projects (status)
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX projects_freelancer_idx ON projects (freelancer_id, status)
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX projects_client_idx ON projects (client_id, status)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE projects');
    }
};
