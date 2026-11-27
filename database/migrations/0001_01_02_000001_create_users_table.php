<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE users (
  id            char(36) PRIMARY KEY,
  email         varchar(255) NOT NULL UNIQUE,
  password_hash text   NOT NULL,
  role          ENUM('admin','client','freelancer') NOT NULL,
  full_name     text NOT NULL,
  country       char(2),
  locale        text NOT NULL DEFAULT 'en',
  is_active     boolean NOT NULL DEFAULT true,
  created_at    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at  datetime,
  email_verified_at datetime NULL,
  remember_token varchar(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE users');
    }
};
