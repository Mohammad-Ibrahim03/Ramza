<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['client_id', 'last_message_at', 'id'], 'conversations_client_inbox_idx');
            $table->index(['freelancer_id', 'last_message_at', 'id'], 'conversations_freelancer_inbox_idx');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_client_inbox_idx');
            $table->dropIndex('conversations_freelancer_inbox_idx');
        });
    }
};
