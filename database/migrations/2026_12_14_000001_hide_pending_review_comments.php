<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pending = DB::table('audit_logs as reports')
            ->leftJoin('moderation_decisions as decisions', 'decisions.audit_log_id', '=', 'reports.id')
            ->where('reports.action', 'review.reported')->whereNull('decisions.audit_log_id')
            ->whereNotExists(fn ($query) => $query->from('audit_logs as newer')
                ->whereColumn('newer.entity_id', 'reports.entity_id')->whereColumn('newer.id', '>', 'reports.id')
                ->where('newer.action', 'review.reported'))
            ->select('reports.entity_id');

        DB::table('reviews')->whereNull('comment_hidden_at')->whereIn('id', $pending)
            ->update(['comment_hidden_at' => now()]);
    }

    public function down(): void
    {
        // Only a moderation decision should republish a reported comment.
    }
};
