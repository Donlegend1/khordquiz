<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_apps_as_coming_soon_by_default(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('appsAvailable', false));
    }

    public function test_admin_can_switch_the_apps_to_available_and_back(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.site-settings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SiteSettings')
                ->where('appsAvailable', false));

        $this->actingAs($admin)
            ->put(route('admin.site-settings.update'), ['apps_available' => true])
            ->assertRedirect();

        $this->assertTrue(Setting::appsAvailable());
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('appsAvailable', true));

        $this->actingAs($admin)->put(route('admin.site-settings.update'), ['apps_available' => false]);

        $this->assertFalse(Setting::appsAvailable());
    }

    public function test_admin_can_close_signups_and_open_them_again(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.site-settings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('signupsOpen', true));

        $this->actingAs($admin)
            ->put(route('admin.site-settings.update'), ['signups_open' => false])
            ->assertRedirect();

        $this->assertFalse(Setting::signupsOpen());
        $this->assertFalse(Setting::appsAvailable());

        $this->actingAs($admin)->put(route('admin.site-settings.update'), ['signups_open' => true]);

        $this->assertTrue(Setting::signupsOpen());
    }

    public function test_non_admin_cannot_change_site_settings(): void
    {
        $member = User::factory()->subscribed()->create();

        $this->actingAs($member)->get(route('admin.site-settings.index'))->assertForbidden();
        $this->actingAs($member)->put(route('admin.site-settings.update'), ['apps_available' => true])->assertForbidden();

        $this->assertFalse(Setting::appsAvailable());
    }
}
