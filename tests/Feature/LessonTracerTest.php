<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ▶ Watch it run (Step 13c): the lesson's example, one step at a time.
 * The steps are written by hand in the lesson files; nothing runs any code.
 * Uses the real lesson files in resources/lessons.
 */
class LessonTracerTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CodeBarkadaService
    {
        return app(CodeBarkadaService::class);
    }

    /** A member who has finished lesson 1-1, so lesson 1-2 (the one with variables) is open. */
    private function memberOnLesson2(string $track = 'py'): User
    {
        $member = User::factory()->create(['track' => $track]);
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);

        return $member;
    }

    public function test_boxes_and_output_carry_forward_from_step_to_step(): void
    {
        $steps = $this->service()->lesson('1-2', 'py')['trace'];

        // Step 0 (nothing has run) plus one step per line that runs.
        $this->assertCount(5, $steps);
        $this->assertNull($steps[0]['line']);
        $this->assertSame([], $steps[0]['boxes']);
        $this->assertSame([], $steps[0]['output']);

        // Step 2: the school box is still there, and only members changed.
        $this->assertSame([
            ['name' => 'school', 'value' => '"PSHS Caraga"', 'changed' => false, 'was' => null],
            ['name' => 'members', 'value' => '24', 'changed' => true, 'was' => null],
        ], $steps[2]['boxes']);

        // Step 3: members = members + 1 replaces 24 with 25, and the page shows the old value too.
        $this->assertSame(['name' => 'members', 'value' => '25', 'changed' => true, 'was' => '24'], $steps[3]['boxes'][1]);
        $this->assertFalse($steps[3]['printed']);

        // Step 4: print adds a line of output; the boxes stay as they were.
        $this->assertSame(['PSHS Caraga has 25 members'], $steps[4]['output']);
        $this->assertTrue($steps[4]['printed']);
        $this->assertSame(['school' => false, 'members' => false], array_column($steps[4]['boxes'], 'changed', 'name'));
    }

    public function test_back_and_step_stop_at_the_ends(): void
    {
        $steps = $this->service()->lesson('1-1', 'cpp')['trace'];

        $this->assertSame([null, 1], [$steps[0]['back'], $steps[0]['forward']]);
        $this->assertSame([1, 3], [$steps[2]['back'], $steps[2]['forward']]);
        $this->assertSame([3, null], [$steps[4]['back'], $steps[4]['forward']]);
    }

    public function test_the_step_in_the_address_is_kept_in_range(): void
    {
        $service = $this->service();
        $steps = $service->lesson('1-2', 'py')['trace'];

        $this->assertSame(3, $service->traceStep($steps, 3)['number']);
        $this->assertSame(4, $service->traceStep($steps, 99)['number']);   // past the end: the last step
        $this->assertSame(0, $service->traceStep($steps, -5)['number']);   // before the start: step 0
        $this->assertNull($service->traceStep([], 2));                     // a lesson without a trace
    }

    /** Catches typing mistakes in the lesson files, for every lesson and both tracks. */
    public function test_every_trace_points_at_real_lines_and_prints_the_examples_output(): void
    {
        $service = $this->service();

        foreach ($service->lessonOrder() as $slug) {
            foreach (['py', 'cpp'] as $track) {
                $lesson = $service->lesson($slug, $track);
                if ($lesson['trace'] === []) {
                    continue;
                }

                $lines = $lesson['example']['lines'];
                foreach (array_slice($lesson['trace'], 1) as $step) {
                    $where = "Lesson {$slug} ({$track}), step {$step['number']}";
                    $this->assertIsInt($step['line'], "{$where} needs a 'line'.");
                    $this->assertArrayHasKey($step['line'] - 1, $lines, "{$where} points at line {$step['line']}, but the example has ".count($lines).' lines.');
                    $this->assertNotSame('', trim($lines[$step['line'] - 1]), "{$where} points at a blank line.");
                    $this->assertNotEmpty($step['note'], "{$where} needs a 'note'.");
                }

                $this->assertSame(
                    $lesson['example']['output'],
                    implode("\n", end($lesson['trace'])['output']),
                    "Lesson {$slug} ({$track}): the trace's prints don't add up to the example's output.",
                );
            }
        }
    }

    public function test_the_page_starts_at_step_0(): void
    {
        $this->actingAs($this->memberOnLesson2())->get('/learn/1-2')
            ->assertOk()
            ->assertSee('Watch it run')
            ->assertSee('Nothing has run yet')
            ->assertSee('No variables yet')
            ->assertSee('Nothing printed yet')
            ->assertDontSee('is-running')
            ->assertSee(route('learn.show', ['lesson' => '1-2', 'step' => 1]).'#watch', false)
            // Restart and Back are turned off at the start: no link back to step 0 yet.
            ->assertDontSee(route('learn.show', '1-2').'#watch', false);
    }

    public function test_the_page_shows_the_step_in_the_address(): void
    {
        $this->actingAs($this->memberOnLesson2())->get('/learn/1-2?step=3')
            ->assertOk()
            ->assertSee('Step 3 of 4 · line 3')
            ->assertSee('<span class="code-line is-running">members = members + 1</span>', false)
            ->assertSee('The right side runs first')
            ->assertSee('<span class="visually-hidden">was </span>24</s>', false)
            ->assertSee(route('learn.show', ['lesson' => '1-2', 'step' => 2]).'#watch', false)
            ->assertSee(route('learn.show', ['lesson' => '1-2', 'step' => 4]).'#watch', false)
            ->assertSee(route('learn.show', '1-2').'#watch', false);
    }

    public function test_the_last_step_shows_the_output_and_turns_step_off(): void
    {
        $this->actingAs($this->memberOnLesson2('cpp'))->get('/learn/1-2?step=99')
            ->assertOk()
            ->assertSee('Step 6 of 6 · line 10')
            ->assertSee('The program has finished')
            // The output panel (not the exercise's "It should print" panel, which has the same text).
            ->assertSee('<pre class="code-output tracer-output"><span class="">PSHS Caraga has 25 members</span></pre>', false)
            ->assertDontSee('step=7');
    }

    public function test_a_step_that_is_not_a_number_shows_step_0(): void
    {
        $this->actingAs($this->memberOnLesson2())->get('/learn/1-2?step=abc')
            ->assertOk()
            ->assertSee('Nothing has run yet');
    }
}
