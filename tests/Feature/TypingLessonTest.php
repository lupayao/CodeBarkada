<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The typing lesson every member reads once before their first typing test.
 */
class TypingLessonTest extends TestCase
{
    use RefreshDatabase;

    /** A member who finished setup but hasn't read the lesson yet. */
    private function newReader(): User
    {
        return User::factory()->create(['typing_lesson_seen_at' => null]);
    }

    public function test_a_member_who_hasnt_read_the_lesson_is_sent_to_it(): void
    {
        $this->actingAs($this->newReader())->get('/typing')->assertRedirect('/typing/lesson');
        $this->assertNull(session('typing'));   // no test was started
    }

    public function test_the_lesson_has_all_six_parts_and_no_skip_link(): void
    {
        $this->actingAs($this->newReader())->get('/typing/lesson')
            ->assertOk()
            ->assertSee('Sit like a pro')
            ->assertSee('Start from the home row')
            ->assertSee('bumps on F and J')
            ->assertSee('Which finger presses which key')
            ->assertSee('Keys coders use a lot')
            ->assertSee('How to get faster')
            ->assertSee('Christopher Latham Sholes')
            ->assertSee('1868')
            ->assertSee('Dvorak')
            ->assertSee("I've read the lesson. Start typing!", false)
            ->assertDontSee('Skip')
            ->assertDontSee('Back to typing');
    }

    public function test_finishing_the_lesson_opens_the_typing_test(): void
    {
        $member = $this->newReader();

        $this->actingAs($member)->post('/typing/lesson')
            ->assertRedirect('/typing')
            ->assertSessionHas('status');

        $this->assertNotNull($member->fresh()->typing_lesson_seen_at);
        $this->get('/typing')->assertOk()->assertSee('Level 1');
    }

    public function test_the_lesson_can_be_read_again_without_the_finish_button(): void
    {
        $member = User::factory()->create(['typing_lesson_seen_at' => now()->subWeek()]);
        $seenAt = $member->typing_lesson_seen_at;

        $this->actingAs($member)->get('/typing')->assertOk()->assertSee(route('typing.lesson'));
        $this->get('/typing/lesson')
            ->assertOk()
            ->assertSee('Back to typing')
            ->assertDontSee("I've read the lesson. Start typing!", false);

        // Sending the form again doesn't change the first date.
        $this->post('/typing/lesson');
        $this->assertEquals($seenAt->toDateTimeString(), $member->fresh()->typing_lesson_seen_at->toDateTimeString());
    }

    public function test_only_members_can_open_the_lesson(): void
    {
        $this->get('/typing/lesson')->assertRedirect('/login');

        $adviser = User::factory()->create(['role' => 'adviser', 'codename' => null]);
        $this->actingAs($adviser)->get('/typing/lesson')->assertRedirect('/adviser');
    }

    public function test_the_keyboard_map(): void
    {
        $service = app(CodeBarkadaService::class);
        $keys = collect($service->keyboardFingers())->flatten(1)->keyBy('label');

        // Home row, bumps and thumbs.
        $this->assertSame(['A', 'S', 'D', 'F', 'J', 'K', 'L', ';'], $keys->where('home', true)->keys()->values()->all());
        $this->assertSame(['F', 'J'], $keys->where('bump', true)->keys()->values()->all());
        $this->assertSame('thumbs', $keys['Space']['finger']);

        // A few keys coders use.
        $this->assertSame('r-pinky', $keys['[']['finger']);
        $this->assertSame('{', $keys['[']['shift']);
        $this->assertSame('r-pinky', $keys[';']['finger']);
        $this->assertSame('l-index', $keys['F']['finger']);

        // The table lists every finger, and the same finger on both hands shares a color.
        $guide = $service->fingerGuide();
        $this->assertCount(9, $guide);
        $this->assertContains('[ {', $guide['r-pinky']['keys']);
        $this->assertSame($guide['l-index']['tone'], $guide['r-index']['tone']);
    }
}
