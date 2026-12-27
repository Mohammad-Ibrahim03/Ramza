<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->enum('ticket_side', ['client', 'freelancer'])->nullable();
            $table->index(['ticket_id', 'ticket_side', 'id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Removing ticket_side would expose private replies in shared history.');
    }
};
