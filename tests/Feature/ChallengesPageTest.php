<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_challenges_page_groups_the_members_own_challenges_by_status(): void
    {
        $user = User::factory()->subscribed()->create();
        $base = ['user_id' => $user->id, 'slug' => 'unknown-quiz', 'total' => 10, 'sent_at' => now()];

        Challenge::create($base + ['mine' => false, 'from_name' => 'Jordan M.', 'from_score' => 6]);
        Challenge::create($base + ['mine' => true, 'from_name' => 'Me', 'from_score' => 5]);
        Challenge::create($base + ['mine' => true, 'from_name' => 'Me', 'from_score' => 7])
            ->results()->create(['name' => 'David E.', 'score' => 4]);
        Challenge::create(['user_id' => User::factory()->create()->id, 'mine' => false, 'slug' => 'x', 'total' => 10, 'from_name' => 'Other', 'from_score' => 1, 'sent_at' => now()]);

        $props = $this->actingAs($user)->get(route('challenges'))->assertOk()->viewData('page')['props'];

        $this->assertSame(['Jordan M.'], collect($props['yourTurn'])->pluck('opponent')->all());
        $this->assertCount(1, $props['pending']);
        $this->assertNull($props['pending'][0]['opponent']);
        $this->assertSame([['won', 'David E.', 7, 4]], collect($props['completed'])->map(fn (array $row) => [$row['status'], $row['opponent'], $row['you'], $row['them']])->all());
    }
}
