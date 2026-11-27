<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER invoice_snapshot_delete BEFORE DELETE ON invoices FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Issued invoices are immutable';
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER invoice_snapshot_delete');
    }
};
