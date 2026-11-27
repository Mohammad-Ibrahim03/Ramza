<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER settled_payment_update BEFORE UPDATE ON payments FOR EACH ROW
BEGIN
    IF OLD.status = 'settled' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Settled payments are immutable';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER settled_payment_update');
    }
};
