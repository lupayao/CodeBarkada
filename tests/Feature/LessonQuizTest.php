<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 🧠 Check yourself (Step 13d-3): multiple-choice questions at the end of a lesson.
 * Uses the real lesson files in resources/lessons.
 */
class LessonQuizTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CodeBarkadaService
    {
        return app(CodeBarkadaService::class);
    }

    public function test_every_quiz_in_the_lesson_files_is_complete(): void
    {
        $service = $this->service();

        foreach ($service->lessonOrder() as $slug) {
            $file = require resource_path("lessons/{$slug}.php");

            foreach (['py', 'cpp'] as $track) {
                foreach ($service->forTrack($file['quiz'] ?? [], $track) as $n => $question) {
                    $where = "{$slug} ({$track}) question ".($n + 1);
                    $this->assertNotEmpty($question['question'], "{$where}: no question");
                    $this->assertGreaterThanOrEqual(2, count($question['choices']), "{$where}: needs 2 or more choices");
                    $this->assertIsInt($question['answer'], "{$where}: 'answer' must be a number");
                    $this->assertArrayHasKey($question['answer'], array_values($question['choices']), "{$where}: 'answer' is not one of the choices");
                    $this->assertNotEmpty($question['why'] ?? null, "{$where}: no explanation");
                    $this->assertSame(count($question['choices']), count(array_unique($question['choices'])), "{$where}: two choices are the same");
                }
            }
        }
    }

    public function test_the_page_gets_the_questions_without_answers_or_explanations(): void
    {
        foreach (['py', 'cpp'] as $track) {
            $quiz = $this->service()->lesson('1-1', $track)['quiz'];

            $this->assertCount(3, $quiz);
            $this->assertSame(1, $quiz[0]['number']);
            $this->assertSame(3, $quiz[0]['total']);
            $this->assertSame(['letter' => 'A', 'text' => 'Hi NOI.PH'], $quiz[0]['choices'][0]);
            $this->assertSame('C', $quiz[0]['choices'][2]['letter']);
            $this->assertTrue($quiz[0]['output']);

            foreach ($quiz as $question) {
                $this->assertArrayNotHasKey('answer', $question);
                $this->assertArrayNotHasKey('why', $question);
            }
        }
    }

    public function test_questions_and_code_follow_the_track(): void
    {
        $py = $this->service()->lesson('1-2', 'py')['quiz'][2];
        $cpp = $this->service()->lesson('1-2', 'cpp')['quiz'][2];

        $this->assertSame(['print("Score:", 90)'], $py['code']);
        $this->assertSame(['cout << "Score:" << 90 << "\n";'], $cpp['code']);
        // A question without code has none.
        $this->assertNull($this->service()->lesson('1-1', 'py')['quiz'][1]['code']);
    }

    public function test_the_lesson_page_shows_the_quiz(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']))->get('/learn/1-1')
            ->assertOk()
            ->assertSee('🧠 Check yourself')
            ->assertSee('Question 1 of 3')
            ->assertSee('name="choice"', false)
            ->assertSee('Answer: 5')
            ->assertSee('<pre class="quiz-output">Hi'."\n".'NOI.PH</pre>', false)
            // The explanations stay on the server.
            ->assertDontSee('Extra words like')
            ->assertDontSee('NOI.PH</code> starts on a new line', false);
    }

    /* ---- Checking and saving (step 2) ---- */

    public function test_a_right_first_answer_is_saved_and_explained(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $this->actingAs($member);

        // Question 2 of lesson 1-1: the right answer is C (choice 2).
        $this->post('/learn/1-1/quiz/2', ['choice' => 2])->assertRedirect('/learn/1-1#quiz-2');

        $this->get('/learn/1-1')
            ->assertSee('✓ Right on the first try')
            ->assertSee('✓ Right!')
            ->assertSee('Extra words like', false)          // the explanation now shows
            ->assertSee('quiz-choice is-right', false);

        $row = $member->lessonQuizAnswers()->sole();
        $this->assertSame([2, true, 2], [$row->first_choice, $row->first_right, $row->last_choice]);
    }

    public function test_a_wrong_answer_can_be_tried_again_but_the_first_one_counts(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $this->actingAs($member);

        $this->post('/learn/1-1/quiz/2', ['choice' => 0]);
        $this->get('/learn/1-1')
            ->assertSee('Not quite')
            ->assertSee('quiz-choice is-wrong', false)
            ->assertDontSee('Extra words like');           // no explanation yet: it would give the answer away

        $this->post('/learn/1-1/quiz/2', ['choice' => 2]);
        $this->get('/learn/1-1')
            ->assertSee('✓ Answered')
            ->assertDontSee('Right on the first try')
            ->assertSee('Extra words like');

        $row = $member->lessonQuizAnswers()->sole();
        $this->assertSame([0, false, 2], [$row->first_choice, $row->first_right, $row->last_choice]);

        // Once right, the question is done: another answer changes nothing.
        $this->post('/learn/1-1/quiz/2', ['choice' => 1]);
        $this->assertSame(2, $row->fresh()->last_choice);
    }

    public function test_the_right_answer_follows_the_track(): void
    {
        // Question 1 of lesson 1-1: C for Python (two lines), B for C++ (no "\n", so they stick together).
        $py = User::factory()->create(['track' => 'py']);
        $cpp = User::factory()->create(['track' => 'cpp']);

        $this->actingAs($py)->post('/learn/1-1/quiz/1', ['choice' => 2]);
        $this->actingAs($cpp)->post('/learn/1-1/quiz/1', ['choice' => 2]);

        $this->assertTrue($py->lessonQuizAnswers()->sole()->first_right);
        $this->assertFalse($cpp->lessonQuizAnswers()->sole()->first_right);
    }

    public function test_check_without_an_answer_saves_nothing(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $this->post('/learn/1-1/quiz/2')->assertRedirect('/learn/1-1#quiz-2');
        $this->get('/learn/1-1')->assertSee('Pick an answer first');

        $this->post('/learn/1-1/quiz/2', ['choice' => 7]);      // not one of the choices
        $this->assertDatabaseCount('lesson_quiz_answers', 0);
    }

    public function test_locked_and_unknown_questions(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/learn/1-2/quiz/1', ['choice' => 1])->assertRedirect('/learn');
        $this->post('/learn/1-1/quiz/9', ['choice' => 1])->assertNotFound();
        $this->post('/learn/99-1/quiz/1', ['choice' => 1])->assertNotFound();
        $this->post('/learn/1-1/quiz/1', ['choice' => 'abc'])->assertSessionHasErrors('choice');
        $this->assertDatabaseCount('lesson_quiz_answers', 0);
    }

    public function test_each_member_sees_only_their_own_answers(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']))->post('/learn/1-1/quiz/2', ['choice' => 2]);

        $this->actingAs(User::factory()->create(['track' => 'py']))->get('/learn/1-1')
            ->assertDontSee('Right on the first try')
            ->assertDontSee('Extra words like');
    }

    public function test_the_quiz_does_not_block_finishing(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $this->actingAs($member);

        $this->post('/learn/1-1/check/1', ['answers' => ['print']]);
        $this->post('/learn/1-1/check/2', ['answers' => ['print', '"Cleared!"']]);

        // No quiz answers at all, and the lesson can still be finished.
        $this->post('/learn/1-1/finish')->assertRedirect('/learn/1-2');
    }

    /* ---- Checking without reloading: lesson.js asks for JSON (step 3) ---- */

    public function test_a_javascript_check_gets_the_fresh_question_card(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        // Wrong: the card comes back marked, with no explanation yet.
        $html = $this->postJson('/learn/1-1/quiz/2', ['choice' => 0])->assertOk()->json('html');
        $this->assertStringStartsWith('<form', trim($html));
        $this->assertStringContainsString('id="quiz-2"', $html);
        $this->assertStringContainsString('data-quiz', $html);
        $this->assertStringContainsString('Not quite', $html);
        $this->assertStringContainsString('quiz-choice is-wrong', $html);
        $this->assertStringNotContainsString('quiz-why', $html);

        // Right: locked, with the explanation.
        $html = $this->postJson('/learn/1-1/quiz/2', ['choice' => 2])->assertOk()->json('html');
        $this->assertStringContainsString('✓ Answered', $html);
        $this->assertStringContainsString('quiz-why', $html);
        $this->assertStringContainsString('disabled', $html);
    }

    public function test_a_javascript_check_without_an_answer_asks_for_one(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']));

        $html = $this->postJson('/learn/1-1/quiz/1')->assertOk()->json('html');
        $this->assertStringContainsString('Pick an answer first', $html);
        $this->assertDatabaseCount('lesson_quiz_answers', 0);
    }

    public function test_javascript_quiz_checks_follow_the_same_rules(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/learn/1-2/quiz/1', ['choice' => 1])->assertRedirect('/learn');
        $this->postJson('/learn/1-1/quiz/9', ['choice' => 1])->assertNotFound();
        $this->postJson('/learn/1-1/quiz/1', ['choice' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('choice');
    }

    public function test_the_screen_reader_area_is_on_every_lesson_page(): void
    {
        // It sits outside the exercises, so the quiz can use it too.
        $page = $this->actingAs(User::factory()->create())->get('/learn/1-1')->getContent();

        $this->assertSame(1, substr_count($page, 'data-exercise-news'));
        $this->assertGreaterThan(strpos($page, 'id="quiz"'), strpos($page, 'data-exercise-news'));
    }

    public function test_the_page_sections_are_numbered_in_order(): void
    {
        $sections = $this->service()->lesson('1-1', 'py')['sections'];

        $this->assertSame(['watch', 'explain', 'practice', 'quiz', 'remember', 'more'], array_keys($sections));
        $this->assertSame(4, $sections['quiz']['number']);
        $this->assertSame(5, $sections['remember']['number']);

        $this->actingAs(User::factory()->create(['track' => 'py']))->get('/learn/1-1')
            ->assertSee('href="#quiz"', false)
            ->assertSee('5 · Remember');
    }
}
