<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The member dashboard on Home: next steps, stat tiles, voyage strip,
 * WPM trend, closest badges and recent activity.
 */
class MemberDashboardTest extends TestCase
{
    use RefreshDatabase;

    /** Save a typing test for the member. */
    private function test(User $member, int $wpm, int $level = 1, bool $passed = false): void
    {
        $member->typingResults()->create([
            'passage' => 'x', 'level' => $level, 'wpm' => $wpm, 'accuracy' => 96,
            'duration_seconds' => 60, 'passed' => $passed,
        ]);
    }

    public function test_a_new_member_sees_where_to_start(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('Member dashboard')
            ->assertSee('1.1 Say hello: printing output')
            ->assertSee(route('learn.show', '1-1'))
            ->assertSee('Level 1 · Words')
            ->assertSee('Lessons finished')
            ->assertSee('Active weeks')
            ->assertSee('Your voyage')
            ->assertSee('Output and variables')
            ->assertSee('Take at least 2 typing tests')
            ->assertSee('Closest badges')
            ->assertSee('Nothing yet');
    }

    public function test_progress_shows_up_on_the_dashboard(): void
    {
        $member = User::factory()->create();
        $this->test($member, 20, 1, true);
        $this->test($member, 26, 2);
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);

        $this->actingAs($member)->get('/')
            ->assertOk()
            ->assertSee('1.2 Variables are labeled boxes')                 // next lesson
            ->assertSee('wpm-line')                                         // the chart is drawn
            ->assertSee('Show as a table')
            ->assertSee('Finished lesson 1.1 Say hello: printing output')   // activity
            ->assertSee('Typing level 2: 26 WPM, 96% accuracy');
    }

    public function test_after_the_last_lesson_the_map_is_suggested(): void
    {
        $member = User::factory()->create();
        foreach (['1-1', '1-2', '2-1', '2-2'] as $slug) {
            $member->lessonProgress()->create(['lesson' => $slug, 'completed_at' => now()]);
        }
        // Island 1 done: the next lesson is on Island 2.
        $this->actingAs($member)->get('/')->assertSee('2.3 Contest input: fast and big');

        // Every lesson on the path done (read from the files, so new lessons need no change here).
        foreach (array_diff(app(CodeBarkadaService::class)->lessonOrder(), ['1-1', '1-2', '2-1', '2-2']) as $slug) {
            $member->lessonProgress()->create(['lesson' => $slug, 'completed_at' => now()]);
        }
        $this->actingAs($member)->get('/')->assertSee('All lessons so far are done!');
    }

    public function test_the_wpm_trend_points(): void
    {
        $member = User::factory()->create();
        $service = app(CodeBarkadaService::class);

        $this->test($member, 30);
        $this->assertNull($service->wpmTrend($member->typingResults()->get(), 20));   // one test: no line yet

        $this->test($member, 45);
        $trend = $service->wpmTrend($member->typingResults()->get(), 20);

        // Scale goes to 50 (45 rounded up); first test on the left edge, last on the right.
        $this->assertSame([0, 25, 50], array_column($trend['grid'], 'label'));
        $this->assertEquals(44, $trend['points'][0]['x']);
        $this->assertEquals(584, $trend['points'][1]['x']);
        $this->assertEquals(29.6, $trend['points'][1]['y']);   // 12 + (1 − 45/50) × 176, rounded to 0.1
        $this->assertSame(20, $trend['target']['wpm']);

        // Only the last 10 tests are drawn.
        foreach (range(1, 12) as $i) {
            $this->test($member, 30 + $i);
        }
        $this->assertCount(10, $service->wpmTrend($member->typingResults()->get(), 20)['points']);
    }

    public function test_the_dashboard_does_not_run_one_query_per_test(): void
    {
        $member = User::factory()->create();
        $count = function () use ($member) {
            // First visit saves any newly earned badges; count the second one (only reads).
            $this->actingAs($member)->get('/');
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($member)->get('/')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->test($member, 20);
        $this->test($member, 22);
        $few = $count();
        foreach (range(1, 8) as $i) {
            $this->test($member, 22 + $i);
        }
        $this->assertSame($few, $count());
    }
}
