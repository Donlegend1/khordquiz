<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\ChallengeFinished;
use App\Notifications\NewContentReleased;
use App\Notifications\PerfectScore;
use App\Notifications\TrialEndingSoon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_notifications(): void
    {
        $this->get(route('notifications'))->assertRedirect(route('login'));
    }

    public function test_members_see_only_their_own_notifications_newest_first(): void
    {
        $member = User::factory()->subscribed()->create();
        $member->notify(new PerfectScore('Diatonic Intervals'));
        $this->travel(1)->minutes();
        $member->notify(new PerfectScore('C Root Position'));
        User::factory()->create()->notify(new PerfectScore('Someone else'));

        $this->actingAs($member)->get(route('notifications'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Member/Notifications')
                ->has('notifications', 2)
                ->where('notifications.0.kind', 'perfect')
                ->where('notifications.0.title', 'Perfect score!')
                ->where('notifications.0.params.quiz', 'C Root Position')
                ->where('notifications.0.read', false)
                ->where('unreadNotifications', 2)
            );
    }

    public function test_members_can_mark_one_or_all_notifications_read(): void
    {
        $member = User::factory()->subscribed()->create();
        $member->notify(new PerfectScore('One'));
        $member->notify(new PerfectScore('Two'));
        $first = $member->notifications()->first();

        $this->actingAs($member)->patch(route('notifications.read', $first->id))->assertRedirect();
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertSame(1, $member->unreadNotifications()->count());

        $this->actingAs($member)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $member->unreadNotifications()->count());
    }

    public function test_members_cannot_mark_someone_elses_notification_read(): void
    {
        $owner = User::factory()->subscribed()->create();
        $owner->notify(new PerfectScore('Mine'));
        $notification = $owner->notifications()->first();

        $this->actingAs(User::factory()->subscribed()->create())->patch(route('notifications.read', $notification->id));

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_a_perfect_quiz_from_the_app_creates_a_notification_but_a_partial_one_does_not(): void
    {
        $member = User::factory()->subscribed()->create();
        Sanctum::actingAs($member);
        $slug = rawurlencode('Relative Tone Pitch no1');

        $this->postJson('/api/v1/quizzes/'.$slug.'/sessions', ['correct' => 20, 'total' => 25])->assertSuccessful();
        $this->assertSame(0, $member->notifications()->where('type', PerfectScore::class)->count());

        $this->postJson('/api/v1/quizzes/'.$slug.'/sessions', ['correct' => 25, 'total' => 25])->assertSuccessful();
        $this->assertSame(['quiz' => 'Relative Tone Pitch #1'], $member->notifications()->where('type', PerfectScore::class)->sole()->data['params']);
    }

    public function test_a_recorded_payment_creates_a_notification(): void
    {
        $member = User::factory()->subscribed()->create();

        SubscriptionPayment::query()->create(['user_id' => $member->id, 'amount' => '$49.99', 'plan' => 'Premium · Yearly', 'status' => 'Paid', 'paid_on' => 'Nov 19, 2026']);

        $data = $member->notifications()->sole()->data;
        $this->assertSame('payment', $data['kind']);
        $this->assertSame(['amount' => '$49.99', 'plan' => 'Premium · Yearly'], $data['params']);
    }

    public function test_trials_ending_soon_are_notified_once(): void
    {
        $endingSoon = User::factory()->subscribed()->create();
        Subscription::forUser($endingSoon)->update(['access' => 'trial', 'plan_id' => 'yearly', 'trial_ends_at' => now()->addDays(2)->subHour()]);
        $endingLater = User::factory()->subscribed()->create();
        Subscription::forUser($endingLater)->update(['access' => 'trial', 'plan_id' => 'yearly', 'trial_ends_at' => now()->addDays(5)]);
        $cancelled = User::factory()->subscribed()->create();
        Subscription::forUser($cancelled)->update(['access' => 'trial', 'plan_id' => 'yearly', 'trial_cancelled' => true, 'trial_ends_at' => now()->addDay()]);

        $this->artisan('notifications:trial-ending')->assertSuccessful();
        $this->artisan('notifications:trial-ending')->assertSuccessful();

        $notification = $endingSoon->notifications()->sole();
        $this->assertSame(TrialEndingSoon::class, $notification->type);
        $this->assertSame(2, $notification->data['params']['days']);
        $this->assertSame(0, $endingLater->notifications()->count());
        $this->assertSame(0, $cancelled->notifications()->count());
    }

    public function test_the_sender_is_notified_when_a_friend_finishes_their_challenge(): void
    {
        $sender = User::factory()->subscribed()->create();
        $sent = Challenge::query()->create(['user_id' => $sender->id, 'mine' => true, 'slug' => 'Relative Tone Pitch no1', 'total' => 25, 'from_name' => 'Me', 'from_score' => 18, 'sent_at' => now()]);
        $received = Challenge::query()->create(['user_id' => $sender->id, 'mine' => false, 'slug' => 'Relative Tone Pitch no1', 'total' => 25, 'from_name' => 'Ada L.', 'from_score' => 20, 'sent_at' => now()]);
        Sanctum::actingAs($sender);

        $this->postJson("/api/v1/challenges/{$received->id}/complete", ['score' => 22])->assertSuccessful();
        $this->assertSame(0, $sender->notifications()->count());

        $this->postJson("/api/v1/challenges/{$sent->id}/results", ['name' => 'Ada L.', 'score' => 21])->assertCreated();

        $notification = $sender->notifications()->sole();
        $this->assertSame(ChallengeFinished::class, $notification->type);
        $this->assertSame('lost', $notification->data['outcome']);
        $this->assertSame(['friend' => 'Ada L.', 'quiz' => 'Relative Tone Pitch #1', 'score' => 21, 'yours' => 18, 'total' => 25], $notification->data['params']);
    }

    public function test_admins_can_announce_new_content_to_every_active_member(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->subscribed()->create();
        $suspended = User::factory()->subscribed()->create(['suspended_at' => now()]);

        $this->actingAs($member)->post(route('admin.announcements.store'), ['title' => 'Nope', 'body' => 'Nope'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.announcements.store'), ['title' => 'New', 'body' => 'Body', 'url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('url');

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'New: Modal Voicings',
            'body' => 'Five new quizzes are ready.',
            'url' => '/quiz/modal-voicings',
        ])->assertRedirect()->assertSessionHas('success', 'Announcement sent to 2 members.');

        $notification = $member->notifications()->sole();
        $this->assertSame(NewContentReleased::class, $notification->type);
        $this->assertSame(['kind' => 'news', 'title' => 'New: Modal Voicings', 'body' => 'Five new quizzes are ready.', 'params' => [], 'url' => '/quiz/modal-voicings'], $notification->data);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $suspended->notifications()->count());
    }

    public function test_new_content_can_be_announced_from_the_command_line(): void
    {
        $member = User::factory()->subscribed()->create();

        $this->artisan('notifications:announce', ['title' => 'New feature', 'body' => 'Try the mistakes review.'])
            ->expectsOutput('Announcement sent to 1 member.')
            ->assertSuccessful();

        $this->assertSame('New feature', $member->notifications()->sole()->data['title']);
    }

    public function test_the_app_can_read_and_clear_the_notification_feed(): void
    {
        $member = User::factory()->subscribed()->create();
        $member->notify(new PerfectScore('Intervals #1'));
        $member->notify(new PerfectScore('Intervals #2'));
        User::factory()->create()->notify(new PerfectScore('Someone else'));
        Sanctum::actingAs($member);

        $this->getJson('/api/v1/notifications')->assertOk()
            ->assertJsonCount(2, 'notifications')
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('notifications.0.kind', 'perfect');

        $first = $member->notifications()->first();
        $this->patchJson("/api/v1/notifications/{$first->id}/read")->assertOk()->assertJsonPath('unread', 1);
        $this->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->assertSame(0, $member->unreadNotifications()->count());
    }
}
