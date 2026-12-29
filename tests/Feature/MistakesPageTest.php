<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MistakesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_member_has_no_mistakes(): void
    {
        $props = $this->actingAs(User::factory()->create())->get(route('mistakes'))->assertOk()->viewData('page')['props'];

        $this->assertSame([], $props['mistakes']);
    }

    public function test_mistakes_come_from_the_members_own_missed_quiz_questions(): void
    {
        $quiz = Quiz::factory()->create(['category' => 'Intervals', 'title' => 'Real Quiz', 'question_count' => 2]);
        $quiz->questions()->create(['position' => 1, 'prompt' => 'Name it.', 'choices' => ['A', 'B'], 'answer' => 'A']);
        $quiz->questions()->create(['position' => 2, 'prompt' => 'Name it.', 'choices' => ['A', 'B'], 'answer' => 'B']);
        $user = User::factory()->subscribed()->create();
        $this->actingAs($user)->post(route('quiz.start', $quiz));
        foreach (range(1, 2) as $position) {
            $this->post(route('quiz.answer', $quiz), ['choice' => 'A']);
            $this->post(route('quiz.next', $quiz));
        }
        QuizAnswer::create(['user_id' => User::factory()->create()->id, 'slug' => $quiz->slug, 'answer' => 'A', 'picked' => 'B', 'correct' => false, 'answered_at' => now()]);

        $mistakes = $this->get(route('mistakes'))->assertOk()->viewData('page')['props']['mistakes'];

        $this->assertCount(1, $mistakes);
        $this->assertSame(['Real Quiz', 'A', 'B', 1], [$mistakes[0]['quiz']['title'], $mistakes[0]['picked'], $mistakes[0]['answer'], $mistakes[0]['count']]);
        $this->assertSame($quiz->questions()->where('answer', 'B')->value('id'), $mistakes[0]['question']['id']);
        $this->assertSame(['A', 'B'], $mistakes[0]['question']['choices']);
    }

    public function test_answering_a_mistake_correctly_in_review_clears_it(): void
    {
        $quiz = Quiz::factory()->create(['category' => 'Intervals', 'title' => 'Real Quiz', 'question_count' => 1]);
        $question = $quiz->questions()->create(['position' => 1, 'prompt' => 'Name it.', 'choices' => ['A', 'B'], 'answer' => 'B']);
        $user = User::factory()->subscribed()->create();
        QuizAnswer::create(['user_id' => $user->id, 'slug' => $quiz->slug, 'answer' => 'B', 'picked' => 'A', 'correct' => false, 'answered_at' => now()->subMinute()]);
        $this->actingAs($user);

        $this->postJson(route('mistakes.answer'), ['question_id' => $question->id, 'choice' => 'A'])
            ->assertOk()->assertExactJson(['correct' => false, 'answer' => 'B']);
        $this->assertSame(2, $this->get(route('mistakes'))->viewData('page')['props']['mistakes'][0]['count']);

        $this->travel(1)->seconds();
        $this->postJson(route('mistakes.answer'), ['question_id' => $question->id, 'choice' => 'B'])
            ->assertOk()->assertJson(['correct' => true]);
        $this->assertSame([], $this->get(route('mistakes'))->viewData('page')['props']['mistakes']);
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_reviewing_mistakes_needs_quiz_access(): void
    {
        $quiz = Quiz::factory()->create(['question_count' => 1]);
        $question = $quiz->questions()->create(['position' => 1, 'prompt' => 'Name it.', 'choices' => ['A', 'B'], 'answer' => 'B']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('mistakes.answer'), ['question_id' => $question->id, 'choice' => 'B'])
            ->assertRedirect(route('subscription', ['locked' => 1]));
        $this->assertSame(0, QuizAnswer::count());
    }
}
