<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE portfolio_items ADD CONSTRAINT portfolio_items_project_fk FOREIGN KEY (project_id) REFERENCES projects(id)
SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE portfolio_items DROP FOREIGN KEY portfolio_items_project_fk');
    }
};
