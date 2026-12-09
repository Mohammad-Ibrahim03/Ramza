<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'quality_rating', 'brief_alignment_rating', 'communication_rating',
        'on_time_delivery_rating', 'feedback_handling_rating',
    ];

    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->unsignedTinyInteger($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn(self::COLUMNS));
    }
};
