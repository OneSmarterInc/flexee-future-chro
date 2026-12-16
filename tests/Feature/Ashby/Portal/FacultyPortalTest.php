<?php

namespace Tests\Feature\Ashby\Portal;

use App\Ashby\Content\ContentPack;
use App\Models\Section;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The instructor's pages in the Marketing Strategy portal's frame: the class strip, the class cards and All pages.
 */
class FacultyPortalTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Section, 1: User} */
    private function aClass(): array
    {
        $section = Section::query()->create(['name' => 'Workshop A', 'timezone' => 'America/New_York']);
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        Team::query()->create(['section_id' => $section->id, 'name' => 'Team 1']);

        return [$section, $instructor];
    }

    public function test_every_class_page_has_the_strip_and_the_frame(): void
    {
        [$section, $instructor] = $this->aClass();
        $this->actingAs($instructor);
        foreach (['', '/setup', '/roster', '/2027', '/teach', '/after', '/replay'] as $path) {
            $this->get("/faculty/{$section->id}{$path}")->assertOk()
                ->assertSee('data-test="portal-nav"', false)
                ->assertSee('data-test="class-strip"', false)
                ->assertSee('data-test="strip-year"', false)
                ->assertSee('data-test="user-menu"', false);
        }
        $this->get('/faculty')->assertOk()->assertDontSee('data-test="class-strip"', false);
        $this->get("/faculty/{$section->id}")->assertSee('data-test="setup-steps"', false)->assertDontSee('<details', false);
    }

    public function test_every_class_page_has_a_guide_and_tips(): void
    {
        [$section, $instructor] = $this->aClass();
        $this->actingAs($instructor);
        $help = (array) app(ContentPack::class)->file('faculty')['page_help'];
        $pages = ['' => 'start', '/setup' => 'setup', '/roster' => 'roster', '/2027' => 'run', '/teach' => 'teach', '/after' => 'after', '/replay' => 'replay'];
        foreach ($pages as $path => $key) {
            $guide = (array) $help['pages'][$key];
            $response = $this->get("/faculty/{$section->id}{$path}")->assertOk()
                ->assertSee('data-test="page-guide"', false)
                ->assertSee($guide['purpose'])
                ->assertSee($guide['steps'][0])
                ->assertDontSee('x-bind:class="open ? \'lg:grid-cols-[minmax(0,1fr)_21rem]\' : \'\'"', false);
            $this->assertNotEmpty($guide['steps'], $key);
            $this->assertGreaterThan(0, substr_count((string) $response->getContent(), 'data-test="tip"'), "{$key} has no tip");
        }
    }

    public function test_the_strip_says_where_the_class_stands(): void
    {
        [$section, $instructor] = $this->aClass();
        $this->actingAs($instructor)->get("/faculty/{$section->id}")->assertSee('Not started');
        $section->update(['open_through' => 2027]);
        $this->get("/faculty/{$section->id}")->assertSee('Open through 2027');
    }

    public function test_your_classes_shows_a_card_for_each_class(): void
    {
        [$section, $instructor] = $this->aClass();
        $this->actingAs($instructor)->get('/faculty')->assertOk()
            ->assertSee('data-test="class-card"', false)
            ->assertSee('href="/faculty/'.$section->id.'"', false)
            ->assertSee('Open the class');
    }

    public function test_all_pages_lists_each_page_of_each_class(): void
    {
        [$section, $instructor] = $this->aClass();
        $html = (string) $this->actingAs($instructor)->get('/faculty/pages')->assertOk()->assertSee('Workshop A')->getContent();
        foreach (['', '/setup', '/roster', '/teach', '/after', '/replay'] as $path) {
            $this->assertStringContainsString('href="/faculty/'.$section->id.$path.'"', $html);
        }
        $this->assertStringContainsString('aria-current="page"', $html);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->actingAs($student)->get('/faculty/pages')->assertForbidden();
    }

    public function test_an_instructor_has_a_dashboard_of_their_own_classes(): void
    {
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $mine = Section::query()->create(['name' => 'My workshop', 'timezone' => 'UTC']);
        $mine->staff()->attach($instructor->id, ['role' => 'owner']);
        Section::query()->create(['name' => 'Someone else', 'timezone' => 'UTC']);
        $this->actingAs($instructor)->get('/faculty/dashboard')->assertOk()
            ->assertSee('data-test="admin-dashboard"', false)
            ->assertSee('data-test="dash-teams"', false)
            ->assertDontSee('data-test="dash-ai"', false)
            ->assertSee('My workshop')
            ->assertDontSee('Someone else')
            ->assertSee('data-test="nav-dashboard"', false);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get('/faculty/dashboard')->assertRedirect('/admin/dashboard');
    }
}
