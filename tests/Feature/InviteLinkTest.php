<?php

namespace Tests\Feature;

use App\Models\InviteLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InviteLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, mixed>
     */
    private array $registration = [
        'name' => 'Invited Member',
        'email' => 'invited@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => true,
    ];

    public function test_non_admin_cannot_manage_invite_links(): void
    {
        $member = User::factory()->subscribed()->create();

        $this->actingAs($member)->get(route('admin.invite-links.index'))->assertForbidden();
        $this->actingAs($member)->post(route('admin.invite-links.store'), ['name' => 'Promo', 'months' => 3])->assertForbidden();
    }

    public function test_admin_can_create_an_invite_link_and_see_its_shareable_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.invite-links.store'), ['name' => 'Choir promo', 'months' => 3])
            ->assertRedirect();

        $link = InviteLink::sole();
        $this->assertSame(3, $link->months);
        $this->assertTrue($link->is_active);

        $this->actingAs($admin)
            ->get(route('admin.invite-links.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/InviteLinks/Index')
                ->where('links.0.url', route('invite.show', $link->code)));
    }

    public function test_invite_link_months_must_be_within_range(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.invite-links.store'), ['name' => 'Promo', 'months' => 0])
            ->assertSessionHasErrors('months');

        $this->assertDatabaseCount('invite_links', 0);
    }

    public function test_admin_can_switch_an_invite_link_off(): void
    {
        $admin = User::factory()->admin()->create();
        $link = InviteLink::factory()->create();

        $this->actingAs($admin)->post(route('admin.invite-links.toggle', $link))->assertRedirect();

        $this->assertFalse($link->fresh()->is_active);
    }

    public function test_registering_through_an_active_invite_link_grants_free_months(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $link = InviteLink::factory()->create(['months' => 3]);

        $this->get(route('invite.show', $link->code))->assertRedirect(route('register'));
        $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->where('invite.months', 3));
        $this->post(route('register'), $this->registration)->assertRedirect(route('dashboard', absolute: false));

        $member = User::where('email', 'invited@example.com')->sole();
        $this->assertTrue($member->hasQuizAccess());
        $this->assertSame('2027-03-01 10:00:00', $member->plan_expires_at->toDateTimeString());
        $this->assertSame($link->id, $member->invite_link_id);
    }

    public function test_registering_through_a_switched_off_invite_link_grants_nothing(): void
    {
        $link = InviteLink::factory()->inactive()->create();

        $this->get(route('invite.show', $link->code));
        $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->where('invite', null));
        $this->post(route('register'), $this->registration);

        $member = User::where('email', 'invited@example.com')->sole();
        $this->assertAuthenticatedAs($member);
        $this->assertFalse($member->hasQuizAccess());
        $this->assertNull($member->invite_link_id);
    }

    public function test_registering_without_an_invite_link_grants_nothing(): void
    {
        InviteLink::factory()->create();

        $this->post(route('register'), $this->registration);

        $this->assertFalse(User::where('email', 'invited@example.com')->sole()->hasQuizAccess());
    }
}
