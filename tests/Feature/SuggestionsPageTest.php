<?php

namespace Tests\Feature;

use App\Models\Suggestion;
use App\Models\SuggestionVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuggestionsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_see_the_real_suggestions_with_their_own_votes_marked(): void
    {
        $member = User::factory()->subscribed()->create();
        $voted = Suggestion::query()->create(['author' => 'Ada N.', 'title' => 'More sounds', 'description' => 'Strings too.', 'status' => 'pending', 'votes' => 2]);
        Suggestion::query()->create(['author' => 'Tunde B.', 'title' => 'Dark mode', 'description' => 'Please.', 'status' => 'done', 'votes' => 5]);
        SuggestionVote::query()->create(['suggestion_id' => $voted->id, 'user_id' => $member->id]);

        $this->actingAs($member)->get(route('suggestions'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Member/Suggestions')
                ->has('suggestions', 2)
                ->where('suggestions.0.title', 'Dark mode')
                ->where('suggestions.0.voted', false)
                ->where('suggestions.1.title', 'More sounds')
                ->where('suggestions.1.voted', true));
    }

    public function test_a_submitted_idea_is_saved_pending_with_the_authors_vote(): void
    {
        $member = User::factory()->subscribed()->create(['name' => 'Grace T']);

        $this->actingAs($member)
            ->post(route('suggestions.store'), ['title' => 'Slower playback', 'description' => 'For harder levels.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $suggestion = Suggestion::query()->sole();
        $this->assertSame(['Grace T', 'Slower playback', 'pending', 1], [$suggestion->author, $suggestion->title, $suggestion->status, $suggestion->votes]);
        $this->assertTrue($suggestion->votes()->where('user_id', $member->id)->exists());
    }

    public function test_an_idea_needs_a_title_and_description(): void
    {
        $this->actingAs(User::factory()->subscribed()->create())
            ->post(route('suggestions.store'), ['title' => '', 'description' => ''])
            ->assertSessionHasErrors(['title', 'description']);

        $this->assertSame(0, Suggestion::query()->count());
    }

    public function test_voting_toggles_the_members_vote(): void
    {
        $member = User::factory()->subscribed()->create();
        $suggestion = Suggestion::query()->create(['author' => 'Ada N.', 'title' => 'More sounds', 'description' => 'Strings too.', 'status' => 'pending', 'votes' => 3]);

        $this->actingAs($member)->post(route('suggestions.vote', $suggestion))->assertRedirect();
        $this->assertSame(4, $suggestion->fresh()->votes);

        $this->actingAs($member)->post(route('suggestions.vote', $suggestion))->assertRedirect();
        $this->assertSame(3, $suggestion->fresh()->votes);
        $this->assertSame(0, SuggestionVote::query()->count());
    }

    public function test_ideas_no_longer_pending_cannot_be_voted_on(): void
    {
        $suggestion = Suggestion::query()->create(['author' => 'Ada N.', 'title' => 'Shipped', 'description' => 'Done.', 'status' => 'done', 'votes' => 3]);

        $this->actingAs(User::factory()->subscribed()->create())->post(route('suggestions.vote', $suggestion))->assertStatus(422);
        $this->assertSame(3, $suggestion->fresh()->votes);
    }
}
