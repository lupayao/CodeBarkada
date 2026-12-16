<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The learning path (Step 13a): the voyage map, lesson pages in the member's track,
 * and lessons that unlock in order. Uses the real lesson files in resources/lessons.
 */
class LearningPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_members_can_open_the_learning_path(): void
    {
        $this->get('/learn')->assertRedirect('/login');

        $adviser = User::factory()->create(['role' => 'adviser', 'codename' => null]);
        $this->actingAs($adviser)->get('/learn')->assertRedirect('/adviser');
    }

    public function test_the_map_shows_the_three_legs_and_the_first_lesson_open(): void
    {
        $this->actingAs(User::factory()->create())->get('/learn')
            ->assertOk()
            ->assertSee('Your voyage')
            ->assertSee('Learn to program')
            ->assertSee('Math and algorithms')
            ->assertSee('First-time competitor')
            ->assertSee('Output and variables')
            ->assertSee('0 of 5')
            ->assertSee(route('learn.show', '1-1'))
            ->assertDontSee(route('learn.show', '1-2'))   // locked: shown as text, not a link
            ->assertSee('Coming soon');
    }

    public function test_island_names_follow_the_track(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']))->get('/learn')->assertSee('Lists and strings');
        $this->actingAs(User::factory()->create(['track' => 'cpp']))->get('/learn')->assertSee('Arrays and strings');
    }

    public function test_a_lesson_shows_code_in_the_members_track(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'py']))->get('/learn/1-1')
            ->assertOk()
            ->assertSee('Say hello: printing output')
            ->assertSee('hello.py')
            ->assertSee('print(&quot;Mabuhay, CodeBarkada!&quot;)', false)
            ->assertDontSee('#include');

        $this->actingAs(User::factory()->create(['track' => 'cpp']))->get('/learn/1-1')
            ->assertOk()
            ->assertSee('hello.cpp')
            ->assertSee('#include &lt;iostream&gt;', false)
            ->assertSee('cout');
    }

    public function test_a_locked_lesson_sends_you_back_to_the_map(): void
    {
        $this->actingAs(User::factory()->create())->get('/learn/1-2')
            ->assertRedirect('/learn')
            ->assertSessionHas('status');
    }

    public function test_an_unknown_lesson_is_not_found(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get('/learn/99-1')->assertNotFound();
        $this->actingAs($member)->post('/learn/99-1/finish')->assertNotFound();
        $this->actingAs($member)->get('/learn/pathway')->assertNotFound();   // not a lesson name
    }

    /** Save every exercise of a lesson as solved for the member (on their own, unless $withHelp). */
    private function solveAll(User $member, string $slug, bool $withHelp = false): void
    {
        $exercises = app(CodeBarkadaService::class)->lesson($slug, $member->track)['exercises'];
        foreach ($exercises as $exercise) {
            $member->lessonExercises()->create([
                'lesson' => $slug, 'exercise' => $exercise['number'], 'last' => 'right',
                'started_at' => now(), 'solved_at' => now(), 'solo_at' => $withHelp ? null : now(),
            ]);
        }
    }

    public function test_finishing_a_lesson_opens_the_next_one(): void
    {
        $member = User::factory()->create();
        $this->solveAll($member, '1-1');

        $this->actingAs($member)->post('/learn/1-1/finish')
            ->assertRedirect('/learn/1-2')
            ->assertSessionHas('status');

        $this->assertSame(['1-1'], $member->lessonProgress()->pluck('lesson')->all());
        $this->get('/learn/1-2')->assertOk()->assertSee('Variables are labeled boxes');
        $this->get('/learn')->assertSee('1 of 5')->assertSee(route('learn.show', '1-2'));

        // A finished lesson can be read again, and finishing it twice saves only one row.
        $this->get('/learn/1-1')->assertOk()->assertSee('You finished this lesson');
        $this->post('/learn/1-1/finish');
        $this->assertSame(1, $member->lessonProgress()->where('lesson', '1-1')->count());
    }

    public function test_a_locked_lesson_cannot_be_finished(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->post('/learn/1-2/finish')->assertRedirect('/learn');
        $this->assertSame(0, $member->lessonProgress()->count());
    }

    public function test_finishing_an_island_sails_to_the_next_one(): void
    {
        $member = User::factory()->create();
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);
        $this->solveAll($member, '1-2');

        $this->actingAs($member)->post('/learn/1-2/finish')->assertRedirect('/learn/2-1');
        $this->get('/learn')->assertSee('2 of 5')->assertSee('Island cleared')
            ->assertSee(route('learn.show', '2-1'));
        $this->get('/learn/2-1')->assertOk()->assertSee('Reading input');
    }

    public function test_finishing_the_last_lesson_returns_to_the_map(): void
    {
        $member = User::factory()->create();
        foreach (['1-1', '1-2', '2-1', '2-2'] as $slug) {
            $member->lessonProgress()->create(['lesson' => $slug, 'completed_at' => now()]);
        }
        $this->solveAll($member, '2-3');

        $this->actingAs($member)->post('/learn/2-3/finish')->assertRedirect('/learn');
        $this->get('/learn')->assertSee('5 of 5');
    }

    /* ---- Finishing only after every exercise is solved (Step 13d-2) ---- */

    public function test_a_lesson_with_unsolved_exercises_cannot_be_finished(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $this->actingAs($member);

        // Nothing solved: no finish button, and posting the form anyway is refused.
        $this->get('/learn/1-1')
            ->assertSee('0 of 2 exercises solved')
            ->assertDontSee(route('learn.finish', '1-1'));
        $this->post('/learn/1-1/finish')
            ->assertRedirect('/learn/1-1#practice')
            ->assertSessionHas('status');

        // One of two solved: still refused.
        $this->post('/learn/1-1/check/1', ['answers' => ['print']]);
        $this->get('/learn/1-1')->assertSee('1 of 2 exercises solved');
        $this->post('/learn/1-1/finish')->assertRedirect('/learn/1-1#practice');

        $this->assertSame(0, $member->lessonProgress()->count());
    }

    public function test_solving_every_exercise_shows_the_finish_button(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $this->actingAs($member);

        $this->post('/learn/1-1/check/1', ['answers' => ['print']]);
        $this->post('/learn/1-1/check/2', ['answers' => ['print', '"Cleared!"']]);

        $this->get('/learn/1-1')
            ->assertSee('All 2 exercises solved')
            ->assertSee(route('learn.finish', '1-1'))
            ->assertSee("I've finished this lesson", false);
        $this->post('/learn/1-1/finish')->assertRedirect('/learn/1-2');
    }

    public function test_exercises_solved_with_help_count_for_finishing(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $this->solveAll($member, '1-1', withHelp: true);

        $this->actingAs($member)->get('/learn/1-1')
            ->assertSee('All 2 exercises solved')
            ->assertSee('2 with help');
        $this->post('/learn/1-1/finish')->assertRedirect('/learn/1-2');
    }

    public function test_a_lesson_finished_before_the_rule_stays_finished(): void
    {
        // Finished back when exercise progress was kept in the session, so no saved exercises now.
        $member = User::factory()->create();
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);

        $this->actingAs($member)->get('/learn/1-1')->assertSee('You finished this lesson');
        $this->get('/learn/1-2')->assertOk();
        $this->post('/learn/1-1/finish')->assertRedirect('/learn/1-2');
        $this->assertSame(1, $member->lessonProgress()->count());
    }

    public function test_the_finish_rule(): void
    {
        $service = app(CodeBarkadaService::class);
        $solved = ['solved' => true, 'withHelp' => false];
        $helped = ['solved' => true, 'withHelp' => true];
        $open = ['solved' => false, 'withHelp' => false];

        $this->assertSame(['total' => 3, 'solved' => 2, 'withHelp' => 1, 'canFinish' => false], $service->lessonFinishState([$solved, $helped, $open]));
        $this->assertTrue($service->lessonFinishState([$solved, $helped])['canFinish']);
        // A lesson without exercises can always be finished.
        $this->assertTrue($service->lessonFinishState([])['canFinish']);
    }

    public function test_the_unlock_rules(): void
    {
        $service = app(CodeBarkadaService::class);

        $this->assertSame('1-1', $service->nextLesson([]));
        $this->assertSame('1-2', $service->nextLesson(['1-1']));
        $this->assertTrue($service->isLessonUnlocked('1-1', []));
        $this->assertFalse($service->isLessonUnlocked('1-2', []));
        $this->assertTrue($service->isLessonUnlocked('1-1', ['1-1']));

        // Picking the track's version of a text.
        $this->assertSame('C', $service->forTrack(['py' => 'P', 'cpp' => 'C'], 'cpp'));
        $this->assertSame(['x', 'P'], $service->forTrack(['x', ['py' => 'P', 'cpp' => 'C']], 'py'));
    }
}
