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

                // The trace's 'read's use up exactly the example's input: no more, no less.
                $this->assertSame(
                    count($lesson['example']['inputLines'] ?? []),
                    end($lesson['trace'])['inputRead'],
                    "Lesson {$slug} ({$track}): the trace's 'read's don't add up to the example's input lines.",
                );
                if ($lesson['example']['input'] === null) {
                    $this->assertNull(end($lesson['trace'])['input'], "Lesson {$slug} ({$track}) reads input but has no 'input'.");
                }
            }
        }
    }

    /**
     * The page draws every step and hides all but one (so tracer.js can switch steps without reloading).
     * Returns the HTML of the one step that is not hidden, and checks there is exactly one.
     */
    private function visibleStep(string $page): string
    {
        $dom = \Dom\HTMLDocument::createFromString($page, LIBXML_NOERROR);
        $visible = $dom->querySelectorAll('.tracer-step:not([hidden])');
        $this->assertCount(1, $visible, 'Exactly one step of the tracer should be visible.');

        return $dom->saveHtml($visible->item(0));
    }

    public function test_the_page_draws_every_step_and_shows_only_one(): void
    {
        $page = $this->actingAs($this->memberOnLesson2())->get('/learn/1-2?step=2')->assertOk()->getContent();

        // Steps 0 to 4 are all in the page; only step 2 is visible.
        $this->assertSame(5, substr_count($page, 'class="tracer-step"'));
        $this->assertStringContainsString('<div class="tracer" data-current="2">', $page);
        $this->assertStringContainsString('data-step="2">', $this->visibleStep($page));
    }

    /** Play / Pause need tracer.js, so they start hidden: a page without JavaScript has no buttons that do nothing. */
    public function test_the_play_controls_start_hidden_and_tracer_js_is_loaded(): void
    {
        $page = $this->actingAs($this->memberOnLesson2())->get('/learn/1-2')->assertOk()->getContent();
        $dom = \Dom\HTMLDocument::createFromString($page, LIBXML_NOERROR);

        $player = $dom->querySelector('.tracer-player');
        $this->assertNotNull($player);
        $this->assertTrue($player->hasAttribute('hidden'));
        $this->assertNotNull($player->querySelector('button[data-tracer-play]'));
        $this->assertSame('1200', $player->querySelector('input[name="tracer-speed"]:checked')->getAttribute('value'));

        // One place for screen readers to hear each step's note (not one per step).
        $this->assertCount(1, $dom->querySelectorAll('.tracer [aria-live]'));
        $this->assertStringContainsString(asset('js/tracer.js'), $page);
    }

    public function test_the_page_starts_at_step_0(): void
    {
        $page = $this->actingAs($this->memberOnLesson2())->get('/learn/1-2')
            ->assertOk()
            ->assertSee('Watch it run')
            ->getContent();
        $step = $this->visibleStep($page);

        $this->assertStringContainsString('Nothing has run yet', $step);
        $this->assertStringContainsString('No variables yet', $step);
        $this->assertStringContainsString('Nothing printed yet', $step);
        $this->assertStringNotContainsString('is-running', $step);
        $this->assertStringContainsString(e(route('learn.show', ['lesson' => '1-2', 'step' => 1])).'#watch', $step);
        // Restart and Back are turned off at the start: no link back to step 0 yet.
        $this->assertStringNotContainsString(route('learn.show', '1-2').'#watch', $step);
    }

    public function test_the_page_shows_the_step_in_the_address(): void
    {
        $page = $this->actingAs($this->memberOnLesson2())->get('/learn/1-2?step=3')->assertOk()->getContent();
        $step = $this->visibleStep($page);

        $this->assertStringContainsString('Step 3 of 4 · line 3', $step);
        $this->assertStringContainsString('<span class="code-line is-running">members = members + 1</span>', $step);
        $this->assertStringContainsString('The right side runs first', $step);
        $this->assertStringContainsString('<span class="visually-hidden">was </span>24</s>', $step);
        $this->assertStringContainsString(e(route('learn.show', ['lesson' => '1-2', 'step' => 2])).'#watch" data-go="2"', $step);
        $this->assertStringContainsString(e(route('learn.show', ['lesson' => '1-2', 'step' => 4])).'#watch" data-go="4"', $step);
        $this->assertStringContainsString(route('learn.show', '1-2').'#watch" data-go="0"', $step);
    }

    public function test_the_last_step_shows_the_output_and_turns_step_off(): void
    {
        $page = $this->actingAs($this->memberOnLesson2('cpp'))->get('/learn/1-2?step=99')
            ->assertOk()
            ->assertDontSee('step=7')
            ->getContent();
        $step = $this->visibleStep($page);

        $this->assertStringContainsString('Step 6 of 6 · line 10', $step);
        $this->assertStringContainsString('The program has finished', $step);
        $this->assertStringContainsString('<pre class="code-output tracer-output"><span class="">PSHS Caraga has 25 members</span></pre>', $step);
    }

    /* ---- The Input panel (Step 13f-1) ---- */

    /** A member who has finished Island 1, so lesson 2-1 (Reading input) is open. */
    private function memberOnIsland2(string $track = 'py'): User
    {
        $member = User::factory()->create(['track' => $track]);
        foreach (['1-1', '1-2'] as $slug) {
            $member->lessonProgress()->create(['lesson' => $slug, 'completed_at' => now()]);
        }

        return $member;
    }

    public function test_each_step_knows_which_input_lines_were_read(): void
    {
        $steps = $this->service()->lesson('2-1', 'py')['trace'];
        $states = fn (array $step) => array_column($step['input'], 'state', 'text');

        $this->assertSame(['Ana' => 'waiting', '12' => 'waiting'], $states($steps[0]));
        $this->assertSame(['Ana' => 'new', '12' => 'waiting'], $states($steps[1]));
        $this->assertSame(['Ana' => 'read', '12' => 'new'], $states($steps[2]));
        $this->assertSame(['Ana' => 'read', '12' => 'read'], $states($steps[4]));
        $this->assertSame([0, 1, 2, 2], [$steps[0]['inputRead'], $steps[1]['inputRead'], $steps[2]['inputRead'], $steps[4]['inputRead']]);

        // A program without input has no Input panel at all.
        $this->assertNull($this->service()->lesson('1-1', 'py')['trace'][1]['input']);
    }

    public function test_the_page_shows_the_input_panel(): void
    {
        $page = $this->actingAs($this->memberOnIsland2('cpp'))->get('/learn/2-1?step=4')->assertOk()->getContent();
        $step = $this->visibleStep($page);

        // cpp step 4 is cin >> name (line 8): the first line was just read, the second waits.
        $this->assertStringContainsString('1 of 2 lines read', $step);
        $this->assertStringContainsString('<span class="is-new">Ana<span class="visually-hidden"> (just read)</span></span>', $step);
        $this->assertStringContainsString('<span class="is-waiting">12<span class="visually-hidden"> (not read yet)</span></span>', $step);

        // Lesson 1-2 reads nothing: no Input panel.
        $other = $this->actingAs($this->memberOnLesson2())->get('/learn/1-2?step=2')->getContent();
        $this->assertStringNotContainsString('tracer-input', $this->visibleStep($other));
    }

    public function test_an_exercise_that_reads_input_shows_it(): void
    {
        $this->actingAs($this->memberOnIsland2())->get('/learn/2-1')
            ->assertOk()
            ->assertSee('<pre class="code-output code-input">21</pre>', false);
    }

    public function test_a_step_that_is_not_a_number_shows_step_0(): void
    {
        $page = $this->actingAs($this->memberOnLesson2())->get('/learn/1-2?step=abc')->assertOk()->getContent();

        $this->assertStringContainsString('Nothing has run yet', $this->visibleStep($page));
    }
}
