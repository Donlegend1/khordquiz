<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_figures_come_from_real_members_and_activity_in_the_period(): void
    {
        $admin = User::factory()->admin()->create();
        $quiz = Quiz::factory()->create(['category' => 'Intervals']);

        $completer = User::factory()->create(['country' => 'Nigeria', 'created_at' => now()->subDays(10)]);
        $answerer = User::factory()->create(['country' => 'Nigeria', 'created_at' => now()->subDays(3)]);
        User::factory()->create(['country' => 'Germany', 'created_at' => now()->subDays(2)]);
        User::factory()->create(['country' => null, 'created_at' => now()->subDays(60)]);

        QuizAnswer::create(['user_id' => $completer->id, 'slug' => $quiz->slug, 'answer' => 'Do', 'correct' => true, 'answered_at' => now()->subDays(7)]);
        QuizAnswer::create(['user_id' => $answerer->id, 'slug' => $quiz->slug, 'answer' => 'Do', 'correct' => true, 'answered_at' => now()->subDay()]);
        QuizSession::query()->create(['user_id' => $completer->id, 'slug' => $quiz->slug, 'correct' => 20, 'total' => 25, 'played_at' => now()->subDays(7)]);
        QuizAttempt::factory()->create(['user_id' => $completer->id, 'quiz_id' => $quiz->id, 'status' => QuizAttempt::STATUS_COMPLETED, 'completed_at' => now()->subDays(5), 'last_played_at' => now()->subDays(5)]);

        $this->actingAs($admin)->get(route('dashboard', ['range' => '30']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('period.range', '30')
                ->where('analytics.signups', 3)
                ->where('analytics.activeLearners', 2)
                ->where('analytics.answeredFirst', 2)
                ->where('analytics.completedFirst', 1)
                ->where('analytics.returned', ['eligible' => 1, 'returned' => 1])
                ->where('analytics.countries.0', ['label' => 'Nigeria', 'value' => 2])
                ->where('analytics.countryMissing', 1)
                ->where('analytics.categories.0', ['category' => 'Intervals', 'learners' => 1, 'completed' => 2])
                ->has('analytics.signupSeries', 31)
                ->where('audience.total', 4));
    }

    public function test_a_shorter_period_leaves_out_older_signups(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['created_at' => now()->subDays(3)]);
        User::factory()->create(['created_at' => now()->subDays(20)]);

        $this->actingAs($admin)->get(route('dashboard', ['range' => '7']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.signups', 1)
                ->where('analytics.signupBucket', 'day'));
    }

    public function test_audience_filters_members_by_profile_and_inactivity(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Idle Ada', 'country' => 'Nigeria', 'skill_level' => 'Beginner', 'last_practiced_on' => now()->subDays(20)->toDateString()]);
        User::factory()->create(['name' => 'Busy Bisi', 'country' => 'Nigeria', 'skill_level' => 'Beginner', 'last_practiced_on' => now()->toDateString()]);
        User::factory()->create(['name' => 'Jonas', 'country' => 'Germany', 'skill_level' => 'Beginner', 'last_practiced_on' => null]);

        $this->actingAs($admin)->get(route('dashboard', ['country' => 'Nigeria', 'level' => 'Beginner', 'inactive' => '14']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('audience.total', 1)
                ->where('audience.members.0.name', 'Idle Ada')
                ->where('audience.options.country', ['Germany', 'Nigeria']));
    }
}
