<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE reviews (
  id          char(36) PRIMARY KEY,
  project_id char(36) NOT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  reviewer_id char(36) NOT NULL,
  FOREIGN KEY (reviewer_id) REFERENCES users(id),
  reviewee_id char(36) NOT NULL,
  FOREIGN KEY (reviewee_id) REFERENCES users(id),
  rating      smallint NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment     text,
  created_at  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (project_id, reviewer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE reviews');
    }
};
