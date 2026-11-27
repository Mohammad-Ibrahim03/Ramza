<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['reviewee_id', 'created_at', 'id'], 'reviews_recipient_page_idx');
            $table->index(['reviewee_id', 'rating', 'created_at', 'id'], 'reviews_recipient_rating_page_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_recipient_page_idx');
            $table->dropIndex('reviews_recipient_rating_page_idx');
        });
    }
};
