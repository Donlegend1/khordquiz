<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables whose quiz_question_id must point at quiz_questions.
     *
     * @var list<string>
     */
    private array $tables = ['quiz_attempt_answers', 'quiz_question_audio'];

    /**
     * Run the migrations.
     *
     * Production's quiz_questions table was once renamed to quiz_questions_old and a
     * fresh one imported. MySQL carries foreign keys along with a rename, so these keys
     * kept pointing at quiz_questions_old and every new answer failed its constraint.
     * Each key is rebuilt against quiz_questions; rows for questions that no longer
     * exist there are dropped first, since the key can't be added while they remain.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'quiz_question_id')) {
                continue;
            }

            $foreignKey = collect(Schema::getForeignKeys($table))
                ->first(fn (array $key) => $key['columns'] === ['quiz_question_id']);

            if ($foreignKey && $foreignKey['foreign_table'] === 'quiz_questions') {
                continue;
            }

            if ($foreignKey) {
                Schema::table($table, function (Blueprint $blueprint) use ($foreignKey) {
                    $blueprint->dropForeign($foreignKey['name']);
                });
            }

            DB::table($table)
                ->whereNotIn('quiz_question_id', DB::table('quiz_questions')->select('id'))
                ->delete();

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreign('quiz_question_id')->references('id')->on('quiz_questions')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The broken keys pointed at a leftover table; there is nothing to restore.
    }
};
