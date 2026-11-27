<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE audit_logs (
  id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id char(36),
  FOREIGN KEY (actor_id) REFERENCES users(id),
  action     text NOT NULL,
  entity     varchar(191) NOT NULL,
  entity_id  varchar(191) NOT NULL,
  details    json NOT NULL DEFAULT ('{}'),
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX audit_entity_idx ON audit_logs (entity, entity_id)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE audit_logs');
    }
};
