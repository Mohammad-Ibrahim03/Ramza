<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('member_slug', 64)->nullable()->unique();
            $table->json('member_details')->nullable();
            $table->unsignedBigInteger('member_views')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['member_slug']);
            $table->dropColumn(['member_slug','member_details','member_views']);
        });
    }
};
