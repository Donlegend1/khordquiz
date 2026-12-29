<?php

use App\Console\Commands\AttachChordInstrumentAudio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Forty chord lessons only ever had the original fifteen sounds attached, so
 * Upright Piano, Electric Guitar, Harpejji, Trumpet, the three choirs, Steel
 * Drum, Flute, Clarinet, Oboe and Bassoon never reached their sound menus.
 * The rows are live-mixed from note banks already on the public disk, so
 * which chords each instrument can play is only known where those files are:
 * if this runs on a server without them, run the command again there with
 * `php artisan audio:attach-chord-instruments --apply` (it skips existing rows).
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('audio:attach-chord-instruments', ['--apply' => true]);
    }

    /**
     * None of these lessons had any of these instruments before, so every such
     * row on them came from this migration.
     */
    public function down(): void
    {
        $questionIds = DB::table('quiz_questions')
            ->whereIn('quiz_id', AttachChordInstrumentAudio::lessons()->pluck('id'))
            ->pluck('id');

        foreach ($questionIds->chunk(1000) as $chunk) {
            DB::table('quiz_question_audio')
                ->whereIn('quiz_question_id', $chunk)
                ->whereIn('sound', AttachChordInstrumentAudio::INSTRUMENTS)
                ->delete();
        }
    }
};
