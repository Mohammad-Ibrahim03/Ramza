<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE services (
  id                   int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category             text NOT NULL,
  name                 varchar(255) NOT NULL UNIQUE,
  min_price_cents      integer NOT NULL CHECK (min_price_cents > 0),
  pricing_rules        json NOT NULL DEFAULT ('{}'),
  is_active            boolean NOT NULL DEFAULT true,
  currency char(3) NOT NULL DEFAULT 'USD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE services');
    }
};
