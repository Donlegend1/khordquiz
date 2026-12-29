<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FindTheKeySoundCategoryTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Quiz, 1: array<string, list<int>>} */
    private function keyQuizWithTwoRecordingTypes(): array
    {
        $quiz = Quiz::factory()->create(['category' => 'Relative Pitch', 'title' => 'Find the Key #1', 'question_count' => 6]);
        $idsBySound = [];
        foreach (['Vocal Stems', 'Full Song'] as $sound) {
            foreach (range(1, 3) as $index) {
                $idsBySound[$sound][] = $quiz->questions()->create([
                    'position' => count($idsBySound, COUNT_RECURSIVE) + $index,
                    'prompt' => 'Find the key.',
                    'choices' => ['C', 'G'],
                    'answer' => 'C',
                    'audio_path' => "questions/audio/{$sound}-{$index}.mp3",
                    'sound' => $sound,
                    'source_recording' => "{$sound}-{$index}",
                ])->id;
            }
        }

        return [$quiz, $idsBySound];
    }

    public function test_choosing_a_recording_type_only_queues_that_types_questions(): void
    {
        [$quiz, $idsBySound] = $this->keyQuizWithTwoRecordingTypes();

        $this->actingAs(User::factory()->subscribed()->create())
            ->post(route('quiz.start', $quiz), ['sound' => 'Vocal Stems'])
            ->assertRedirect(route('quiz.play', $quiz));

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->firstOrFail();
        $this->assertSame('Vocal Stems', $attempt->sound);
        $this->assertCount(6, $attempt->question_sequence);
        $this->assertEmpty(array_diff($attempt->question_sequence, $idsBySound['Vocal Stems']));
    }

    public function test_all_queues_every_recording_type(): void
    {
        [$quiz, $idsBySound] = $this->keyQuizWithTwoRecordingTypes();

        $this->actingAs(User::factory()->subscribed()->create())
            ->post(route('quiz.start', $quiz), ['sound' => 'All']);

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->firstOrFail();
        $this->assertSame('All', $attempt->sound);
        $this->assertEqualsCanonicalizing(array_merge(...array_values($idsBySound)), $attempt->question_sequence);
    }

    public function test_resuming_with_a_new_recording_type_redraws_only_unanswered_questions(): void
    {
        [$quiz, $idsBySound] = $this->keyQuizWithTwoRecordingTypes();
        $user = User::factory()->subscribed()->create();
        $answered = $idsBySound['Full Song'][0];
        QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'status' => QuizAttempt::STATUS_IN_PROGRESS,
            'stopped_at_question' => 2,
            'question_sequence' => [$answered, ...$idsBySound['Full Song'], ...$idsBySound['Vocal Stems']],
            'sound' => 'All',
            'correct_answers' => 1,
            'last_played_at' => now(),
        ]);

        $this->actingAs($user)->post(route('quiz.start', $quiz), ['sound' => 'Vocal Stems']);

        $sequence = QuizAttempt::where('quiz_id', $quiz->id)->firstOrFail()->question_sequence;
        $this->assertSame($answered, $sequence[0]);
        $this->assertCount(6, $sequence);
        $this->assertEmpty(array_diff(array_slice($sequence, 1), $idsBySound['Vocal Stems']));
    }
}
