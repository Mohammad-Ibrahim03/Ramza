<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER points_apply AFTER INSERT ON points_ledger FOR EACH ROW
BEGIN
    UPDATE freelancer_profiles
    SET rank = CASE WHEN GREATEST(points + NEW.delta, 0) >= 3000 THEN 'platinum'
                    WHEN GREATEST(points + NEW.delta, 0) >= 1500 THEN 'gold'
                    WHEN GREATEST(points + NEW.delta, 0) >= 500 THEN 'silver'
                    ELSE 'bronze' END,
        points = GREATEST(points + NEW.delta, 0)
    WHERE user_id = NEW.freelancer_id;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER points_apply');
    }
};
