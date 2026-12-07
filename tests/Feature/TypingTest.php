<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The member typing test with endless levels.
 */
class TypingTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CodeBarkadaService
    {
        return app(CodeBarkadaService::class);
    }

    /** Save one finished level test for the member. */
    private function saveResult(User $member, int $level, bool $passed, int $wpm = 40, int $accuracy = 95): void
    {
        $member->typingResults()->create([
            'passage' => 'words', 'level' => $level, 'wpm' => $wpm, 'accuracy' => $accuracy,
            'duration_seconds' => 60, 'passed' => $passed,
        ]);
    }

    /** Open the typing page and give back the test kept in the session. */
    private function startTest(User $member): array
    {
        $this->actingAs($member)->get('/typing')->assertOk();

        return session('typing');
    }

    // --- Scoring (CodeBarkadaService::typingScore) ---

    public function test_a_perfect_test_scores_full_accuracy(): void
    {
        // 50 correct characters = 10 words, in 30 seconds = 20 words per minute.
        $text = str_repeat('abcde', 10);
        $score = $this->service()->typingScore($text, $text, 30);

        $this->assertSame(20, $score['wpm']);
        $this->assertSame(100, $score['accuracy']);
        $this->assertTrue($score['complete']);
    }

    public function test_mistakes_lower_accuracy_and_speed(): void
    {
        // 10 characters typed, 8 right: 80% accuracy, and only the 8 right ones count for speed.
        $score = $this->service()->typingScore('abcdefghij', 'abXdefgYij', 60);

        $this->assertSame(80, $score['accuracy']);
        $this->assertSame(2, $score['wpm']);   // 8 ÷ 5 = 1.6 words in 1 minute, rounded
    }

    public function test_extra_characters_count_as_wrong_and_end_spaces_are_ignored(): void
    {
        $this->assertSame(50, $this->service()->typingScore('abcde', 'abcdeXXXXX', 60)['accuracy']);
        $this->assertSame(100, $this->service()->typingScore('abcde', "abcde  \r\n", 60)['accuracy']);
    }

    public function test_a_half_typed_passage_is_not_complete(): void
    {
        $score = $this->service()->typingScore('abcdefghij', 'abcde', 1);

        $this->assertFalse($score['complete']);
        $this->assertSame(5, $score['typed']);
        $this->assertSame(10, $score['length']);
    }

    // --- Levels and targets ---

    public function test_the_target_keeps_rising_but_more_slowly(): void
    {
        $this->assertSame(['wpm' => 21, 'accuracy' => 85], $this->service()->levelTarget(1));
        $this->assertSame(['wpm' => 57, 'accuracy' => 85], $this->service()->levelTarget(10));
        $this->assertSame(['wpm' => 60, 'accuracy' => 90], $this->service()->levelTarget(11));
        $this->assertSame(['wpm' => 123, 'accuracy' => 95], $this->service()->levelTarget(50));
        $this->assertSame(98, $this->service()->levelTarget(51)['accuracy']);

        // Every level is harder than the one before, with no end.
        foreach ([1, 5, 30, 100, 400] as $level) {
            $this->assertGreaterThan($this->service()->levelTarget($level)['wpm'], $this->service()->levelTarget($level + 10)['wpm']);
        }
    }

    public function test_stages_change_every_5_levels_and_code_never_ends(): void
    {
        $this->assertSame('words', $this->service()->stageForLevel(1));
        $this->assertSame('words', $this->service()->stageForLevel(5));
        $this->assertSame('punctuation', $this->service()->stageForLevel(6));
        $this->assertSame('numbers', $this->service()->stageForLevel(11));
        $this->assertSame('keywords', $this->service()->stageForLevel(16));
        $this->assertSame('symbols', $this->service()->stageForLevel(21));
        $this->assertSame('code', $this->service()->stageForLevel(26));
        $this->assertSame('code', $this->service()->stageForLevel(1000));
        $this->assertSame('26+', $this->service()->typingStages()['code']['levels']);
    }

    public function test_passages_use_the_right_characters_for_each_stage(): void
    {
        foreach (range(1, 20) as $try) {
            $this->assertMatchesRegularExpression('/^[a-z ]+$/', $this->service()->generatePassage(1));
            $this->assertMatchesRegularExpression('/^[A-Za-z ,.]+$/', $this->service()->generatePassage(8));
        }
        $this->assertMatchesRegularExpression('/\d/', $this->service()->generatePassage(12).$this->service()->generatePassage(12));
    }

    public function test_passages_grow_longer_up_to_a_limit_and_never_repeat(): void
    {
        $this->assertGreaterThanOrEqual(66, mb_strlen($this->service()->generatePassage(1)));
        $this->assertGreaterThanOrEqual(180, mb_strlen($this->service()->generatePassage(20)));
        $this->assertLessThan(400, mb_strlen($this->service()->generatePassage(500)));

        $this->assertNotSame($this->service()->generatePassage(30, 'py'), $this->service()->generatePassage(30, 'py'));
    }

    public function test_code_passages_follow_the_track(): void
    {
        $python = implode(' ', array_map(fn () => $this->service()->generatePassage(30, 'py'), range(1, 5)));
        $cpp = implode(' ', array_map(fn () => $this->service()->generatePassage(30, 'cpp'), range(1, 5)));

        $this->assertStringNotContainsString(';', $python);
        $this->assertStringContainsString(';', $cpp);
    }

    public function test_a_new_member_starts_at_level_1_and_old_practice_tests_dont_count(): void
    {
        $member = User::factory()->create();
        $this->saveResult($member, 0, false, 90, 100);   // a test from before levels existed

        $level = $this->service()->typingLevel($member->typingResults);

        $this->assertSame(1, $level['level']);
        $this->assertSame(0, $level['reached']);
        $this->assertSame('words', $level['stage']);
        $this->assertSame(['wpm' => 21, 'accuracy' => 85], $level['target']);
    }

    public function test_the_level_is_the_highest_passed_plus_one_and_never_goes_down(): void
    {
        $member = User::factory()->create();
        $this->saveResult($member, 1, true);
        $this->saveResult($member, 2, true);
        $this->saveResult($member, 3, false);   // a failed try later doesn't take anything away

        $level = $this->service()->typingLevel($member->typingResults);

        $this->assertSame(3, $level['level']);
        $this->assertSame(3, $level['stageStep']);
        $this->assertSame(3, $level['levelsToNextStage']);
        $this->assertSame('punctuation', $level['nextStage']);
    }

    public function test_a_fast_member_must_beat_their_own_recent_average(): void
    {
        $member = User::factory()->create();
        foreach ([1, 2, 3] as $lvl) {
            $this->saveResult($member, $lvl, true, wpm: 60);   // much faster than the level targets
        }

        // Level 4's own target is about 35 WPM, but this member averages 60 at this stage: target 62.
        $this->assertSame(62, $this->service()->typingLevel($member->typingResults)['target']['wpm']);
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

    public function test_the_page_shows_the_level_target_and_a_new_passage(): void
    {
        $member = User::factory()->create();

        $response = $this->actingAs($member)->get('/typing')
            ->assertOk()
            ->assertSee('Level 1')
            ->assertSee('21 WPM')
            ->assertSee('at 85% accuracy')
            ->assertSee('No tests yet.');

        $test = session('typing');
        $this->assertSame(1, $test['level']);
        $response->assertSee($test['text']);
    }

    public function test_passing_a_level_unlocks_the_next_one(): void
    {
        $member = User::factory()->create();
        $test = $this->startTest($member);

        // A level-1 passage is about 66–80 characters: in 10 seconds that is roughly 80–95 WPM.
        $this->travel(10)->seconds();
        $this->post('/typing', ['typed' => $test['text']])
            ->assertRedirect('/typing')
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'Level 1 passed') && str_contains($status, 'Level 2 unlocked'));

        $result = $member->typingResults()->sole();
        $this->assertTrue($result->passed);
        $this->assertSame(1, $result->level);
        $this->assertSame(21, $result->target_wpm);
        $this->assertSame(100, $result->accuracy);

        $this->get('/typing')->assertSee('Level 2');

        // The finished test is used up: sending it again saves nothing.
        session()->forget('typing');
        $this->post('/typing', ['typed' => $test['text']])->assertSessionHas('status', 'That test had expired. Here is a new one.');
        $this->assertSame(1, $member->typingResults()->count());
    }

    public function test_too_slow_is_saved_but_not_passed(): void
    {
        $member = User::factory()->create();
        $test = $this->startTest($member);

        $this->travel(600)->seconds();   // 10 minutes: far below 21 WPM
        $this->post('/typing', ['typed' => $test['text']])
            ->assertSessionHas('status', fn ($status) => str_starts_with($status, 'Not yet: Level 1 needs 21 WPM at 85% accuracy.'));

        $this->assertFalse($member->typingResults()->sole()->passed);
        $this->get('/typing')->assertSee('Level 1');
    }

    public function test_wrong_keys_fixed_with_backspace_still_lower_accuracy(): void
    {
        // 100 keys pressed, 4 of them wrong: 96%, rounded down.
        $this->assertSame(96, $this->service()->keystrokeAccuracy(100, 4, 90));
        $this->assertSame(99, $this->service()->keystrokeAccuracy(320, 1, 320));   // rounded down, never up to 100
        // Missing or impossible numbers are ignored.
        $this->assertNull($this->service()->keystrokeAccuracy(null, null, 90));
        $this->assertNull($this->service()->keystrokeAccuracy(50, 0, 90));   // fewer keys than the passage has letters
        $this->assertNull($this->service()->keystrokeAccuracy(100, 101, 90));

        $member = User::factory()->create();
        $test = $this->startTest($member);
        $length = mb_strlen($test['text']);

        // The text ends 100% correct, but 10 wrong keys were pressed (and fixed) on the way.
        $this->travel(10)->seconds();
        $this->post('/typing', ['typed' => $test['text'], 'keystrokes' => $length + 10, 'mistakes' => 10]);

        $result = $member->typingResults()->sole();
        $this->assertSame(10, $result->mistakes);
        $this->assertSame((int) floor($length / ($length + 10) * 100), $result->accuracy);
    }

    public function test_without_javascript_the_final_text_decides_accuracy(): void
    {
        $member = User::factory()->create();
        $test = $this->startTest($member);

        $this->travel(10)->seconds();
        $this->post('/typing', ['typed' => $test['text'], 'keystrokes' => '', 'mistakes' => '']);

        $result = $member->typingResults()->sole();
        $this->assertNull($result->mistakes);
        $this->assertSame(100, $result->accuracy);
    }

    public function test_a_half_typed_passage_is_not_saved(): void
    {
        $member = User::factory()->create();
        $test = $this->startTest($member);

        $this->travel(2)->seconds();
        $this->post('/typing', ['typed' => mb_substr($test['text'], 0, 10)])
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'type the whole passage'));

        $this->assertSame(0, $member->typingResults()->count());
    }

    public function test_an_empty_answer_is_refused(): void
    {
        $member = User::factory()->create();
        $this->startTest($member);

        $this->post('/typing', ['typed' => ''])->assertSessionHasErrors(['typed' => 'Type the passage before you submit.']);
        $this->assertSame(0, $member->typingResults()->count());
    }

    public function test_an_impossible_speed_is_not_saved(): void
    {
        $member = User::factory()->create();
        $test = $this->startTest($member);

        // The whole passage in 1 second: far above the 200 WPM limit, so it was pasted.
        $this->travel(1)->seconds();
        $this->post('/typing', ['typed' => $test['text']])
            ->assertSessionHas('status', 'That was too fast to be typed by hand. Please type the passage yourself.');

        $this->assertSame(0, $member->typingResults()->count());
    }

    public function test_the_page_lists_the_latest_results(): void
    {
        $member = User::factory()->create();
        $this->saveResult($member, 3, true, 37, 94);

        $this->actingAs($member)->get('/typing')->assertSee('37')->assertSee('94%')->assertSee('Passed')->assertDontSee('No tests yet.');
    }
}
