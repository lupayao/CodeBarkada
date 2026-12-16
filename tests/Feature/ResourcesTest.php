<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Resources page (Step 13e): outside links from resources/lessons/resources.php,
 * and the Handbook chapter for each island from pathway.php.
 */
class ResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_and_the_adviser_can_open_it(): void
    {
        $this->get('/resources')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/resources')
            ->assertOk()
            ->assertSee('Resources')
            ->assertSee('Competitive Programmer')
            ->assertSee('https://noi.ph/elims-finals-archive/')
            ->assertSee('Start with the Eliminations', false);

        $adviser = User::factory()->create(['role' => 'adviser', 'codename' => null]);
        $this->actingAs($adviser)->get('/resources')->assertOk()->assertSee('Past NOI.PH problems');
    }

    public function test_the_navbar_links_to_it_for_both(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertSee(route('resources'));

        $adviser = User::factory()->create(['role' => 'adviser', 'codename' => null]);
        $this->actingAs($adviser)->get('/adviser')->assertSee(route('resources'));
    }

    public function test_outside_links_open_in_a_new_tab_and_say_so(): void
    {
        $page = $this->actingAs(User::factory()->create())->get('/resources')->getContent();

        $links = substr_count($page, 'target="_blank" rel="noopener noreferrer"');
        $this->assertGreaterThan(0, $links);
        $this->assertSame($links, substr_count($page, '(opens in a new tab)'));
    }

    public function test_the_resources_file_is_complete(): void
    {
        $groups = require resource_path('lessons/resources.php');

        $this->assertNotEmpty($groups);
        $ids = array_column($groups, 'id');
        $this->assertSame($ids, array_unique($ids), 'Each group needs its own id.');

        foreach ($groups as $group) {
            $this->assertNotEmpty($group['title']);
            $this->assertNotEmpty($group['links'], "{$group['id']}: no links");

            foreach ($group['links'] as $link) {
                $this->assertNotEmpty($link['title']);
                $this->assertNotEmpty($link['about'], "{$link['title']}: no 'about'");
                $this->assertStringStartsWith('https://', $link['url'], "{$link['title']}: links must be https://");
                $this->assertNotFalse(filter_var($link['url'], FILTER_VALIDATE_URL), "{$link['title']}: not a valid URL");
            }
        }
    }

    /* ---- 📖 Read more and 🧭 Keep sailing in the lessons and on the map (step 2) ---- */

    public function test_every_practice_link_is_a_cses_task(): void
    {
        $service = app(CodeBarkadaService::class);
        $member = User::factory()->create();
        $islands = array_merge(...array_column($service->learningPath($member)['legs'], 'islands'));

        $count = 0;
        foreach ($islands as $island) {
            foreach ($island['practice'] as $problem) {
                $this->assertMatchesRegularExpression('#^https://cses\.fi/problemset/task/\d+$#', $problem['url']);
                $this->assertNotEmpty($problem['name']);
                $count++;
            }
        }
        $this->assertGreaterThan(0, $count);

        // Keep sailing starts at Island 4: every CSES problem needs loops.
        $this->assertSame([], $islands[0]['practice']);
        $this->assertSame('Weird Algorithm', $islands[3]['practice'][0]['name']);
    }

    public function test_every_lesson_has_a_read_more_in_both_tracks(): void
    {
        $service = app(CodeBarkadaService::class);

        foreach ($service->lessonOrder() as $slug) {
            foreach (['py', 'cpp'] as $track) {
                $this->assertNotEmpty($service->lesson($slug, $track)['read'], "{$slug} ({$track}) has no 'read'");
            }
        }
    }

    public function test_a_lesson_page_shows_read_more(): void
    {
        $this->actingAs(User::factory()->create(['track' => 'cpp']))->get('/learn/1-1')
            ->assertSee('📖 Read more')
            ->assertSee(CodeBarkadaService::HANDBOOK_URL)
            ->assertSee('Section 1.2: Input and output')
            ->assertSee('href="#more"', false)
            // Not the island's last lesson: no Keep sailing yet.
            ->assertDontSee('Keep sailing after Island');
    }

    public function test_an_islands_last_lesson_shows_keep_sailing(): void
    {
        $member = User::factory()->create(['track' => 'py']);
        $member->lessonProgress()->create(['lesson' => '1-1', 'completed_at' => now()]);

        // Lesson 1.2 ends Island 1, which has no CSES problems yet: it says when they start.
        $this->actingAs($member)->get('/learn/1-2')
            ->assertSee('Keep sailing after Island 1')
            ->assertSee('starts at Island 4')
            ->assertSee('Section 1.3: Working with numbers');
    }

    public function test_the_map_shows_each_islands_handbook_and_practice(): void
    {
        $this->actingAs(User::factory()->create())->get('/learn')
            ->assertSee(CodeBarkadaService::HANDBOOK_URL)
            ->assertSee('Chapter 1: Introduction')
            ->assertSee('Chapter 21: Number theory')        // islands without lessons too: read ahead
            ->assertSee('https://cses.fi/problemset/task/1068')
            ->assertSee('Weird Algorithm');
    }

    public function test_the_book_table_lists_islands_with_a_chapter_in_the_members_track(): void
    {
        $service = app(CodeBarkadaService::class);

        $py = $service->resourcesPage('py')['bookIslands'];
        $cpp = $service->resourcesPage('cpp')['bookIslands'];

        $this->assertSame([1, 2, 3, 5, 7, 8, 9], array_column($py, 'number'));
        $this->assertSame('Lists and strings', $py[3]['name']);
        $this->assertSame('Arrays and strings', $cpp[3]['name']);
        $this->assertStringContainsString('Chapter 3', $py[4]['read']);   // Island 7, Sorting

        $this->actingAs(User::factory()->create(['track' => 'cpp']))->get('/resources')
            ->assertSee('Read it alongside the islands')
            ->assertSee('Arrays and strings')
            ->assertSee('Chapter 21: Number theory');
    }
}
