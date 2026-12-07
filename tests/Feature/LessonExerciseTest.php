<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fill-in-the-blank exercises (Step 13b): reading the blanks from the lesson files,
 * keeping the answers off the page, and checking answers on the server.
 * Uses the real lesson files in resources/lessons.
 */
class LessonExerciseTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CodeBarkadaService
    {
        return app(CodeBarkadaService::class);
    }

    public function test_the_page_gets_the_code_without_the_answers(): void
    {
        $exercises = $this->service()->lesson('1-1', 'py')['exercises'];

        $this->assertCount(2, $exercises);
        $this->assertSame(1, $exercises[0]['number']);
        $this->assertSame(1, $exercises[0]['blanks']);
        // "[?print?]("Hello, NOI.PH!")" becomes a box, then the rest of the line as plain text.
        $this->assertSame([[['blank' => 0, 'size' => 6], ['text' => '("Hello, NOI.PH!")']]], $exercises[0]['lines']);

        // Blanks are numbered across the whole exercise, not per line.
        $this->assertSame(2, $exercises[1]['blanks']);
        $this->assertSame(1, $exercises[1]['lines'][1][2]['blank']);

        // No answer or 'also' list reaches the page, in either track.
        foreach (['py', 'cpp'] as $track) {
            foreach ($this->service()->lesson('1-1', $track)['exercises'] as $exercise) {
                $this->assertStringNotContainsString('[?', json_encode($exercise));
                $this->assertArrayNotHasKey('also', $exercise);
            }
        }
    }

    public function test_exercises_follow_the_track(): void
    {
        $py = $this->service()->lesson('1-2', 'py')['exercises'][0];
        $cpp = $this->service()->lesson('1-2', 'cpp')['exercises'][0];

        $this->assertStringContainsString('Put 24', $py['task']);
        $this->assertStringContainsString('whole-number box', $cpp['task']);
        $this->assertSame('Which symbol means "put into the box"?', $py['hints'][0]);
        $this->assertSame('Which type holds whole numbers?', $cpp['hints'][0]);
    }

    public function test_right_and_wrong_answers(): void
    {
        $check = fn (array $typed) => $this->service()->checkExercise('1-1', 1, 'py', $typed);

        $this->assertSame(['marks' => [true], 'solved' => true], $check(['print']));
        $this->assertTrue($check(['  print '])['solved']);       // spaces at the ends don't count
        $this->assertFalse($check(['Print'])['solved']);         // capitals do
        $this->assertFalse($check([])['solved']);                // left empty
        $this->assertFalse($check([['print']])['solved']);       // not text at all

        // One mark per blank, so the page can color each box.
        $this->assertSame(
            ['marks' => [true, false], 'solved' => false],
            $this->service()->checkExercise('1-1', 2, 'py', ['print', 'Cleared!']),
        );
    }

    public function test_also_answers_count_too(): void
    {
        $service = $this->service();

        $this->assertTrue($service->checkExercise('1-1', 2, 'py', ['print', "'Cleared!'"])['solved']);
        $this->assertTrue($service->checkExercise('1-1', 2, 'cpp', ['endl', '"Cleared!"'])['solved']);
        $this->assertTrue($service->checkExercise('1-1', 2, 'cpp', ["'\\n'", '"Cleared!"'])['solved']);
        $this->assertTrue($service->checkExercise('1-2', 1, 'cpp', ['long long', 'members'])['solved']);

        // An 'also' answer only counts in its own track.
        $this->assertFalse($service->checkExercise('1-2', 1, 'py', ['long long', 'members'])['solved']);

        // Spaces inside the quotes matter: that is the point of this exercise.
        $this->assertTrue($service->checkExercise('1-2', 2, 'cpp', ['string', '" has "'])['solved']);
        $this->assertFalse($service->checkExercise('1-2', 2, 'cpp', ['string', '"has"'])['solved']);
    }

    public function test_an_unknown_exercise_gives_nothing(): void
    {
        $service = $this->service();

        $this->assertNull($service->checkExercise('1-1', 99, 'py', []));
        $this->assertNull($service->checkExercise('1-1', 0, 'py', []));
        $this->assertNull($service->checkExercise('99-1', 1, 'py', []));
        $this->assertNull($service->exerciseSolution('99-1', 1, 'py'));
    }

    public function test_show_answer_rule_and_solution(): void
    {
        $service = $this->service();

        $this->assertFalse($service->canShowAnswer(0));
        $this->assertFalse($service->canShowAnswer(1));
        $this->assertTrue($service->canShowAnswer(2));

        // The solution is the answer written in the lesson, not an 'also' one.
        $this->assertSame(['print', '"Cleared!"'], $service->exerciseSolution('1-1', 2, 'py'));
        $this->assertSame(['"\n"', '"Cleared!"'], $service->exerciseSolution('1-1', 2, 'cpp'));
    }

    /* ---- The lesson page (pieces 3 and 4) ---- */

    public function test_the_lesson_page_shows_the_boxes_but_not_the_answers(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']))->get('/learn/1-1')
            ->assertOk()
            ->assertSee('Fill in the blanks')
            ->assertSee('Exercise 1 of 2')
            ->assertSee('name="answers[0]"', false)
            ->assertSee(route('learn.check', ['1-1', 1]))
            ->assertSee('Hint 1')
            ->assertDontSee('[?', false)
            ->assertDontSee('"Cleared!"')     // an answer (it would show as &quot;Cleared!&quot;)
            ->assertDontSee('Show answer');

        $this->actingAs(User::factory()->create(['track' => 'cpp']))->get('/learn/1-1')
            ->assertOk()
            ->assertDontSee('std::cout')
            ->assertDontSee('endl');
    }

    public function test_a_right_check_marks_the_exercise_solved(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $this->post('/learn/1-1/check/1', ['answers' => ['print']])
            ->assertRedirect('/learn/1-1#exercise-1');

        $this->get('/learn/1-1')
            ->assertSee('✓ Solved')
            ->assertSee('All right. Well done!')
            ->assertSee('value="print"', false)
            ->assertSee('code-blank is-right', false);
    }

    public function test_a_wrong_check_keeps_what_you_typed_and_marks_each_box(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $this->post('/learn/1-1/check/2', ['answers' => ['print', 'Cleared!']]);

        $this->get('/learn/1-1')
            ->assertSee('1 of 2 right')
            ->assertSee('value="Cleared!"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('✓ Solved');
    }

    public function test_show_answer_appears_after_two_wrong_checks(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        // Asking too early changes nothing.
        $this->post('/learn/1-1/answer/1')->assertRedirect('/learn/1-1#exercise-1');
        $this->get('/learn/1-1')->assertDontSee('value="print"', false);

        // Empty checks don't count; wrong ones do.
        $this->post('/learn/1-1/check/1', ['answers' => ['']]);
        $this->post('/learn/1-1/check/1', ['answers' => ['   ']]);
        $this->get('/learn/1-1')->assertSee('Type your answers in the boxes first')->assertDontSee('Show answer');

        $this->post('/learn/1-1/check/1', ['answers' => ['Print']]);
        $this->get('/learn/1-1')->assertDontSee('Show answer');

        $this->post('/learn/1-1/check/1', ['answers' => ['say']]);
        $this->get('/learn/1-1')
            ->assertSee('Show answer')
            ->assertSee(route('learn.answer', ['1-1', 1]));

        // Now it fills in the answer.
        $this->post('/learn/1-1/answer/1')->assertRedirect('/learn/1-1#exercise-1');
        $this->get('/learn/1-1')
            ->assertSee('value="print"', false)
            ->assertSee('Answer shown')
            ->assertSee('code-blank is-shown', false)
            ->assertDontSee('>Show answer<', false);
    }

    public function test_each_lesson_and_exercise_keeps_its_own_progress(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $this->post('/learn/1-1/check/1', ['answers' => ['print']]);

        $this->get('/learn/1-1')->assertSee('value="print"', false);
        // Exercise 2 still starts empty.
        $this->assertStringContainsString('name="answers[0]" value=""', $this->get('/learn/1-1')->getContent());
    }

    public function test_locked_and_unknown_exercises(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/learn/1-2/check/1', ['answers' => ['=']])->assertRedirect('/learn');
        $this->post('/learn/1-2/answer/1')->assertRedirect('/learn');
        $this->post('/learn/1-1/check/9', ['answers' => ['x']])->assertNotFound();
        $this->post('/learn/1-1/answer/9')->assertNotFound();
        $this->post('/learn/99-1/check/1')->assertNotFound();
    }

    /* ---- Checking without reloading: lesson.js asks for JSON (piece 5) ---- */

    public function test_the_lesson_page_loads_lesson_js(): void
    {
        $this->actingAs(User::factory()->create())->get('/learn/1-1')
            ->assertSee(asset('js/lesson.js'))
            ->assertSee('data-exercise-news', false)
            ->assertSee('data-exercise', false);
    }

    public function test_a_javascript_check_gets_the_fresh_card_as_json(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $html = $this->postJson('/learn/1-1/check/2', ['answers' => ['print', 'Cleared!']])
            ->assertOk()
            ->json('html');

        $this->assertStringStartsWith('<form', trim($html));
        $this->assertStringContainsString('id="exercise-2"', $html);
        $this->assertStringContainsString('Exercise 2 of 2', $html);
        $this->assertStringContainsString('1 of 2 right', $html);
        $this->assertStringContainsString('value="Cleared!"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringNotContainsString('&quot;Cleared!&quot;', $html);   // the answer stays secret

        // The same progress shows on the full page too.
        $this->get('/learn/1-1')->assertSee('1 of 2 right');
    }

    public function test_a_javascript_show_answer_gets_the_filled_card(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $this->postJson('/learn/1-1/check/1', ['answers' => ['Print']]);
        $html = $this->postJson('/learn/1-1/check/1', ['answers' => ['say']])->json('html');
        $this->assertStringContainsString('Show answer', $html);

        $html = $this->postJson('/learn/1-1/answer/1')->assertOk()->json('html');
        $this->assertStringContainsString('value="print"', $html);
        $this->assertStringContainsString('Answer shown', $html);
    }

    public function test_javascript_checks_follow_the_same_rules(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/learn/1-2/check/1', ['answers' => ['=']])->assertRedirect('/learn');
        $this->postJson('/learn/1-1/check/9', ['answers' => ['x']])->assertNotFound();
        $this->postJson('/learn/1-1/check/1', ['answers' => [str_repeat('x', 201)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('answers.0');
    }

    public function test_answers_must_be_short_text(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/learn/1-1/check/1', ['answers' => [str_repeat('x', 201)]])->assertSessionHasErrors('answers.0');
        $this->post('/learn/1-1/check/1', ['answers' => 'print'])->assertSessionHasErrors('answers');
    }
}
