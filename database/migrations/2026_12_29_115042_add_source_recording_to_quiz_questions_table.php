<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const QUIZ_TITLES = ['Find the Key #1', 'Find the Key #2'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            // The original recording a Find the Key clip was made from. Every
            // transposition of one recording shares this value, so an attempt
            // can limit how often the same recording is heard.
            $table->string('source_recording')->nullable()->after('sound');
        });

        $quizIds = DB::table('quizzes')->whereIn('title', self::QUIZ_TITLES)->pluck('id');

        // Uploading or removing a clip used to overwrite the attempt length
        // with the size of the whole pool.
        DB::table('quizzes')->whereIn('id', $quizIds)->where('question_count', '>', 25)->update(['question_count' => 25]);

        // The imported files are named <recording>_<key>_major, for example
        // ensemble_01_Db_major.wav. A row is only mapped when the key in its
        // file name agrees with its answer; anything else stays null and is
        // listed by `php artisan quiz:audit-key-recordings`.
        $idsByRecording = [];
        DB::table('quiz_questions')
            ->whereIn('quiz_id', $quizIds)
            ->whereNotNull('audio_path')
            ->orderBy('id')
            ->select(['id', 'answer', 'audio_path'])
            ->each(function (object $question) use (&$idsByRecording) {
                $matched = preg_match('/^(.+)_([A-G][b#]?)_major$/', pathinfo($question->audio_path, PATHINFO_FILENAME), $parts);

                if ($matched && in_array($parts[2], explode('/', $question->answer), true)) {
                    $idsByRecording[strtolower($parts[1])][] = $question->id;
                }
            });

        foreach ($idsByRecording as $recording => $ids) {
            DB::table('quiz_questions')->whereIn('id', $ids)->update(['source_recording' => $recording]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropColumn('source_recording');
        });
    }
};
