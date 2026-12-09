<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE payments MODIFY kind ENUM('deposit','final','payout','refund','commission','tip') NOT NULL");
    }

    public function down(): void
    {
        if (DB::table('payments')->where('kind', 'tip')->exists()) {
            throw new RuntimeException('Payment history contains tips. Preserve those records before rolling back this migration.');
        }

        DB::statement("ALTER TABLE payments MODIFY kind ENUM('deposit','final','payout','refund','commission') NOT NULL");
    }
};
