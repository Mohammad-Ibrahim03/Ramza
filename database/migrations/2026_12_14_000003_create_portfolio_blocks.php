<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portfolio_blocks', function (Blueprint $table) {
            $table->collation = 'utf8mb4_unicode_ci';
            $table->uuid('id')->primary();
            $table->foreignUuid('portfolio_item_id')->constrained('portfolio_items')->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('storage_path')->nullable();
            $table->text('content')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['portfolio_item_id','deleted_at','position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_blocks');
    }
};
