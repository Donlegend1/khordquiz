<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When a table is renamed in MySQL (e.g. quiz_questions → quiz_questions_old
 * while swapping in a fresh import), every foreign key pointing at it follows
 * the rename. Production ended up with quiz_attempt_answers (and possibly
 * other tables) still referencing quiz_questions_old, so saving an answer for
 * a current question fails with SQLSTATE 1452.
 *
 * This finds every foreign key whose referenced table ends in "_old" while
 * the original table still exists, removes rows that no longer have a parent
 * (what ON DELETE CASCADE would have done), and points the key back at the
 * live table. It does nothing where no such key exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->keysOnOldTables() as $key) {
            $liveTable = substr($key->referenced_table, 0, -strlen('_old'));

            if (! Schema::hasTable($liveTable)) {
                continue;
            }

            DB::statement(sprintf(
                'ALTER TABLE `%s` DROP FOREIGN KEY `%s`',
                $key->table_name,
                $key->constraint_name,
            ));

            DB::table($key->table_name)
                ->whereNotNull($key->column_name)
                ->whereNotIn($key->column_name, DB::table($liveTable)->select($key->referenced_column))
                ->delete();

            DB::statement(sprintf(
                'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`%s`) ON DELETE %s ON UPDATE %s',
                $key->table_name,
                $key->constraint_name,
                $key->column_name,
                $liveTable,
                $key->referenced_column,
                $key->delete_rule,
                $key->update_rule,
            ));
        }
    }

    public function down(): void
    {
        //
    }

    /**
     * @return array<int, object{table_name: string, constraint_name: string, column_name: string, referenced_table: string, referenced_column: string, delete_rule: string, update_rule: string}>
     */
    private function keysOnOldTables(): array
    {
        return DB::select(<<<'SQL'
            SELECT k.TABLE_NAME AS table_name,
                   k.CONSTRAINT_NAME AS constraint_name,
                   k.COLUMN_NAME AS column_name,
                   k.REFERENCED_TABLE_NAME AS referenced_table,
                   k.REFERENCED_COLUMN_NAME AS referenced_column,
                   r.DELETE_RULE AS delete_rule,
                   r.UPDATE_RULE AS update_rule
            FROM information_schema.KEY_COLUMN_USAGE k
            JOIN information_schema.REFERENTIAL_CONSTRAINTS r
              ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
             AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             AND r.TABLE_NAME = k.TABLE_NAME
            WHERE k.TABLE_SCHEMA = DATABASE()
              AND k.REFERENCED_TABLE_NAME LIKE '%\_old'
              AND k.TABLE_NAME NOT LIKE '%\_old'
            SQL);
    }
};
