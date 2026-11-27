<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE plans (
  id           int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code         varchar(255) NOT NULL UNIQUE,
  audience     ENUM('freelancer','company') NOT NULL,
  name         text NOT NULL,
  price_cents  integer NOT NULL CHECK (price_cents >= 0),
  boost_weight integer NOT NULL DEFAULT 0,
  gives_badge  boolean NOT NULL DEFAULT false,
  features     json NOT NULL DEFAULT ('{}'),
  currency char(3) NOT NULL DEFAULT 'USD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE plans');
    }
};
