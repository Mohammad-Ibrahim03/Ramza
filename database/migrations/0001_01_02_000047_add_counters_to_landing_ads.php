<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('landing_ads', function (Blueprint $table) {
            $table->unsignedBigInteger('impression_count')->default(0);
            $table->unsignedBigInteger('click_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('landing_ads', fn (Blueprint $table) => $table->dropColumn(['impression_count', 'click_count']));
    }
};
