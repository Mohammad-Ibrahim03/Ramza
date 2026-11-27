<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('landing_ads', function (Blueprint $table) {
            $table->id();
            $table->string('title', 140);
            $table->string('sponsor_name', 120);
            $table->string('category', 70);
            $table->string('image_path')->nullable();
            $table->string('target_url', 2048);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_ads');
    }
};
