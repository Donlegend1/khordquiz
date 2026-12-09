<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Notifications\MilestoneReached;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MilestoneNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_finishing_a_web_quiz_counts_toward_the_streak_and_celebrates_each_milestone_once(): void
    {
        $member = User::factory()->subscribed()->create(['skill_level' => 'Beginner']);
        $quiz = Quiz::factory()->create(['category' => 'Intervals', 'difficulty' => 'Beginner', 'question_count' => 1]);
        QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'choices' => ['Do', 'Re'], 'answer' => 'Do']);
        // Not a Beginner quiz, so the Beginner path is done once $quiz is.
        Quiz::factory()->create(['category' => 'Scales', 'difficulty' => 'Intermediate']);

        $this->playWebQuiz($member, $quiz);
        $this->playWebQuiz($member, $quiz);

        $this->assertSame(1, $member->fresh()->current_streak);
        $this->assertTrue($member->fresh()->last_practiced_on->isToday());
        $this->assertEqualsCanonicalizing(
            ['first-quiz', 'achievement:perfect-harmony', 'category:Intervals', 'path:Beginner', 'level:Intermediate'],
            $this->milestones($member),
        );

        $category = $member->notifications()->where('data->milestone', 'category:Intervals')->sole();
        $this->assertSame(['category' => 'Intervals'], $category->data['params']);
        $this->assertSame('/quiz/intervals', $category->data['url']);
    }

    public function test_a_category_is_not_celebrated_while_quizzes_in_it_are_unfinished(): void
    {
        $member = User::factory()->subscribed()->create();
        $quiz = Quiz::factory()->create(['category' => 'Intervals', 'question_count' => 1]);
        QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'choices' => ['Do', 'Re'], 'answer' => 'Do']);
        Quiz::factory()->create(['category' => 'Intervals']);

        $this->playWebQuiz($member, $quiz, 'Re');

        $this->assertSame(['first-quiz'], $this->milestones($member));
    }

    public function test_app_quizzes_unlock_streak_and_sharp_ear_milestones(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $member = User::factory()->create(['current_streak' => 6, 'longest_streak' => 6, 'last_practiced_on' => now()->subDay()->toDateString()]);
        Sanctum::actingAs($member);
        $answers = array_map(fn (int $index) => ['answer' => 'Do', 'picked' => 'Do', 'correct' => $index !== 11], range(0, 24));

        $this->postJson('/api/v1/quizzes/'.rawurlencode('Relative Tone Pitch no1').'/sessions', ['correct' => 24, 'total' => 25, 'answers' => $answers])->assertCreated();

        $this->assertSame(7, $member->fresh()->current_streak);
        $this->assertEqualsCanonicalizing(['first-quiz', 'streak-7', 'achievement:sharp-ear'], $this->milestones($member));
        $streak = $member->notifications()->where('data->milestone', 'streak-7')->sole();
        $this->assertSame(['days' => 7, 'achievement' => 'Week Warrior'], $streak->data['params']);
    }

    private function playWebQuiz(User $member, Quiz $quiz, string $choice = 'Do'): void
    {
        $this->actingAs($member)->post(route('quiz.start', $quiz))->assertRedirect();
        $this->post(route('quiz.answer', $quiz), ['choice' => $choice])->assertRedirect();
        $this->post(route('quiz.next', $quiz))->assertRedirect(route('quiz.results', $quiz));
        $this->travel(1)->minutes();
    }

    /**
     * @return list<string>
     */
    private function milestones(User $member): array
    {
        return $member->notifications()->where('type', MilestoneReached::class)->get()->pluck('data.milestone')->all();
    }
}
