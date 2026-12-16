<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Lesson progress on the adviser's Manage page for one member (Step 13d-4):
 * lessons finished, exercises solved (and with help), quiz first tries, and the help-rate flag.
 * Uses the real lesson files: 1-1 and 1-2, each with 2 exercises and 3 questions.
 */
class AdviserLessonProgressTest extends TestCase
{
    use RefreshDatabase;

    private function adviser(): User
    {
        return User::factory()->create(['role' => 'adviser', 'codename' => null]);
    }

    private function service(): CodeBarkadaService
    {
        return app(CodeBarkadaService::class);
    }

    /** Save one solved exercise for the member: on their own, or only with help. */
    private function solved(User $member, string $lesson, int $exercise, bool $withHelp = false): void
    {
        $member->lessonExercises()->create([
            'lesson' => $lesson, 'exercise' => $exercise, 'last' => 'right', 'started_at' => now(),
            'solved_at' => now(), 'solo_at' => $withHelp ? null : now(),
        ]);
    }

    /** Save one quiz answer: right or wrong on the first try. */
    private function answered(User $member, string $lesson, int $question, bool $firstRight): void
    {
        $member->lessonQuizAnswers()->create([
            'lesson' => $lesson, 'question' => $question,
            'first_choice' => 0, 'first_right' => $firstRight, 'last_choice' => 0,
        ]);
    }

    public function test_the_help_rate_and_flag_rules(): void
    {
        $service = $this->service();

        $this->assertNull($service->helpRate(0, 0));
        $this->assertSame(25, $service->helpRate(4, 1));
        $this->assertSame(67, $service->helpRate(3, 2));

        // Too few solves: no flag yet, even at 100%.
        $this->assertFalse($service->isHelpFlagged(3, 3));
        // 4 or more solves: flagged only above 40%.
        $this->assertFalse($service->isHelpFlagged(5, 2));   // 40% exactly
        $this->assertTrue($service->isHelpFlagged(4, 2));    // 50%
        $this->assertFalse($service->isHelpFlagged(4, 1));   // 25%
    }

    public function test_the_report_counts_lessons_exercises_and_quiz_answers(): void
    {
        $member = User::factory()->create();
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);
        $this->solved($member, '1-1', 1);
        $this->solved($member, '1-1', 2, withHelp: true);
        $this->solved($member, '1-2', 1);
        $this->answered($member, '1-1', 1, true);
        $this->answered($member, '1-1', 2, false);
        // An exercise worked on but not solved doesn't count.
        $member->lessonExercises()->create(['lesson' => '1-2', 'exercise' => 2, 'last' => 'wrong', 'wrong' => 1, 'started_at' => now()]);

        $report = $this->service()->memberLessonReport($member);

        $this->assertSame(1, $report['finished']);
        // Every lesson on the path, and all their exercises (read from the files, so new lessons need no change here).
        $order = $this->service()->lessonOrder();
        $exercises = array_sum(array_map(fn ($slug) => count($this->service()->lesson($slug, 'py')['exercises']), $order));
        $this->assertSame(count($order), $report['total']);
        $this->assertSame([3, 1, $exercises], [$report['solved'], $report['withHelp'], $report['exercises']]);
        $this->assertSame([1, 2], [$report['firstRight'], $report['answered']]);
        $this->assertSame(33, $report['helpRate']);
        $this->assertFalse($report['flagged']);   // only 3 solves

        [$first, $second] = $report['lessons'];
        $this->assertSame(['1.1', 2, 1, 3], [$first['label'], $first['solved'], $first['withHelp'], $first['questions']]);
        $this->assertNotNull($first['finishedAt']);
        $this->assertNull($second['finishedAt']);
        $this->assertTrue($second['started']);
    }

    public function test_the_manage_page_shows_the_learning_path(): void
    {
        $member = User::factory()->create();
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => '2026-12-01 10:00:00']);
        $this->solved($member, '1-1', 1);
        $this->solved($member, '1-1', 2, withHelp: true);
        $this->answered($member, '1-1', 1, true);

        $this->actingAs($this->adviser())->get("/adviser/members/{$member->id}")
            ->assertOk()
            ->assertSee('Learning path')
            ->assertSee('Say hello: printing output')
            ->assertSee('Dec 1, 2026')
            ->assertSee('1 with help')
            ->assertSee('50%')
            ->assertSee('Not started')
            ->assertDontSee('Worth a talk');    // 50%, but only 2 solves
    }

    public function test_a_high_help_rate_is_flagged(): void
    {
        $member = User::factory()->create();
        $this->solved($member, '1-1', 1, withHelp: true);
        $this->solved($member, '1-1', 2, withHelp: true);
        $this->solved($member, '1-2', 1);
        $this->solved($member, '1-2', 2);

        $this->actingAs($this->adviser())->get("/adviser/members/{$member->id}")
            ->assertSee('⚑ Worth a talk: 50% solved with help');
    }

    public function test_a_member_with_no_lessons_yet(): void
    {
        $member = User::factory()->create();

        $this->actingAs($this->adviser())->get("/adviser/members/{$member->id}")
            ->assertSee('Learning path')
            ->assertSee('No lessons started yet.');
    }

    /* ---- The All members table (step 2) ---- */

    public function test_the_members_table_shows_lessons_and_help_rate(): void
    {
        $flagged = User::factory()->create(['first_name' => 'Ana', 'last_name' => 'Reyes']);
        $flagged->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);
        $this->solved($flagged, '1-1', 1, withHelp: true);
        $this->solved($flagged, '1-1', 2, withHelp: true);
        $this->solved($flagged, '1-2', 1, withHelp: true);
        $this->solved($flagged, '1-2', 2);                    // 3 of 4 with help: 75%

        $steady = User::factory()->create(['first_name' => 'Ben', 'last_name' => 'Cruz']);
        $this->solved($steady, '1-1', 1, withHelp: true);     // 1 of 1: 100%, but too few solves to flag

        User::factory()->create(['first_name' => 'Cara', 'last_name' => 'Lim']);   // nothing yet

        $page = $this->actingAs($this->adviser())->get('/adviser/members')
            ->assertOk()
            ->assertSee('Lessons')
            ->assertSee('Help rate')
            ->assertSee('1 of '.count($this->service()->lessonOrder()))
            ->assertSee('0 of '.count($this->service()->lessonOrder()))
            ->assertSee('⚑ 75%')
            ->assertSee('100%')
            ->getContent();

        $this->assertSame(1, substr_count($page, '⚑'));      // only Ana is flagged
    }

    public function test_the_members_table_runs_the_same_queries_for_any_club_size(): void
    {
        $adviser = $this->adviser();
        $count = function () use ($adviser) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($adviser)->get('/adviser/members')->assertOk();
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        $first = User::factory()->create();
        $this->solved($first, '1-1', 1);
        $before = $count();

        foreach (User::factory()->count(3)->create() as $member) {
            $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);
            $this->solved($member, '1-1', 1, withHelp: true);
        }

        $this->assertSame($before, $count());
    }

    public function test_the_report_runs_three_queries_however_much_is_done(): void
    {
        $member = User::factory()->create();
        $count = function () use ($member) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->service()->memberLessonReport($member);
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        $this->assertSame(3, $count());

        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);
        $this->solved($member, '1-1', 1);
        $this->solved($member, '1-2', 1, withHelp: true);
        $this->answered($member, '1-1', 1, true);
        $this->answered($member, '1-2', 1, false);

        $this->assertSame(3, $count());
    }
}
