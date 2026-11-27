<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER applications_rejection BEFORE UPDATE ON applications FOR EACH ROW
BEGIN
    IF OLD.status = 'pending' AND NEW.status = 'rejected' THEN
        SET NEW.decided_at = COALESCE(NEW.decided_at, CURRENT_TIMESTAMP);
        SET NEW.barred_until = DATE_ADD(NEW.decided_at, INTERVAL 60 DAY);
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER applications_rejection');
    }
};
