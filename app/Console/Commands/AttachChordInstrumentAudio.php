<?php

namespace App\Console\Commands;

use App\Models\Quiz;
use App\Support\NoteSample;
use App\Support\QuizCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Attaches the twelve note-bank instruments to the chord lessons that only
 * ever received the original fifteen sounds. Each new row reuses the
 * question's Piano path with the instrument's folder swapped in, so the live
 * mixer rebuilds the identical chord (key, quality, inversion, voicing and
 * extensions all come from that filename) from the instrument's own note
 * bank. A row is only written when every note of that chord exists in the
 * instrument's recorded range: QuizController draws a sound's questions only
 * from rows it has, so an instrument never reaches a chord it cannot play.
 */
class AttachChordInstrumentAudio extends Command
{
    protected $signature = 'audio:attach-chord-instruments {--apply : Write the rows; otherwise report only}';

    protected $description = 'Attach the newer instruments to chord lessons whose question audio only covers the original sounds';

    /**
     * The lessons that never had these instruments attached.
     *
     * @var array<string, list<string>>
     */
    public const LESSONS = [
        'Basic Triads' => ['Basic Triads · Level 2', 'Basic Triads · Level 4', 'Basic Triads · Level 6', 'Basic Triads · Level 8'],
        'Add 9' => ['Add 9 · Level 2', 'Add 9 · Level 4', 'Add 9 · Level 6', 'Add 9 · Level 8'],
        '7th Degree Chords' => ['7th Degree Chords · Level 2', '7th Degree Chords · Level 4', '7th Degree Chords · Level 6', '7th Degree Chords · Level 8'],
        '9th Degree Chords' => ['9th Degree Chords · Level 2', '9th Degree Chords · Level 4', '9th Degree Chords · Level 6'],
        '11th Degree Chords' => ['11th Degree Chords · Level 2', '11th Degree Chords · Level 4', '11th Degree Chords · Level 6'],
        '13th Degree Chords' => ['13th Degree Chords · Level 2', '13th Degree Chords · Level 4', '13th Degree Chords · Level 6'],
        'Secondary 7th Chords' => ['Secondary 7th Chords · Level 2', 'Secondary 7th Chords · Level 4', 'Secondary 7th Chords · Level 6', 'Secondary 7th Chords · Level 8', 'General'],
        'Secondary 9th Chords' => ['Secondary 9th Chords · Level 2', 'Secondary 9th Chords · Level 4', 'Secondary 9th Chords · Level 6', 'General'],
        // General mixes Secondary 11th voicings with Level 6 voicings from 11th
        // Degree Chords; NoteSample::resolve() routes each path by its own prefix.
        'Secondary 11th Chords' => ['Secondary 11th Chords · Level 2', 'Secondary 11th Chords · Level 4', 'Secondary 11th Chords · Level 6', 'General'],
        'Chord Tone Recognition' => ['Chord Tone Recognition #1', 'Chord Tone Recognition #2', 'Chord Tone Recognition #3', 'Chord Tone Recognition #4', 'Chord Tone Recognition #5', 'Chord Tone Recognition #6'],
    ];

    /** @var list<string> */
    public const INSTRUMENTS = [
        'Upright Piano', 'Electric Guitar', 'Harpejji', 'Trumpet', 'Tropar Choir', 'Ensemble Choir',
        'Sustained Choir', 'Steel Drum', 'Flute', 'Clarinet', 'Oboe', 'Bassoon',
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $attached = 0;
        $outOfRange = 0;

        foreach (self::lessons() as $quiz) {
            [$rows, $skipped] = $this->rowsFor($quiz);
            if ($apply) {
                foreach (array_chunk($rows, 1000) as $chunk) {
                    DB::table('quiz_question_audio')->insertOrIgnore($chunk);
                }
            }
            $attached += count($rows);
            $outOfRange += $skipped;
            $this->line("{$quiz->category} | {$quiz->title}: ".count($rows)." rows, {$skipped} out of range");
        }

        $this->info(($apply ? 'Attached ' : 'Would attach ')."{$attached} rows; left {$outOfRange} out-of-range combinations unattached.");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, Quiz>
     */
    public static function lessons(): Collection
    {
        return Quiz::query()
            ->where(function ($query) {
                foreach (self::LESSONS as $category => $titles) {
                    $query->orWhere(fn ($lesson) => $lesson->where('category', $category)->whereIn('title', $titles));
                }
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{0: list<array{quiz_question_id: int, sound: string, audio_path: string, created_at: Carbon, updated_at: Carbon}>, 1: int}
     */
    private function rowsFor(Quiz $quiz): array
    {
        $rows = [];
        $skipped = 0;
        $now = now();

        // Plain rows rather than models: the largest lessons carry tens of
        // thousands of audio rows, and only three columns are needed here.
        $soundsByQuestion = DB::table('quiz_question_audio')
            ->join('quiz_questions', 'quiz_questions.id', '=', 'quiz_question_audio.quiz_question_id')
            ->where('quiz_questions.quiz_id', $quiz->id)
            ->get(['quiz_question_audio.quiz_question_id', 'quiz_question_audio.sound', 'quiz_question_audio.audio_path'])
            ->groupBy('quiz_question_id');

        foreach ($soundsByQuestion as $questionId => $variants) {
            $pianoPath = $variants->firstWhere('sound', 'Piano')?->audio_path;
            if (! $pianoPath || substr_count($pianoPath, '/piano/') !== 1) {
                continue;
            }
            $existing = $variants->pluck('sound')->all();

            foreach (self::INSTRUMENTS as $sound) {
                if (in_array($sound, $existing, true)) {
                    continue;
                }
                $slug = QuizCatalog::SOUND_SLUGS[$sound];
                $path = str_replace('/piano/', "/{$slug}/", $pianoPath);
                if (! self::isPlayable($path, $slug)) {
                    $skipped++;

                    continue;
                }
                $rows[] = ['quiz_question_id' => (int) $questionId, 'sound' => $sound, 'audio_path' => $path, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        return [$rows, $skipped];
    }

    /**
     * Same check audio:rebuild-reference-pools uses: the path resolves to this
     * instrument's own notes and every one of them is a recorded sample.
     */
    private static function isPlayable(string $path, string $slug): bool
    {
        $notes = NoteSample::resolve($path);

        return $notes !== null && collect($notes)->every(
            fn (array $note): bool => $note['slug'] === $slug && NoteSample::sampleExists(NoteSample::path($slug, $note['degree'], $note['octave']))
        );
    }
}
