<?php

use App\Services\RoleIntegrity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        RoleIntegrity::sign('key-check', 'client');
        if (!Schema::hasColumn('users', 'role_signature')) {
            Schema::table('users', fn (Blueprint $table) => $table->char('role_signature', 64)->nullable());
        }

        DB::table('users')->select('id', 'role')->whereNull('role_signature')->chunkById(250, function ($users) {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->where('role', $user->role)
                    ->whereNull('role_signature')->update(['role_signature' => RoleIntegrity::sign($user->id, $user->role)]);
            }
        });
        DB::statement('ALTER TABLE users MODIFY role_signature CHAR(64) NOT NULL');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER users_immutable_role BEFORE UPDATE ON users FOR EACH ROW
BEGIN
    IF NOT (BINARY OLD.id <=> BINARY NEW.id)
       OR NOT (OLD.role <=> NEW.role)
       OR NOT (BINARY OLD.role_signature <=> BINARY NEW.role_signature) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Protected account attributes';
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS users_immutable_role');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role_signature'));
    }
};
