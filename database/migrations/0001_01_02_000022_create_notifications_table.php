<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE notifications (
  id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id char(36) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  type       text NOT NULL,
  payload    json NOT NULL DEFAULT ('{}'),
  read_at    datetime,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX notifications_user_idx ON notifications (user_id, read_at, created_at)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE notifications');
    }
};
