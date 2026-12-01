<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserBadge;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Badges: speed ranks, levels, accuracy, improvement and practice.
 */
class BadgeTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CodeBarkadaService
    {
        return app(CodeBarkadaService::class);
    }

    /** Badge stats with everything at zero, except what the test sets. */
    private function stats(array $set): array
    {
        return $set + ['bestWpm' => 0, 'reached' => 0, 'perfect' => 0, 'perfectCode' => false,
            'streak' => 0, 'gain' => 0, 'weeks' => 0, 'tests' => 0];
    }

    /** Save one finished test for the member, $daysAgo days ago. */
    private function saveTest(User $member, array $values = [], int $daysAgo = 0): void
    {
        $result = $member->typingResults()->create($values + [
            'passage' => 'words', 'level' => 1, 'wpm' => 30, 'accuracy' => 95, 'mistakes' => 2,
            'duration_seconds' => 60, 'passed' => false,
        ]);
        $result->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
    }

    // --- The rules ---

    public function test_speed_ranks_and_endless_bagyo_stars(): void
    {
        $this->assertSame([], $this->service()->earnedBadgeKeys($this->stats(['bestWpm' => 14])));
        $this->assertSame(['speed-15', 'speed-25', 'speed-35', 'speed-45'], $this->service()->earnedBadgeKeys($this->stats(['bestWpm' => 52])));

        $keys = $this->service()->earnedBadgeKeys($this->stats(['bestWpm' => 145]));
        $this->assertContains('speed-120', $keys);
        $this->assertContains('speed-140', $keys);
        $this->assertNotContains('speed-150', $keys);

        $this->assertSame('Timonel (Helmsman)', $this->service()->speedTitle(52));
        $this->assertSame('Bagyo ★3 (Typhoon ★3)', $this->service()->speedTitle(145));
        $this->assertNull($this->service()->speedTitle(10));
    }

    public function test_level_badges_for_each_stage_then_every_25_levels(): void
    {
        $keys = $this->service()->earnedBadgeKeys($this->stats(['reached' => 12]));
        $this->assertSame(['stage-words', 'stage-punctuation'], $keys);

        $keys = $this->service()->earnedBadgeKeys($this->stats(['reached' => 80]));
        $this->assertContains('stage-symbols', $keys);
        $this->assertContains('parola-50', $keys);
        $this->assertContains('parola-75', $keys);
        $this->assertNotContains('parola-100', $keys);
    }

    public function test_accuracy_badges(): void
    {
        $keys = $this->service()->earnedBadgeKeys($this->stats(['perfect' => 12, 'streak' => 26, 'perfectCode' => true]));

        $this->assertSame(['perfect-1', 'perfect-10', 'streak-5', 'streak-10', 'streak-25', 'asintado'], $keys);
        // Never-ending tiers: 150 perfect tests and a 75-test streak.
        $keys = $this->service()->earnedBadgeKeys($this->stats(['perfect' => 150, 'streak' => 75]));
        $this->assertContains('perfect-150', $keys);
        $this->assertContains('streak-75', $keys);
    }

    public function test_improvement_and_practice_badges(): void
    {
        $keys = $this->service()->earnedBadgeKeys($this->stats(['gain' => 34, 'weeks' => 9, 'tests' => 120]));

        $this->assertSame(['improve-10', 'improve-20', 'improve-30', 'weeks-4', 'weeks-8', 'tests-50', 'tests-100'], $keys);
    }

    public function test_badge_names_use_both_languages(): void
    {
        $this->assertSame('Bilang (Numbers)', $this->service()->badgeInfo('stage-numbers')['fullName']);
        $this->assertSame('Tripulante ng Miyerkules (Wednesday Crew)', $this->service()->badgeInfo('weeks-8')['fullName']);
        $this->assertSame('Practiced in 8 different weeks', $this->service()->badgeInfo('weeks-8')['detail']);
        $this->assertSame('Tumpak (Spot On)', $this->service()->badgeInfo('perfect-1')['fullName']);
        $this->assertSame('Parola (Lighthouse)', $this->service()->badgeInfo('parola-75')['fullName']);
    }

    public function test_stats_from_real_tests(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, ['wpm' => 20, 'accuracy' => 96], daysAgo: 21);   // first test
        $this->saveTest($member, ['wpm' => 30, 'accuracy' => 97, 'mistakes' => 0], daysAgo: 14);
        $this->saveTest($member, ['wpm' => 45, 'accuracy' => 80], daysAgo: 7);    // breaks the streak, not accurate enough to be the best
        $this->saveTest($member, ['wpm' => 38, 'accuracy' => 98, 'mistakes' => 0, 'level' => 5, 'passed' => true]);

        $stats = $this->service()->badgeStats($member->typingResults);

        $this->assertSame(38, $stats['bestWpm']);
        $this->assertSame(18, $stats['gain']);    // 38 - 20
        $this->assertSame(5, $stats['reached']);
        $this->assertSame(2, $stats['perfect']);
        $this->assertSame(2, $stats['streak']);
        $this->assertSame(4, $stats['weeks']);
        $this->assertFalse($stats['perfectCode']);
    }

    public function test_older_tests_without_a_mistake_count_are_never_perfect(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, ['accuracy' => 100, 'mistakes' => null]);

        $this->assertSame(0, $this->service()->badgeStats($member->typingResults)['perfect']);
    }

    // --- Saving badges ---

    public function test_badges_are_saved_once_and_never_taken_away(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, ['wpm' => 30, 'accuracy' => 95]);

        $new = $this->service()->syncBadges($member);
        $this->assertSame(['speed-15', 'speed-25'], $new->pluck('key')->all());

        // Checking again gives nothing new and saves nothing twice.
        $this->assertTrue($this->service()->syncBadges($member)->isEmpty());
        $this->assertSame(2, $member->badges()->count());

        // Even if the tests disappeared, the badges stay.
        $member->typingResults()->delete();
        $this->service()->syncBadges($member);
        $this->assertSame(2, $member->badges()->count());
    }

    public function test_finishing_a_test_announces_new_badges(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get('/typing');
        $test = session('typing');

        // A level-1 passage typed perfectly in 10 seconds, with no wrong keys: about 80–95 WPM.
        $length = mb_strlen($test['text']);
        $this->travel(10)->seconds();
        $this->post('/typing', ['typed' => $test['text'], 'keystrokes' => $length, 'mistakes' => 0])
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'New badges:')
                && str_contains($status, 'Sagwan (Paddle)')
                && str_contains($status, 'Tumpak (Spot On)'));

        $this->assertTrue($member->badges()->where('badge', 'perfect-1')->exists());
    }

    // --- Pages ---

    public function test_the_profile_shows_earned_badges_and_next_goals(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, ['wpm' => 40, 'accuracy' => 95]);   // earned before badges existed: saved on opening the profile

        $this->actingAs($member)->get('/profile')
            ->assertOk()
            ->assertSee('Badges (3)')
            ->assertSee('Title:')
            ->assertSee('Mandaragat (Sailor)')
            ->assertSee('Next goals')
            ->assertSee('Timonel (Helmsman)')
            ->assertSee('40 / 45');

        $this->assertSame(3, $member->badges()->count());
    }

    public function test_a_member_without_tests_sees_an_empty_shelf_with_goals(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')
            ->assertSee('No badges yet.')
            ->assertSee('Sagwan (Paddle)')
            ->assertSee('0 / 15');
    }

    public function test_the_leaderboard_shows_speed_titles(): void
    {
        $member = User::factory()->create(['codename' => 'ByteBayani']);
        $this->saveTest($member, ['wpm' => 72, 'accuracy' => 95]);

        $this->actingAs(User::factory()->create())->get('/leaderboard')->assertSee('Kapitan (Captain)');
    }

    public function test_the_adviser_sees_a_members_badges_and_new_badges_this_week(): void
    {
        $adviser = User::factory()->create(['role' => 'adviser', 'codename' => null]);
        $ana = User::factory()->create(['first_name' => 'Ana', 'last_name' => 'Reyes']);
        $ana->badges()->create(['badge' => 'speed-45', 'earned_at' => now()->subDays(2)]);
        $ana->badges()->create(['badge' => 'weeks-4', 'earned_at' => now()->subDays(20)]);   // too old for "this week"

        $this->actingAs($adviser)->get('/adviser')
            ->assertSee('New badges this week')
            ->assertSee('Timonel (Helmsman)')
            ->assertDontSee('Tripulante ng Miyerkules');

        $this->actingAs($adviser)->get("/adviser/members/{$ana->id}")
            ->assertSee('Timonel (Helmsman)')
            ->assertSee('Tripulante ng Miyerkules (Wednesday Crew)');
    }

    public function test_deleting_a_member_deletes_their_badges(): void
    {
        $member = User::factory()->create();
        $member->badges()->create(['badge' => 'speed-15', 'earned_at' => now()]);

        $member->delete();

        $this->assertSame(0, UserBadge::count());
    }
}
