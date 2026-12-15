<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_links', function (Blueprint $table) {
            $table->string('slug', 80)->primary();
            $table->char('user_id', 36)->collation('utf8mb4_unicode_ci');
            $table->foreign('user_id')->references('user_id')->on('freelancer_profiles')->cascadeOnDelete();
        });
        DB::table('profile_links')->insertUsing(['slug', 'user_id'],
            DB::table('freelancer_profiles')->whereNotNull('profile_slug')->select('profile_slug', 'user_id'));
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_links');
    }
};
