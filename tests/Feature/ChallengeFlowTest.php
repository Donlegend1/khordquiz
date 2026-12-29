<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSession;
use App\Models\User;
use App\Notifications\ChallengeFinished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ChallengeFlowTest extends TestCase
{
    use RefreshDatabase;

    private function quizWithQuestions(int $count = 3): Quiz
    {
        $quiz = Quiz::factory()->create(['category' => 'Intervals', 'title' => 'Challenge Quiz', 'question_count' => $count]);
        foreach (range(1, $count + 2) as $position) {
            $quiz->questions()->create(['position' => $position, 'prompt' => 'Name it.', 'choices' => ['A', 'B'], 'answer' => 'A']);
        }

        return $quiz;
    }

    /** Plays the current attempt to the end, answering "A" on the first $correct questions. */
    private function playThrough(Quiz $quiz, int $correct): void
    {
        foreach (range(1, $quiz->question_count) as $position) {
            $this->post(route('quiz.answer', $quiz), ['choice' => $position <= $correct ? 'A' : 'B']);
            $this->post(route('quiz.next', $quiz));
        }
    }

    private function finishedSender(Quiz $quiz, int $correct): User
    {
        $sender = User::factory()->subscribed()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
        $this->actingAs($sender)->post(route('quiz.start', $quiz));
        $this->playThrough($quiz, $correct);

        return $sender;
    }

    public function test_sending_a_challenge_saves_the_run_and_reuses_its_link(): void
    {
        $quiz = $this->quizWithQuestions();
        $sender = $this->finishedSender($quiz, 2);
        $attempt = QuizAttempt::where('user_id', $sender->id)->firstOrFail();

        $this->post(route('quiz.challenge', $quiz))->assertRedirect(route('quiz.results', $quiz));
        $this->post(route('quiz.challenge', $quiz));

        $challenge = Challenge::sole();
        $this->assertTrue($challenge->mine);
        $this->assertSame($quiz->id, $challenge->quiz_id);
        $this->assertSame($attempt->question_sequence, $challenge->question_sequence);
        $this->assertSame(2, $challenge->from_score);
        $this->assertSame('Ada L.', $challenge->from_name);
        $props = $this->get(route('quiz.results', $quiz))->viewData('page')['props'];
        $this->assertSame($challenge->shareUrl(), $props['challenge_url']);
    }

    public function test_a_challenge_can_be_sent_from_a_past_run_in_attempt_history(): void
    {
        $quiz = $this->quizWithQuestions();
        $sender = $this->finishedSender($quiz, 1);
        $session = QuizSession::where('user_id', $sender->id)->sole();

        $this->post(route('quiz.history-challenge', $session))->assertRedirect(route('quiz.history-review', $session));
        $this->post(route('quiz.history-challenge', $session));

        $challenge = Challenge::sole();
        $this->assertSame(array_column($session->review_answers, 'question_id'), $challenge->question_sequence);
        $this->assertSame([1, 3], [$challenge->from_score, $challenge->total]);
        $props = $this->get(route('quiz.history-review', $session))->viewData('page')['props'];
        $this->assertSame($challenge->shareUrl(), $props['challenge_url']);

        $this->actingAs(User::factory()->subscribed()->create())
            ->post(route('quiz.history-challenge', $session))
            ->assertNotFound();
    }

    public function test_a_friend_accepts_plays_the_same_questions_and_both_scores_are_recorded(): void
    {
        Notification::fake();
        $quiz = $this->quizWithQuestions();
        $sender = $this->finishedSender($quiz, 2);
        $this->post(route('quiz.challenge', $quiz));
        $sent = Challenge::sole();

        $friend = User::factory()->subscribed()->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
        $this->actingAs($friend)->get($sent->shareUrl())->assertRedirect(route('challenges'));
        $this->get($sent->shareUrl());
        $received = Challenge::where('user_id', $friend->id)->sole();
        $this->assertFalse($received->mine);
        $this->assertSame('your-turn', $this->get(route('challenges'))->viewData('page')['props']['yourTurn'][0]['status']);

        $this->post(route('challenges.play', $received))->assertRedirect(route('quiz.play', $quiz));
        $attempt = QuizAttempt::where('user_id', $friend->id)->sole();
        $this->assertSame($sent->question_sequence, $attempt->question_sequence);
        $this->assertSame($received->id, $attempt->challenge_id);

        $this->playThrough($quiz, 3);

        $this->assertSame(3, $received->results()->sole()->score);
        $this->assertSame(['Grace H.', 3], [$sent->results()->sole()->name, $sent->results()->sole()->score]);
        Notification::assertSentTo($sender, ChallengeFinished::class);
        $props = $this->get(route('quiz.results', $quiz))->viewData('page')['props'];
        $this->assertSame(['from_name' => 'Ada L.', 'from_score' => 2], $props['challenge']);
        $this->assertSame([['won', 3, 2]], collect($this->get(route('challenges'))->viewData('page')['props']['completed'])
            ->map(fn (array $row) => [$row['status'], $row['you'], $row['them']])->all());

        $this->post(route('challenges.play', $received))->assertRedirect(route('challenges'));
    }

    public function test_opening_your_own_link_adds_nothing_and_guests_sign_in_first(): void
    {
        $quiz = $this->quizWithQuestions();
        $this->finishedSender($quiz, 1);
        $this->post(route('quiz.challenge', $quiz));
        $sent = Challenge::sole();

        $this->get($sent->shareUrl())->assertRedirect(route('challenges'));
        $this->assertSame(1, Challenge::count());

        auth()->logout();
        $this->get($sent->shareUrl())->assertRedirect(route('login'));
    }

    public function test_only_the_recipient_can_play_a_received_challenge(): void
    {
        $quiz = $this->quizWithQuestions();
        $received = Challenge::create([
            'user_id' => User::factory()->create()->id, 'mine' => false, 'slug' => $quiz->slug, 'quiz_id' => $quiz->id,
            'total' => 3, 'from_name' => 'Ada L.', 'from_score' => 2, 'sent_at' => now(),
        ]);

        $this->actingAs(User::factory()->subscribed()->create())
            ->post(route('challenges.play', $received))
            ->assertNotFound();
    }
}
