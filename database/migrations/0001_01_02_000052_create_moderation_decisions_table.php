<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('moderation_decisions', function (Blueprint $table) {
            $table->foreignId('audit_log_id')->primary()->constrained('audit_logs');
            $table->foreignUuid('moderator_id')->constrained('users');
            $table->string('decision', 32);
            $table->text('note')->nullable();
            $table->timestamp('decided_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_decisions');
    }
};
