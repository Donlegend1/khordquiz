<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KeyRecordingVarietyTest extends TestCase
{
    use RefreshDatabase;

    private const KEYS = ['C' => 'C', 'Db' => 'C#/Db', 'D' => 'D', 'Eb' => 'D#/Eb'];

    private function keyQuiz(string $title = 'Find the Key #1'): Quiz
    {
        return Quiz::factory()->create(['category' => 'Relative Pitch', 'title' => $title, 'question_count' => 25]);
    }

    /** Adds $count originals, each transposed to every key in KEYS. */
    private function addRecordings(Quiz $quiz, string $sound, int $count, ?string $prefix = null): void
    {
        $prefix ??= strtolower(str_replace(' ', '', $sound));
        $position = (int) $quiz->questions()->max('position');

        foreach (range(1, $count) as $number) {
            foreach (self::KEYS as $key => $answer) {
                $quiz->questions()->create([
                    'position' => ++$position,
                    'prompt' => 'Find the key.',
                    'choices' => array_values(self::KEYS),
                    'answer' => $answer,
                    'audio_path' => "find-the-key/{$sound}/{$prefix}_{$number}_{$key}_major.wav",
                    'sound' => $sound,
                    'source_recording' => "{$prefix}_{$number}",
                ]);
            }
        }
    }

    private function start(User $user, Quiz $quiz, ?string $sound = null): QuizAttempt
    {
        $this->actingAs($user)
            ->post(route('quiz.start', $quiz), array_filter(['sound' => $sound]))
            ->assertRedirect(route('quiz.play', $quiz));

        return QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->firstOrFail();
    }

    /**
     * @param  list<int>  $sequence
     * @return Collection<int, QuizQuestion>
     */
    private function questionsIn(array $sequence): Collection
    {
        $questions = QuizQuestion::findMany($sequence)->keyBy('id');

        return collect($sequence)->map(fn (int $id) => $questions[$id]);
    }

    /** @param  Collection<int, QuizQuestion>  $questions */
    private function assertFollowsRepeatRules(Collection $questions): void
    {
        $sources = $questions->pluck('source_recording');

        $this->assertLessThanOrEqual(3, $sources->countBy()->max());
        foreach ($sources->sliding(2) as $pair) {
            $this->assertNotSame($pair->first(), $pair->last(), 'The same recording played twice in a row.');
        }
        foreach ($questions->groupBy('source_recording') as $plays) {
            $this->assertCount($plays->count(), $plays->unique('answer'), 'A repeat reused a key that was already heard.');
        }
    }

    /** @return array<string, array{string, int, array<int, int>}> */
    public static function pools(): array
    {
        $cases = [];
        foreach (['Find the Key #1', 'Find the Key #2'] as $title) {
            $cases["{$title}, 12 originals"] = [$title, 12, [2 => 11, 3 => 1]];
            $cases["{$title}, 13 originals"] = [$title, 13, [1 => 1, 2 => 12]];
            $cases["{$title}, 14 originals"] = [$title, 14, [1 => 3, 2 => 11]];
            $cases["{$title}, 25 originals"] = [$title, 25, [1 => 25]];
            $cases["{$title}, 30 originals"] = [$title, 30, [1 => 25]];
        }

        return $cases;
    }

    /** @param  array<int, int>  $expected  number of plays => number of recordings played that often */
    #[DataProvider('pools')]
    public function test_repeats_are_spread_evenly_over_the_original_recordings(string $title, int $originals, array $expected): void
    {
        $quiz = $this->keyQuiz($title);
        $this->addRecordings($quiz, 'Ensemble', $originals);
        $this->addRecordings($quiz, 'Full Song', 2);

        // Shuffled, so one lucky draw proves little.
        foreach (range(1, 8) as $run) {
            $attempt = $this->start(User::factory()->subscribed()->create(), $quiz, 'Ensemble');
            $questions = $this->questionsIn($attempt->question_sequence);

            $this->assertCount(25, $questions);
            $this->assertSame(['Ensemble'], $questions->pluck('sound')->unique()->all());
            $this->assertSame($expected, $questions->countBy('source_recording')->countBy()->sortKeys()->all());
            $this->assertFollowsRepeatRules($questions);
        }

        if ($title === 'Find the Key #2') {
            $this->assertCount(25, $attempt->reference_note_sequence);
        } else {
            $this->assertNull($attempt->reference_note_sequence);
        }
    }

    public function test_all_counts_a_recording_shared_by_two_categories_once(): void
    {
        $quiz = $this->keyQuiz();
        $this->addRecordings($quiz, 'Ensemble', 12, 'shared');
        $this->addRecordings($quiz, 'Full Song', 12, 'shared');

        $questions = $this->questionsIn($this->start(User::factory()->subscribed()->create(), $quiz, 'All')->question_sequence);

        $this->assertSame([2 => 11, 3 => 1], $questions->countBy('source_recording')->countBy()->sortKeys()->all());
        $this->assertFollowsRepeatRules($questions);
    }

    public function test_a_new_attempt_draws_a_new_sequence(): void
    {
        $quiz = $this->keyQuiz();
        $this->addRecordings($quiz, 'Ensemble', 12);
        $user = User::factory()->subscribed()->create();
        $attempt = $this->start($user, $quiz, 'Ensemble');
        $first = $attempt->question_sequence;
        $attempt->update(['status' => QuizAttempt::STATUS_COMPLETED, 'completed_at' => now()]);

        $this->assertNotSame($first, $this->start($user, $quiz, 'Ensemble')->question_sequence);
    }

    public function test_resuming_keeps_the_saved_sequence_and_progress(): void
    {
        $quiz = $this->keyQuiz('Find the Key #2');
        $this->addRecordings($quiz, 'Ensemble', 12);
        $this->addRecordings($quiz, 'Full Song', 12);
        $user = User::factory()->subscribed()->create();
        $attempt = $this->start($user, $quiz, 'Ensemble');
        $attempt->update(['stopped_at_question' => 9, 'correct_answers' => 5]);

        // The quiz page has to offer the saved type, not its usual "All".
        $this->get(route('quiz.category', ['category' => 'relative-pitch', 'quiz' => $quiz->slug]))
            ->assertInertia(fn ($page) => $page->where('quizzes', fn ($quizzes) => collect($quizzes)->firstWhere('slug', $quiz->slug)['resumeSound'] === 'Ensemble'));

        foreach (['Ensemble', null] as $sound) {
            $resumed = $this->start($user, $quiz, $sound);
            $this->assertSame($attempt->question_sequence, $resumed->question_sequence);
            $this->assertSame($attempt->reference_note_sequence, $resumed->reference_note_sequence);
            $this->assertSame('Ensemble', $resumed->sound);
            $this->assertSame(9, $resumed->stopped_at_question);
            $this->assertSame(5, $resumed->correct_answers);
        }
    }

    public function test_switching_type_mid_attempt_counts_the_recordings_already_heard(): void
    {
        $quiz = $this->keyQuiz();
        $this->addRecordings($quiz, 'Ensemble', 12);
        $user = User::factory()->subscribed()->create();

        foreach (range(2, 25) as $position) {
            $attempt = QuizAttempt::where('quiz_id', $quiz->id)->first() ?? $this->start($user, $quiz, 'Ensemble');
            $attempt->update(['stopped_at_question' => $position]);
            $answered = array_slice($attempt->question_sequence, 0, $position - 1);

            $sequence = $this->start($user, $quiz, $attempt->sound === 'All' ? 'Ensemble' : 'All')->question_sequence;

            $this->assertCount(25, $sequence);
            $this->assertSame($answered, array_slice($sequence, 0, $position - 1));
            $this->assertFollowsRepeatRules($this->questionsIn($sequence));
        }
    }

    public function test_a_pool_too_small_for_the_limit_is_refused_and_keeps_the_finished_attempt(): void
    {
        $quiz = $this->keyQuiz();
        $this->addRecordings($quiz, 'Ensemble', 8);
        $user = User::factory()->subscribed()->create();
        $attempt = QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'status' => QuizAttempt::STATUS_COMPLETED,
            'stopped_at_question' => 25,
            'question_sequence' => [$quiz->questions()->value('id')],
            'sound' => 'Ensemble',
            'correct_answers' => 20,
            'last_played_at' => now(),
            'completed_at' => now(),
        ]);

        $this->actingAs($user)->post(route('quiz.start', $quiz), ['sound' => 'Ensemble'])->assertSessionHasErrors('sound');

        $this->assertSame(QuizAttempt::STATUS_COMPLETED, $attempt->fresh()->status);
        $this->assertSame(20, $attempt->fresh()->correct_answers);
        $this->artisan('quiz:audit-key-recordings')->expectsOutputToContain('Too few for 25 questions')->assertFailed();
    }

    public function test_clips_without_a_known_original_are_never_drawn(): void
    {
        $quiz = $this->keyQuiz();
        $this->addRecordings($quiz, 'Ensemble', 12);
        $unknown = $quiz->questions()->create([
            'position' => 500, 'prompt' => 'Find the key.', 'choices' => ['C'], 'answer' => 'C', 'audio_path' => 'questions/audio/x.mp3', 'sound' => 'Ensemble',
        ]);

        $sequence = $this->start(User::factory()->subscribed()->create(), $quiz, 'Ensemble')->question_sequence;

        $this->assertNotContains($unknown->id, $sequence);
        $this->artisan('quiz:audit-key-recordings')->expectsOutputToContain("Question {$unknown->id} has no known original recording");
    }

    public function test_the_migration_maps_only_clips_whose_file_name_agrees_with_the_answer(): void
    {
        /** @var Migration $migration */
        $migration = require glob(database_path('migrations/*_add_source_recording_to_quiz_questions_table.php'))[0];
        $migration->down();
        $this->assertFalse(Schema::hasColumn('quiz_questions', 'source_recording'));

        $quiz = Quiz::factory()->create(['title' => 'Find the Key #1', 'question_count' => 744]);
        $other = Quiz::factory()->create(['title' => 'Find the Note', 'question_count' => 40]);
        $add = fn (Quiz $quiz, int $position, string $file, string $answer): QuizQuestion => $quiz->questions()->create([
            'position' => $position, 'prompt' => 'p', 'choices' => ['C'], 'answer' => $answer, 'audio_path' => "find-the-key/ensemble/{$file}",
        ]);
        $original = $add($quiz, 1, 'ensemble_01_C_major.wav', 'C');
        $transposed = $add($quiz, 2, 'ensemble_01_Db_major.wav', 'C#/Db');
        $wrongKey = $add($quiz, 3, 'ensemble_01_D_major.wav', 'E');
        $randomName = $add($quiz, 4, 'k3JhsA81.wav', 'C');
        $otherQuiz = $add($other, 1, 'ensemble_01_C_major.wav', 'C');

        $migration->up();

        $this->assertSame('ensemble_01', $original->fresh()->source_recording);
        $this->assertSame('ensemble_01', $transposed->fresh()->source_recording);
        $this->assertNull($wrongKey->fresh()->source_recording);
        $this->assertNull($randomName->fresh()->source_recording);
        $this->assertNull($otherQuiz->fresh()->source_recording);
        $this->assertSame(25, $quiz->fresh()->question_count);
        $this->assertSame(40, $other->fresh()->question_count);
    }

    public function test_admin_uploads_record_the_original_and_keep_the_attempt_length(): void
    {
        Storage::fake('public');
        $quiz = $this->keyQuiz();
        $this->addRecordings($quiz, 'Ensemble', 12);
        $admin = User::factory()->admin()->create();
        $upload = fn (string $name) => $this->actingAs($admin)->post(route('admin.audio-quiz.questions.bulk-store', $quiz), [
            'choices' => array_values(self::KEYS),
            'answer' => 'C#/Db',
            'sound' => 'Ensemble',
            'audio' => [UploadedFile::fake()->create($name, 10, 'audio/mpeg')],
        ]);

        $upload('my song.mp3')->assertSessionHasErrors('audio');
        $upload('Ensemble_13_D_major.mp3')->assertSessionHasErrors('audio');
        $this->assertSame(48, $quiz->questions()->count());

        $upload('Ensemble_13_Db_major.mp3')->assertSessionHasNoErrors();
        $this->assertSame('ensemble_13', $quiz->questions()->reorder('id', 'desc')->value('source_recording'));
        $this->assertSame(25, $quiz->fresh()->question_count);
    }
}
