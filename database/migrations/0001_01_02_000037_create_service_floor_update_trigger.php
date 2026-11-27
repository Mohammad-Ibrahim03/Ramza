<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER service_floor_update BEFORE UPDATE ON services FOR EACH ROW
BEGIN
    IF NEW.min_price_cents > OLD.min_price_cents AND EXISTS (
        SELECT 1 FROM freelancer_services WHERE service_id = OLD.id AND price_from_cents < NEW.min_price_cents
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Update existing offers before raising the service minimum';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER service_floor_update');
    }
};
