<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Filament's topbar notification bell queries "data"->>'format' = 'filament'.
 * The column was created as text: SQLite tolerates the JSON operator, but
 * PostgreSQL does not (operator does not exist: text ->> unknown), so every
 * authenticated admin page returned 500 in production while the login page
 * (no topbar bell) worked. Convert the column to jsonb on Postgres.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications') || DB::getDriverName() !== 'pgsql') {
            return;
        }

        $type = DB::selectOne(
            "select data_type from information_schema.columns where table_name = 'notifications' and column_name = 'data'"
        )?->data_type;

        if ($type === 'jsonb' || $type === 'json') {
            return;
        }

        DB::statement(
            "ALTER TABLE notifications ALTER COLUMN data TYPE jsonb ".
            "USING (CASE WHEN data ~ '^\\s*[\\{\\[]' THEN data::jsonb ELSE '{}'::jsonb END)"
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('notifications') || DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE text USING data::text');
    }
};
