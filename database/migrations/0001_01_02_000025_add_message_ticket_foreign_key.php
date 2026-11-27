<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE messages ADD CONSTRAINT messages_ticket_fk FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE messages DROP FOREIGN KEY messages_ticket_fk');
    }
};
