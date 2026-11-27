<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE freelancer_services (
  freelancer_id char(36)    NOT NULL,
  FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles(user_id) ON DELETE CASCADE,
  service_id integer NOT NULL,
  FOREIGN KEY (service_id) REFERENCES services(id),
  price_from_cents integer NOT NULL,
  PRIMARY KEY (freelancer_id, service_id),
  currency char(3) NOT NULL DEFAULT 'USD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE freelancer_services');
    }
};
