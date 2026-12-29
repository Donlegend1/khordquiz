<?php

namespace Tests\Feature;

use App\Models\InviteLink;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SignupsClosedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::put(Setting::SIGNUPS_OPEN, '0');
    }

    public function test_free_trial_signup_shows_the_closed_page_and_creates_no_account(): void
    {
        $this->get(route('signup', ['plan' => 'yearly']))
            ->assertInertia(fn (Assert $page) => $page->component('Auth/SignupsClosed'));

        $this->post(route('signup'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'password' => 'password',
            'terms' => true,
            'plan' => 'yearly',
            'payment_method' => 'paddle',
        ])->assertRedirect(route('signup'));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_form_shows_the_closed_page_and_creates_no_account(): void
    {
        $this->get(route('register'))
            ->assertInertia(fn (Assert $page) => $page->component('Auth/SignupsClosed'));

        $this->post(route('register'), $this->registration())->assertRedirect(route('register'));

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_active_invite_link_still_lets_a_guest_register(): void
    {
        $link = InviteLink::factory()->create(['months' => 3]);

        $this->get(route('invite.show', $link->code));
        $this->get(route('register'))
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
        $this->post(route('register'), $this->registration());

        $this->assertAuthenticated();
    }

    public function test_a_switched_off_invite_link_does_not_get_past_closed_signups(): void
    {
        $link = InviteLink::factory()->inactive()->create();

        $this->get(route('invite.show', $link->code));
        $this->post(route('register'), $this->registration());

        $this->assertGuest();
    }

    public function test_the_app_cannot_register_accounts(): void
    {
        $this->postJson('/api/v1/register', [
            'first_name' => 'Kings',
            'last_name' => 'Don',
            'email' => 'kings@example.com',
            'password' => 'password',
            'country' => 'Nigeria',
            'terms' => true,
        ])->assertForbidden();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_home_and_login_pages_know_signups_are_closed(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('signupsOpen', false));
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('signupsOpen', false));
    }

    /**
     * @return array{name: string, email: string, password: string, password_confirmation: string, terms: bool}
     */
    private function registration(): array
    {
        return [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ];
    }
}
