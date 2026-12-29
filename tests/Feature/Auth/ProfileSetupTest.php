<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_setup_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile-setup');

        $response->assertStatus(200);
    }

    public function test_member_can_complete_profile_setup(): void
    {
        $user = User::factory()->withoutProfileSetup()->create();

        $response = $this->actingAs($user)->post('/profile-setup', [
            'avatar' => 'piano',
            'skill_level' => 'Intermediate',
            'language' => 'Français',
            'default_instrument' => 'Guitar',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'avatar' => 'piano',
            'skill_level' => 'Intermediate',
            'language' => 'Français',
            'default_instrument' => 'Guitar',
        ]);
    }

    public function test_profile_setup_requires_valid_values(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/profile-setup', [
            'avatar' => 'not-a-real-avatar',
            'skill_level' => 'Expert',
            'language' => 'Klingon',
            'default_instrument' => 'Kazoo',
        ]);

        $response->assertSessionHasErrors(['avatar', 'skill_level', 'language', 'default_instrument']);
    }

    public function test_member_who_has_not_set_up_their_profile_is_sent_there_after_signing_in(): void
    {
        $user = User::factory()->withoutProfileSetup()->subscribed()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertRedirect(route('profile-setup.edit'));
        $this->get(route('quiz.categories'))->assertRedirect(route('profile-setup.edit'));
        $this->get(route('profile-setup.edit'))->assertOk();
    }

    public function test_member_reaches_the_dashboard_once_their_profile_is_set_up(): void
    {
        $user = User::factory()->withoutProfileSetup()->subscribed()->create();

        $this->actingAs($user)->post('/profile-setup', [
            'avatar' => 'piano',
            'skill_level' => 'Beginner',
            'language' => 'English',
            'default_instrument' => 'Piano',
        ]);

        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_admins_skip_profile_setup(): void
    {
        $admin = User::factory()->admin()->withoutProfileSetup()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }
}
