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
            ->assertSee('0 of 2')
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

    public function test_finishing_a_lesson_opens_the_next_one(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->post('/learn/1-1/finish')
            ->assertRedirect('/learn/1-2')
            ->assertSessionHas('status');

        $this->assertSame(['1-1'], $member->lessonProgress()->pluck('lesson')->all());
        $this->get('/learn/1-2')->assertOk()->assertSee('Variables are labeled boxes');
        $this->get('/learn')->assertSee('1 of 2')->assertSee(route('learn.show', '1-2'));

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

    public function test_finishing_the_last_lesson_returns_to_the_map(): void
    {
        $member = User::factory()->create();
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);

        $this->actingAs($member)->post('/learn/1-2/finish')->assertRedirect('/learn');
        $this->get('/learn')->assertSee('2 of 2')->assertSee('Island cleared');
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
