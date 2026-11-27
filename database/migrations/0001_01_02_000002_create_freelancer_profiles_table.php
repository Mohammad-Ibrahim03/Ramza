<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE freelancer_profiles (
  user_id char(36) PRIMARY KEY,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  kind             ENUM('student','graduate') NOT NULL,
  headline         text,
  bio              text,
  city             text,
  university       text,
  skills           json NOT NULL DEFAULT ('[]'),
  cv_url           text,
  portfolio_layout ENUM('mosaic','grid','story','reel') NOT NULL DEFAULT 'mosaic',
  is_verified      boolean NOT NULL DEFAULT false,
  verified_at      datetime,
  points           integer NOT NULL DEFAULT 0 CHECK (points >= 0),
  rank             ENUM('bronze','silver','gold','platinum') NOT NULL DEFAULT 'bronze',
  rating_avg       numeric(3,2) NOT NULL DEFAULT 0,
  rating_count     integer NOT NULL DEFAULT 0,
  search_embedding json
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE freelancer_profiles');
    }
};
