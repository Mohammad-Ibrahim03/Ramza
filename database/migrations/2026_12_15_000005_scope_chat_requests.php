<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('brief_scope', 36)->nullable();
            $table->index(['conversation_id', 'brief_scope', 'sender_id', 'id'], 'chat_scope_recent');
        });
        Schema::table('proposals', function (Blueprint $table) {
            $table->uuid('parent_proposal_id')->nullable();
            $table->foreign('parent_proposal_id')->references('id')->on('proposals')->nullOnDelete();
            $table->unsignedBigInteger('through_message_id')->nullable();
            $table->index(['conversation_id', 'parent_proposal_id', 'through_message_id'], 'proposal_scope_boundary');
        });
    }

    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropForeign(['parent_proposal_id']);
            $table->dropIndex('proposal_scope_boundary');
            $table->dropColumn(['parent_proposal_id', 'through_message_id']);
        });
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('chat_scope_recent');
            $table->dropColumn('brief_scope');
        });
    }
};
