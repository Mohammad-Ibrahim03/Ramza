<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER application_reapply_guard BEFORE INSERT ON applications FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM applications WHERE applicant_email = NEW.applicant_email AND barred_until > CURRENT_TIMESTAMP) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Applicant is within the reapplication waiting period';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER application_reapply_guard');
    }
};
