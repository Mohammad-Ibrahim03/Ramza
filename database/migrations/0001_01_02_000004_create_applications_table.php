<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE applications (
  id              char(36) PRIMARY KEY,
  applicant_email varchar(255) NOT NULL,
  applicant_name  text NOT NULL,
  user_id char(36),
  FOREIGN KEY (user_id) REFERENCES users(id),
  kind            ENUM('student','graduate') NOT NULL,
  cv_url          text,
  portfolio_url   text,
  documents       json NOT NULL DEFAULT ('[]'),
  ai_result       json,
  status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  submitted_at    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  due_at          datetime NOT NULL DEFAULT (CURRENT_TIMESTAMP + INTERVAL 48 HOUR),
  decided_at      datetime,
  decided_by char(36),
  FOREIGN KEY (decided_by) REFERENCES users(id),
  reject_reason   text,
  barred_until    datetime,
  CHECK (kind <> 'student' OR cv_url IS NOT NULL),
  CHECK (kind <> 'graduate' OR JSON_LENGTH(documents) > 0),
  pending_email varchar(255) GENERATED ALWAYS AS (CASE WHEN status = 'pending' THEN applicant_email END) STORED UNIQUE,
  CHECK (kind <> 'student' OR portfolio_url IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX applications_queue_idx ON applications (status, due_at)
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX applications_email_idx ON applications (applicant_email, barred_until)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE applications');
    }
};
