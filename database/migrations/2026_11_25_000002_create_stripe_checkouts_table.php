<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_checkouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('project_id')->nullable()->constrained('projects');
            $table->integer('plan_id')->nullable();
            $table->foreign('plan_id')->references('id')->on('plans');
            $table->string('active_scope', 100)->nullable()->unique();
            $table->string('kind', 20);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3);
            $table->string('label');
            $table->string('stripe_session_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_checkouts');
    }
};
