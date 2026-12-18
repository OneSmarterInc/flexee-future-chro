<?php

namespace Tests\Feature\Ashby;

use App\Models\Enrolment;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

/**
 * The instructor's left menu and the five pages of a class (F2, F3, F11).
 */
class FacultyPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Section, 1: User} */
    private function aClass(int $teams = 1): array
    {
        $section = Section::query()->create(['name' => 'Workshop', 'timezone' => 'America/New_York']);
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        for ($i = 0; $i < $teams; $i++) {
            Team::query()->create(['section_id' => $section->id, 'name' => 'Team '.($i + 1)]);
        }

        return [$section, $instructor];
    }

    public function test_every_page_shows_the_menu_and_marks_where_you_are(): void
    {
        [$section, $instructor] = $this->aClass();
        $id = $section->id;
        // RW-D62: the class menu, numbered in course order.
        $pages = ['' => '1. Get ready', '/setup' => '2. Set up', '/roster' => '3. People and teams', '/2027' => '4. Run the year', '/teach' => '5. Teach this now', '/after' => '6. After the year', '/replay' => '7. Replay and debrief'];
        $this->actingAs($instructor);
        foreach ($pages as $path => $name) {
            $html = $this->get("/faculty/{$id}{$path}")->assertOk()->getContent();
            $this->assertStringContainsString('aria-current="page"', (string) $html);
            // The lit item holds a drawing, then its name.
            $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>(?:(?!<\/a>).)*>'.preg_quote($name, '/').'</s', (string) $html, $name);
            foreach (array_merge(array_values($pages), ['Downloads', 'Your classes', 'Instructor manual']) as $item) {
                $this->assertStringContainsString($item, (string) $html);
            }
        }
        $this->get('/faculty')->assertOk()->assertSee('Your classes');
    }

    public function test_every_class_page_but_get_ready_shows_the_next_step_and_its_contents(): void
    {
        [$section, $instructor] = $this->aClass();
        $id = $section->id;
        $this->actingAs($instructor);
        $this->get("/faculty/{$id}")->assertOk()->assertDontSee('data-test="next-step"', false);
        foreach (['/setup', '/roster', '/2027', '/teach', '/after', '/replay'] as $path) {
            $this->get("/faculty/{$id}{$path}")->assertOk()->assertSee('data-test="next-step"', false);
        }
        $this->get("/faculty/{$id}/setup")->assertSee('data-test="page-contents"', false)->assertSee('href="#readings"', false)->assertSee('id="readings"', false);
        $this->get("/faculty/{$id}/2027")->assertSee('href="#teams"', false)->assertSee('data-test="run-teach-link"', false)->assertSee('data-test="teach-pop"', false);
    }

    public function test_the_menu_for_an_instructor_has_no_admin_page_and_the_admin_has_one(): void
    {
        [$section, $instructor] = $this->aClass();
        $this->actingAs($instructor)->get("/faculty/{$section->id}")->assertDontSee('href="/admin/instructors"', false);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get("/faculty/{$section->id}")->assertSee('href="/admin/instructors"', false)->assertSee('All classes');
    }

    public function test_start_here_says_what_needs_you_in_order(): void
    {
        [$section, $instructor] = $this->aClass(0);
        $id = $section->id;
        $section->update(['auto_run' => true]);
        $this->actingAs($instructor)->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p
            ->where('page', 'start')->where('start.now.key', 'no_future')->where('start.steps.0.done', false)->etc());

        $this->post("/faculty/{$id}/future", ['future' => 'rapid']);
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.now.key', 'no_people')->where('start.steps.0.done', true)->where('start.next', 1)->etc());

        $person = User::factory()->create();
        Enrolment::query()->create(['section_id' => $section->id, 'user_id' => $person->id, 'status' => Enrolment::ACTIVE]);
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.now.key', 'no_teams')->where('start.steps.1.done', true)->etc());

        $team = Team::query()->create(['section_id' => $section->id, 'name' => 'Team 1']);
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.now.key', 'unplaced_one')->where('start.steps.2.done', false)->etc());

        $team->members()->attach($person->id, ['seat' => 'chro']);
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.now.key', 'no_calendar')->where('start.now.href', "/faculty/{$id}/setup")->where('start.steps.2.done', true)->where('start.see', null)->etc());
        $section->update(['auto_run' => false]);
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.now.key', 'ready')->where('start.steps.3.done', true)->where('start.next', 4)->etc());

        $this->post("/faculty/{$id}/years/2027/open");
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.now.key', 'waiting_one')->where('start.now.vars.total', 1)->where('start.steps.4.done', true)->where('start.started', true)->etc());
        TeamYear::query()->firstOrCreate(['team_id' => $team->id, 'year' => 2027]);
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('start.see.team', 'Team 1')->where('start.see.href', "/faculty/{$id}/teams/{$team->id}/years/2027")->etc());
        $this->get("/faculty/{$id}/teams/{$team->id}/years/2027")->assertOk();
    }

    public function test_the_other_pages_open_on_the_right_year_and_carry_no_start_data(): void
    {
        [$section, $instructor] = $this->aClass();
        $id = $section->id;
        $section->update(['future' => 'rapid', 'open_through' => 2029, 'closed_through' => 2027]);
        $this->actingAs($instructor);
        $this->get("/faculty/{$id}/setup")->assertPage(fn (AssertableJson $p) => $p->where('page', 'setup')->where('start', null)->etc());
        $this->get("/faculty/{$id}")->assertPage(fn (AssertableJson $p) => $p->where('page', 'start')->where('year', 2029)->etc());
        $this->get("/faculty/{$id}/after")->assertPage(fn (AssertableJson $p) => $p->where('page', 'after')->where('year', 2027)->etc());
        $this->get("/faculty/{$id}/after/2029")->assertPage(fn (AssertableJson $p) => $p->where('year', 2029)->etc());
        $this->get("/faculty/{$id}/after/2030")->assertNotFound();
        $this->get("/faculty/{$id}/replay")->assertPage(fn (AssertableJson $p) => $p->where('page', 'replay')->where('year', 2031)->etc());
        $this->get("/faculty/{$id}/2029")->assertPage(fn (AssertableJson $p) => $p->where('page', 'run')->etc());
    }

    public function test_the_new_pages_keep_other_instructors_out(): void
    {
        [$section] = $this->aClass();
        $other = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($other);
        foreach (['', '/setup', '/after', '/replay', '/2027'] as $path) {
            $this->get("/faculty/{$section->id}{$path}")->assertForbidden();
        }
    }

    public function test_a_save_leaves_a_notice_that_fades_and_a_failure_does_not(): void
    {
        [$section, $instructor] = $this->aClass();
        $id = $section->id;
        $this->actingAs($instructor)->from("/faculty/{$id}/setup")->post("/faculty/{$id}/future", ['future' => 'rapid'])->assertRedirect("/faculty/{$id}/setup")->assertSessionHas('notice', 'future_set');
        $this->get("/faculty/{$id}/setup")->assertSee('Future saved.')->assertSee('x-init="setTimeout', false);
        $this->get("/faculty/{$id}/setup")->assertDontSee('Future saved.');

        $this->from("/faculty/{$id}/2029")->post("/faculty/{$id}/years/2029/open")->assertSessionHasErrors('board')->assertSessionMissing('notice');
        $this->from("/faculty/{$id}/setup")->post("/faculty/{$id}/ai", ['feature' => 'table', 'on' => 0])->assertSessionHas('notice', 'ai_saved');
    }
}
