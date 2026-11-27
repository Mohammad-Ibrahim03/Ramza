<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->json('completed_requirements')->nullable();
            $table->index(['freelancer_id', 'deadline_at'], 'projects_calendar_idx');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('projects_calendar_idx');
            $table->dropColumn('completed_requirements');
        });
    }
};
