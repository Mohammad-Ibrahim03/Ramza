<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER freelancer_service_insert BEFORE INSERT ON freelancer_services FOR EACH ROW
BEGIN
    IF NEW.price_from_cents < (SELECT min_price_cents FROM services WHERE id = NEW.service_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Price below service minimum';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER freelancer_service_insert');
    }
};
