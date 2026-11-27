<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['services', 'plans'] as $table) {
            Schema::table($table, fn (Blueprint $columns) => $columns->softDeletes());
        }
    }

    public function down(): void
    {
        foreach (['services', 'plans'] as $table) {
            Schema::table($table, fn (Blueprint $columns) => $columns->dropSoftDeletes());
        }
    }
};
