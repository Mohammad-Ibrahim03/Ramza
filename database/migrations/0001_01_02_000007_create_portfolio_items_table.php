<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE portfolio_items (
  id            char(36) PRIMARY KEY,
  freelancer_id char(36) NOT NULL,
  FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id) ON DELETE CASCADE,
  service_id integer,
  FOREIGN KEY (service_id) REFERENCES services(id),
  project_id    char(36),
  title         text NOT NULL,
  description   text,
  media_kind ENUM('image','video_embed','link') NOT NULL,
  media_url     text NOT NULL,
  cover_url     text,
  position      integer NOT NULL DEFAULT 0,
  is_public     boolean NOT NULL DEFAULT true,
  created_at    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        DB::unprepared(<<<'SQL'
CREATE INDEX portfolio_owner_idx ON portfolio_items (freelancer_id, position)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE portfolio_items');
    }
};
