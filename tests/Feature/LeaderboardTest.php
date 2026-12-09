<?php

namespace Tests\Feature;

use App\Models\TypingResult;
use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Typing results for the adviser (summary, dashboard, members list)
 * and the typing leaderboard.
 */
class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private function adviser(): User
    {
        return User::factory()->create(['role' => 'adviser', 'codename' => null]);
    }

    /** Save one finished test for the member, $daysAgo days ago. */
    private function saveTest(User $member, int $wpm, int $accuracy, int $daysAgo = 0): TypingResult
    {
        $result = $member->typingResults()->create([
            'passage' => 'logic', 'wpm' => $wpm, 'accuracy' => $accuracy, 'duration_seconds' => 60,
        ]);
        $result->forceFill(['created_at' => now()->subDays($daysAgo)])->save();

        return $result;
    }

    // --- The rules (CodeBarkadaService) ---

    public function test_the_best_test_ignores_tests_below_85_percent_accuracy(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, 90, 70);   // fast but careless: doesn't count
        $this->saveTest($member, 40, 85);
        $this->saveTest($member, 35, 99);

        $best = app(CodeBarkadaService::class)->bestTypingResult($member->typingResults);

        $this->assertSame(40, $best->wpm);
    }

    public function test_the_summary_of_a_members_tests(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, 10, 50, daysAgo: 9);   // older than the last 5: not in the average
        foreach ([20, 30, 40, 50, 60] as $i => $wpm) {
            $this->saveTest($member, $wpm, 90, daysAgo: 5 - $i);
        }

        $summary = app(CodeBarkadaService::class)->typingSummary($member->typingResults);

        $this->assertSame(6, $summary['count']);
        $this->assertSame(60, $summary['best']->wpm);
        $this->assertSame(40, $summary['averageWpm']);
        $this->assertSame(90, $summary['averageAccuracy']);
        $this->assertSame(60, $summary['recent']->first()->wpm);   // newest first
    }

    public function test_the_summary_of_a_member_without_tests(): void
    {
        $summary = app(CodeBarkadaService::class)->typingSummary(collect());

        $this->assertSame(0, $summary['count']);
        $this->assertNull($summary['best']);
        $this->assertNull($summary['averageWpm']);
        $this->assertNull($summary['lastTestedAt']);
    }

    public function test_ranking_order_and_tie_rules(): void
    {
        $slow = User::factory()->create(['codename' => 'Slow']);
        $tieEarly = User::factory()->create(['codename' => 'TieEarly']);
        $tieLate = User::factory()->create(['codename' => 'TieLate']);
        $tieAccurate = User::factory()->create(['codename' => 'TieAccurate']);
        $fast = User::factory()->create(['codename' => 'Fast']);
        $careless = User::factory()->create(['codename' => 'Careless']);
        User::factory()->create(['codename' => 'NoTests']);

        $this->saveTest($slow, 20, 95);
        $this->saveTest($tieEarly, 50, 90, daysAgo: 3);
        $this->saveTest($tieLate, 50, 90, daysAgo: 1);
        $this->saveTest($tieAccurate, 50, 98);
        $this->saveTest($fast, 70, 88);
        $this->saveTest($careless, 120, 60);

        $board = app(CodeBarkadaService::class)->typingLeaderboard(
            User::where('role', 'member')->with('typingResults')->get(), $tieLate
        );

        $this->assertSame(
            ['Fast', 'TieAccurate', 'TieEarly', 'TieLate', 'Slow'],
            $board['rows']->map(fn ($row) => $row['member']->codename)->all()
        );
        $this->assertSame([1, 2, 3, 4, 5], $board['rows']->pluck('rank')->all());
        $this->assertSame(5, $board['total']);
        $this->assertSame(4, $board['mine']['rank']);
    }

    public function test_a_higher_level_ranks_above_a_faster_typist(): void
    {
        $steady = User::factory()->create(['codename' => 'Steady']);
        $speedy = User::factory()->create(['codename' => 'Speedy']);
        $steady->typingResults()->create(['passage' => 'numbers', 'level' => 12, 'wpm' => 45, 'accuracy' => 95, 'duration_seconds' => 60, 'passed' => true]);
        $this->saveTest($speedy, 90, 95);   // fast, but only practice tests (level 0)

        $board = app(CodeBarkadaService::class)->typingLeaderboard(User::where('role', 'member')->with('typingResults')->get());

        $this->assertSame(['Steady', 'Speedy'], $board['rows']->map(fn ($row) => $row['member']->codename)->all());
        $this->assertSame(12, $board['rows']->first()['level']);
    }

    // --- The leaderboard page ---

    public function test_members_and_the_adviser_can_open_the_leaderboard(): void
    {
        $this->get('/leaderboard')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/leaderboard')->assertOk()->assertSee('Leaderboard');
        $this->actingAs($this->adviser())->get('/leaderboard')->assertOk();

        $fresh = User::factory()->newMember()->create(['must_change_password' => false]);
        $this->actingAs($fresh)->get('/leaderboard')->assertRedirect('/welcome');
    }

    public function test_the_leaderboard_shows_codenames_never_real_names(): void
    {
        $ana = User::factory()->create(['first_name' => 'Ana', 'last_name' => 'Reyes', 'codename' => 'ByteBayani']);
        $this->saveTest($ana, 45, 96);

        $this->actingAs(User::factory()->create())->get('/leaderboard')
            ->assertSee('ByteBayani')
            ->assertSee('45')
            ->assertSee('96%')
            ->assertDontSee('Reyes');
    }

    public function test_a_member_sees_their_own_rank_even_outside_the_top_20(): void
    {
        foreach (range(1, 21) as $i) {
            $this->saveTest(User::factory()->create(), 100 - $i, 95);
        }
        $me = User::factory()->create(['codename' => 'LastPlace']);
        $this->saveTest($me, 10, 90);

        $this->actingAs($me)->get('/leaderboard')
            ->assertSee('Your rank: #22 of 22')
            ->assertSee('Showing the top 20 of 22 ranked members.')
            ->assertDontSee('LastPlace</span>', false);
    }

    public function test_an_unranked_member_is_invited_to_take_a_test(): void
    {
        $this->actingAs(User::factory()->create())->get('/leaderboard')
            ->assertSee("You're not ranked yet", false)
            ->assertSee(route('typing.show'));
    }

    /** One board for everyone: no grade filter, no Grade column, and a younger member can rank above an older one. */
    public function test_everyone_is_ranked_together_whatever_their_grade(): void
    {
        $seven = User::factory()->create(['codename' => 'SevenPro', 'grade' => '7']);
        $ten = User::factory()->create(['codename' => 'TenPro', 'grade' => '10']);
        $this->saveTest($seven, 60, 95);
        $this->saveTest($ten, 50, 95);

        $member = User::factory()->create();

        $this->actingAs($member)->get('/leaderboard')
            ->assertSee('Everyone sails on one board')
            ->assertSeeInOrder(['SevenPro', 'TenPro'])
            ->assertDontSee('All grades')
            ->assertDontSee('<th scope="col">Grade</th>', false);

        // An old link to a grade's board just shows everyone.
        $this->actingAs($member)->get('/leaderboard?grade=10')->assertSee('SevenPro')->assertSee('TenPro');
    }

    // --- Typing results on the adviser pages ---

    public function test_the_dashboard_shows_typing_numbers_and_top_typists(): void
    {
        $ana = User::factory()->create(['first_name' => 'Ana', 'last_name' => 'Reyes']);
        $ben = User::factory()->create();
        User::factory()->create();   // hasn't tested
        $this->saveTest($ana, 60, 95);
        $this->saveTest($ben, 40, 90);
        $this->saveTest($ben, 99, 50);   // not accurate enough to be his best

        $stats = app(CodeBarkadaService::class)->dashboard(User::where('role', 'member')->with('typingResults')->get());

        $this->assertSame(2, $stats['typing']['tested']);
        $this->assertSame(50, $stats['typing']['averageBestWpm']);   // (60 + 40) ÷ 2
        $this->assertSame('Ana Reyes', $stats['typing']['top']->first()['member']->fullName());

        $this->actingAs($this->adviser())->get('/adviser')->assertSee('Top 5 typists')->assertSee('Ana Reyes');
    }

    public function test_the_dashboard_runs_the_same_number_of_queries_for_any_club_size(): void
    {
        $adviser = $this->adviser();
        $countQueries = function () use ($adviser) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->actingAs($adviser)->get('/adviser')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->saveTest(User::factory()->create(), 30, 90);
        $small = $countQueries();

        foreach (range(1, 10) as $i) {
            $this->saveTest(User::factory()->create(), 30 + $i, 90);
        }

        $this->assertSame($small, $countQueries());
    }

    public function test_the_manage_page_shows_the_members_typing_results(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, 42, 97, daysAgo: 2);
        $this->saveTest($member, 38, 91);

        $this->actingAs($this->adviser())->get("/adviser/members/{$member->id}")
            ->assertSee('Typing results')
            ->assertSee('Best WPM')
            ->assertSee('42')
            ->assertSee('97% accuracy')
            ->assertSee('Last 2 tests');
    }

    public function test_the_manage_page_without_typing_tests(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->adviser())->get("/adviser/members/{$member->id}")->assertSee('No typing tests yet.');
    }

    public function test_the_members_list_shows_the_best_wpm(): void
    {
        $member = User::factory()->create();
        $this->saveTest($member, 57, 93);

        $this->actingAs($this->adviser())->get('/adviser/members')
            ->assertSee('Best WPM')
            ->assertSee('<td class="text-end">57</td>', false);
    }
}
