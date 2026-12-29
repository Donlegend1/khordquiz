<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlanRequiredTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function blockedPages(): array
    {
        return array_combine($pages = ['dashboard', 'quiz.categories', 'progress', 'challenges', 'leaderboard', 'saved', 'settings'], array_map(fn (string $page) => [$page], $pages));
    }

    /** @return array<string, array{string}> */
    public static function openPages(): array
    {
        return array_combine($pages = ['account', 'account.password', 'profile.edit', 'support', 'support-email', 'help-center', 'subscription'], array_map(fn (string $page) => [$page], $pages));
    }

    #[DataProvider('blockedPages')]
    public function test_members_without_a_plan_are_sent_to_their_account(string $page): void
    {
        $this->actingAs(User::factory()->create())->get(route($page))->assertRedirect(route('account'));
    }

    #[DataProvider('openPages')]
    public function test_members_without_a_plan_can_open_account_support_and_plans(string $page): void
    {
        $this->actingAs(User::factory()->create())->get(route($page))->assertOk();
    }

    public function test_picking_a_plan_without_finishing_checkout_does_not_unlock_the_app(): void
    {
        $this->actingAs(User::factory()->create(['plan_choice' => 'yearly']))
            ->get(route('dashboard'))
            ->assertRedirect(route('account'));
    }

    public function test_an_expired_plan_locks_the_app_again(): void
    {
        $user = User::factory()->subscribed()->create();
        Subscription::forUser($user)->update(['status' => 'expired']);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('account'));
    }

    public function test_members_with_a_live_plan_and_admins_can_use_the_app(): void
    {
        $this->actingAs(User::factory()->subscribed()->create())->get(route('dashboard'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertOk();
    }

    public function test_a_new_member_without_a_profile_or_plan_does_not_get_stuck_in_a_redirect_loop(): void
    {
        $this->actingAs(User::factory()->withoutProfileSetup()->create());

        $this->get(route('account'))->assertRedirect(route('profile-setup.edit'));
        $this->get(route('profile-setup.edit'))->assertOk();
    }

    public function test_members_without_a_plan_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'));

        $this->assertGuest();
    }
}
