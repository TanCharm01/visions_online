<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Some Postgres hosts (Neon, Supabase) can publish every table in "public" through a web API.
 * Row level security with no policies shuts that door, while the app, which owns the tables,
 * is unaffected. Postgres only.
 * A migration that adds a table later must do the same for it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setRowSecurity('enable');
    }

    public function down(): void
    {
        $this->setRowSecurity('disable');
    }

    private function setRowSecurity(string $action): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (DB::select('select quote_ident(schemaname) || \'.\' || quote_ident(tablename) as name from pg_tables where schemaname = current_schema()') as $table) {
            DB::statement("alter table {$table->name} {$action} row level security");
        }
    }
};
