<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

/**
 * The crew card: skill levels on Home and Profile, the PNG download,
 * and the adviser's one-card and bulk ZIP downloads.
 */
class CrewCardTest extends TestCase
{
    use RefreshDatabase;

    private function adviser(): User
    {
        return User::factory()->create(['role' => 'adviser', 'codename' => null]);
    }

    public function test_coding_ranks_grow_with_cleared_islands(): void
    {
        $service = app(CodeBarkadaService::class);

        $this->assertSame('Bagong Tripulante', $service->codingRank(0)['name']);
        $this->assertSame(['name' => 'Mananagwan', 'english' => 'Rower', 'islands' => 2], $service->codingRank(1)['next']);
        $this->assertSame('Mananagwan', $service->codingRank(2)['name']);
        $this->assertSame('Piloto', $service->codingRank(6)['name']);
        $this->assertSame('Kapitan (Captain)', $service->codingRank(11)['fullName']);
        $this->assertNull($service->codingRank(11)['next']);
    }

    public function test_the_card_counts_cleared_islands_and_shows_no_real_name(): void
    {
        $member = User::factory()->create(['codename' => 'ByteBayani', 'first_name' => 'Ana', 'last_name' => 'Reyes']);
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);
        $member->lessonProgress()->create(['lesson' => '1-2', 'completed_at' => now()]);
        $member->typingResults()->create(['passage' => 'x', 'level' => 1, 'wpm' => 30, 'accuracy' => 97, 'duration_seconds' => 60, 'passed' => true]);

        $card = app(CodeBarkadaService::class)->crewCard($member->load(['typingResults', 'badges', 'lessonProgress']));

        $this->assertSame('ByteBayani', $card['codename']);
        $this->assertSame(1, $card['coding']['islandsCleared']);   // Island 2 has no lessons yet, so it isn't cleared
        $this->assertSame('done', $card['coding']['islands'][0]['state']);
        $this->assertSame(2, $card['coding']['lessonsDone']);
        $this->assertSame(30, $card['typing']['bestWpm']);
        $this->assertSame(2, $card['typing']['level']);
        $this->assertStringNotContainsString('Reyes', json_encode($card));
    }

    public function test_home_and_profile_show_the_crew_card(): void
    {
        $member = User::factory()->create(['codename' => 'ByteBayani']);

        foreach (['/', '/profile'] as $page) {
            $this->actingAs($member)->get($page)
                ->assertOk()
                ->assertSee('Crew card')
                ->assertSee('Bagong Tripulante')
                ->assertSee('Level 1')
                ->assertSee(route('card.download'));
        }
    }

    public function test_a_member_downloads_their_card_as_a_social_media_png(): void
    {
        $member = User::factory()->create(['codename' => 'ByteBayani']);

        $response = $this->actingAs($member)->get('/card.png');

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertDownload('codebarkada-bytebayani.png');
        [$width, $height] = getimagesizefromstring($response->streamedContent());
        $this->assertSame([1080, 1350], [$width, $height]);
    }

    public function test_only_members_have_a_my_card_page(): void
    {
        $this->get('/card.png')->assertRedirect('/login');
        $this->actingAs($this->adviser())->get('/card.png')->assertRedirect('/adviser');
    }

    public function test_the_adviser_downloads_one_members_card(): void
    {
        $member = User::factory()->create(['codename' => 'ByteBayani']);
        $adviser = $this->adviser();

        $this->actingAs($adviser)->get("/adviser/members/{$member->id}")->assertSee(route('adviser.cards.show', $member));
        $this->get("/adviser/members/{$member->id}/card")->assertOk()->assertDownload('codebarkada-bytebayani.png');

        // No card before the welcome setup.
        $new = User::factory()->newMember()->create();
        $this->get("/adviser/members/{$new->id}/card")->assertNotFound();
    }

    public function test_the_adviser_downloads_all_cards_of_a_grade_in_a_zip(): void
    {
        User::factory()->create(['codename' => 'Alpha', 'grade' => '8']);
        User::factory()->create(['codename' => 'Bravo', 'grade' => '8']);
        User::factory()->create(['codename' => 'Charlie', 'grade' => '9']);
        User::factory()->newMember()->create(['grade' => '8']);   // no codename yet: no card

        $response = $this->actingAs($this->adviser())->get('/adviser/cards?grade=8');

        $response->assertOk()->assertDownload('codebarkada-cards-grade-8.zip');
        $this->assertSame(['codebarkada-alpha.png', 'codebarkada-bravo.png'], $this->zipNames($response));

        $all = $this->get('/adviser/cards');
        $all->assertDownload('codebarkada-cards-all.zip');
        $this->assertCount(3, $this->zipNames($all));
    }

    public function test_the_bulk_download_does_not_run_one_query_per_member(): void
    {
        $adviser = $this->adviser();
        $count = function () use ($adviser) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->zipNames($this->actingAs($adviser)->get('/adviser/cards'));

            return count(DB::getQueryLog());
        };

        User::factory()->count(2)->create();
        $few = $count();
        User::factory()->count(4)->create();
        $this->assertSame($few, $count());
    }

    public function test_bulk_download_edge_cases(): void
    {
        $adviser = $this->adviser();

        // Nobody has a card yet.
        $this->actingAs($adviser)->get('/adviser/cards')->assertRedirect('/adviser/members')->assertSessionHas('status');
        // Not a real grade.
        $this->get('/adviser/cards?grade=99')->assertSessionHasErrors('grade');
        // Members can't use it.
        $this->actingAs(User::factory()->create())->get('/adviser/cards')->assertRedirect('/');
    }

    /** The file names inside a downloaded ZIP (then the temporary file is removed). */
    private function zipNames($response): array
    {
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $zip->open($path);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        unlink($path);
        sort($names);

        return $names;
    }
}
