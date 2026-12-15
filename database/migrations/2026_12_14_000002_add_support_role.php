<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','client','freelancer','support') NOT NULL");
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'support')->exists()) {
            throw new RuntimeException('Reassign support accounts before reverting this migration.');
        }
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','client','freelancer') NOT NULL");
    }
};
