<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RobinsonRyan\FourCorners\Support\TablePrefixer;

/**
 * Gives every package table's `id` the `uuidv7()` column default on installs
 * built before 0.3.0, where the create migrations declared the column without
 * one.
 *
 * Up to 0.3.0 the package minted its own keys in PHP on a `creating` hook, so a
 * uuid7 install ran happily with no default. 0.3.0 stops generating keys in PHP
 * entirely, which makes the column default the only thing left. Without this
 * migration the next insert on any of these tables fails with a not-null
 * violation.
 *
 * Only touches uuid-typed columns on PostgreSQL. An incrementing install is left
 * on its sequence.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (config('four_corners.id_type') !== 'uuid7' || DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (['document_types', 'rejection_reasons', 'document_annotations'] as $name) {
            $table = TablePrefixer::prefix($name);

            if (! Schema::hasTable($table) || $this->columnType($table, 'id') !== 'uuid') {
                continue;
            }

            // SET DEFAULT replaces whatever is there, so running this twice is
            // the same as running it once.
            DB::statement("alter table {$table} alter column id set default uuidv7()");
        }
    }

    /**
     * Deliberately empty. Dropping the default would leave every subsequent
     * insert with nothing to generate a key — the exact breakage this migration
     * exists to prevent. The create migrations' own `down()` drops the tables.
     */
    public function down(): void {}

    private function columnType(string $table, string $column): string
    {
        $type = DB::table('information_schema.columns')
            ->whereRaw('table_schema = current_schema()')
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->value('data_type');

        return is_string($type) ? $type : 'missing';
    }
};
