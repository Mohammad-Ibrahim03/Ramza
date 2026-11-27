<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE messages (
  id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  conversation_id char(36),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  ticket_id       char(36),
  sender_id char(36) NOT NULL,
  FOREIGN KEY (sender_id) REFERENCES users(id),
  body            text NOT NULL,
  attachments     json NOT NULL DEFAULT ('[]'),
  created_at      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (((conversation_id IS NOT NULL) + (ticket_id IS NOT NULL)) = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX messages_conv_idx   ON messages (conversation_id, created_at)
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX messages_ticket_idx ON messages (ticket_id, created_at)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE messages');
    }
};
