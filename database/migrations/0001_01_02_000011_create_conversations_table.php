<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE conversations (
  id              char(36) PRIMARY KEY,
  client_id char(36) NOT NULL,
  FOREIGN KEY (client_id) REFERENCES users(id),
  freelancer_id char(36) NOT NULL,
  FOREIGN KEY (freelancer_id) REFERENCES users(id),
  brief_id char(36),
  FOREIGN KEY (brief_id) REFERENCES briefs(id),
  last_message_at datetime,
  created_at      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (client_id, freelancer_id, brief_id),
  brief_key char(36) GENERATED ALWAYS AS (COALESCE(brief_id, '')) STORED,
  UNIQUE (client_id, freelancer_id, brief_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE conversations');
    }
};
