<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The member typing speed test.
 */
class TypingTest extends TestCase
{
    use RefreshDatabase;

    // --- The scoring rule (CodeBarkadaService::typingScore) ---

    public function test_a_perfect_test_scores_full_accuracy(): void
    {
        // 50 correct characters = 10 words, in 30 seconds = 20 words per minute.
        $text = str_repeat('abcde', 10);
        $score = app(CodeBarkadaService::class)->typingScore($text, $text, 30);

        $this->assertSame(['wpm' => 20, 'accuracy' => 100, 'seconds' => 30], $score);
    }

    public function test_mistakes_lower_accuracy_and_speed(): void
    {
        // 10 characters typed, 8 right: 80% accuracy, and only the 8 right ones count for speed.
        $score = app(CodeBarkadaService::class)->typingScore('abcdefghij', 'abXdefgYij', 60);

        $this->assertSame(80, $score['accuracy']);
        $this->assertSame(2, $score['wpm']);   // 8 ÷ 5 = 1.6 words in 1 minute, rounded
    }

    public function test_extra_characters_count_as_wrong_and_end_spaces_are_ignored(): void
    {
        $service = app(CodeBarkadaService::class);

        $this->assertSame(50, $service->typingScore('abcde', 'abcdeXXXXX', 60)['accuracy']);
        $this->assertSame(100, $service->typingScore('abcde', "abcde  \r\n", 60)['accuracy']);
    }

    public function test_zero_seconds_does_not_crash(): void
    {
        $score = app(CodeBarkadaService::class)->typingScore('abcde', 'abcde', 0);

        $this->assertSame(1, $score['seconds']);
    }

    // --- The pages ---

    public function test_only_members_with_a_finished_setup_can_open_the_test(): void
    {
        $this->get('/typing')->assertRedirect('/login');

        $adviser = User::factory()->create(['role' => 'adviser', 'codename' => null]);
        $this->actingAs($adviser)->get('/typing')->assertRedirect('/adviser');

        $fresh = User::factory()->newMember()->create(['must_change_password' => false]);
        $this->actingAs($fresh)->get('/typing')->assertRedirect('/welcome');
    }

    public function test_the_page_shows_a_passage_and_starts_the_clock(): void
    {
        $member = User::factory()->create();
        $passages = app(CodeBarkadaService::class)->typingPassages();

        $response = $this->actingAs($member)->get('/typing')->assertOk()->assertSee('No tests yet.');

        $test = session('typing');
        $this->assertArrayHasKey($test['passage'], $passages);
        $response->assertSee($passages[$test['passage']]);
    }

    public function test_finishing_a_test_saves_the_result(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get('/typing');
        $passage = app(CodeBarkadaService::class)->typingPassages()[session('typing')['passage']];

        $this->travel(60)->seconds();
        $this->post('/typing', ['typed' => $passage])
            ->assertRedirect('/typing')
            ->assertSessionHas('status', fn ($status) => str_contains($status, '100% accuracy in 60 seconds'));

        $result = $member->typingResults()->sole();
        $this->assertSame(100, $result->accuracy);
        $this->assertSame((int) round(mb_strlen($passage) / 5), $result->wpm);

        // The finished test is used up: sending it again saves nothing.
        $this->post('/typing', ['typed' => $passage])->assertSessionHas('status', 'That test had expired. Here is a new one.');
        $this->assertSame(1, $member->typingResults()->count());
    }

    public function test_the_page_lists_the_latest_results(): void
    {
        $member = User::factory()->create();
        $member->typingResults()->create(['passage' => 'logic', 'wpm' => 37, 'accuracy' => 94, 'duration_seconds' => 40]);

        $this->actingAs($member)->get('/typing')->assertSee('37')->assertSee('94%')->assertDontSee('No tests yet.');
    }

    public function test_an_empty_answer_is_refused(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get('/typing');

        $this->post('/typing', ['typed' => ''])->assertSessionHasErrors(['typed' => 'Type the passage before you submit.']);
        $this->assertSame(0, $member->typingResults()->count());
    }

    public function test_an_impossible_speed_is_not_saved(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get('/typing');
        $passage = app(CodeBarkadaService::class)->typingPassages()[session('typing')['passage']];

        // The whole passage in 1 second: far above the 200 WPM limit, so it was pasted.
        $this->travel(1)->seconds();
        $this->post('/typing', ['typed' => $passage])
            ->assertSessionHas('status', 'That was too fast to be typed by hand. Please type the passage yourself.');

        $this->assertSame(0, $member->typingResults()->count());
    }
}
