<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Engine\ModelData;
use App\Ashby\Game\ReferenceTeams;
use App\Livewire\Ashby\BoardTeams;
use App\Livewire\Ashby\Table;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Livewire\Livewire;
use Tests\TestCase;
use Tests\Unit\Ashby\EngineFixtureTest;

/**
 * PR 4's "done" test: an instructor runs a class of four teams end to end on the board.
 */
class FacultyBoardTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{section: Section, instructor: User, teams: array<string, array{team: Team, chro: User}>} */
    private function classOfFour(): array
    {
        $section = Section::query()->create(['name' => 'Workshop', 'timezone' => 'America/New_York']);
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $teams = [];
        foreach (ReferenceTeams::NAMES as $i => $name) {
            $team = Team::query()->create(['section_id' => $section->id, 'name' => 'Team '.($i + 1)]);
            $chro = null;
            foreach (['chro', 'talent', 'learning', 'governance'] as $seat) {
                $user = User::factory()->create();
                $team->members()->attach($user->id, ['seat' => $seat]);
                $chro ??= $user;
            }
            $teams[$name] = ['team' => $team, 'chro' => $chro];
        }

        return ['section' => $section->fresh() ?? $section, 'instructor' => $instructor, 'teams' => $teams];
    }

    public function test_an_instructor_runs_a_class_of_four_teams_end_to_end(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'teams' => $teams] = $this->classOfFour();
        $board = "/faculty/{$section->id}";

        $this->actingAs($instructor)->get('/dashboard')->assertRedirect('/faculty/dashboard');
        $this->get('/faculty')->assertOk()->assertPage(fn (AssertableJson $p) => $p->has('sections', 1));
        $this->get($board)->assertOk()->assertPage(fn (AssertableJson $p) => $p->where('year', 2027)->where('years.0.state', 'not_open')->has('teams', 4));

        // 2027 needs a future first.
        $this->post("{$board}/years/2027/open")->assertSessionHasErrors('board');
        $this->post("{$board}/future", ['future' => 'complement'])->assertSessionHasNoErrors();
        $this->post("{$board}/years/2029/open")->assertSessionHasErrors('board');
        $this->post("{$board}/years/2027/open")->assertRedirect("{$board}/2027");

        foreach (ReferenceTeams::NAMES as $name) {
            $this->actingAs($teams[$name]['chro'])->get('/play')->assertRedirect('/play/2027');
        }

        foreach ([2027, 2029, 2031] as $year) {
            if ($year > 2027) {
                $this->actingAs($instructor)->post("{$board}/years/{$year}/open")->assertRedirect("{$board}/{$year}");
            }
            // Three teams confirm; the waiter team never does and is confirmed when the year closes.
            foreach (['builder', 'middle', 'cutter'] as $name) {
                $this->actingAs($teams[$name]['chro'])->post("/play/{$year}/confirm", ReferenceTeams::cards($name)[$year])->assertRedirect("/play/{$year}?step=4");
            }
            $this->actingAs($teams['waiter']['chro'])->get("/play/{$year}")->assertOk();
            $this->actingAs($instructor)->get("{$board}/{$year}")->assertPage(fn (AssertableJson $p) => $p
                ->where('years.'.array_search($year, [2027, 2029, 2031], true).'.state', 'open')
                ->where('teams.0.status', 'confirmed')
                ->where('teams.0.confirmed_by', 'Chief HR Officer')
                ->where('teams.3.status', 'at_table')
                ->where('panel.confirmed', 3));
            $this->post("{$board}/years/{$year}/close")->assertRedirect("{$board}/{$year}");
            $this->get("{$board}/{$year}")->assertPage(fn (AssertableJson $p) => $p
                ->where('teams.3.status', 'confirmed')
                ->where('teams.3.closed_by_staff', true)
                ->where('panel.confirmed', 4));
        }

        // The future is fixed now.
        $this->post("{$board}/future", ['future' => 'rapid'])->assertSessionHasErrors('board');

        // The replay on the board gives each team the reference team's judgment.
        $engine = new AshbyEngine(new ModelData);
        $this->get("{$board}/2031")->assertPage(function (AssertableJson $p) use ($engine) {
            $p->has('replay.teams', 4)->has('replay.reference', 4);
            foreach (ReferenceTeams::NAMES as $i => $name) {
                $expected = EngineFixtureTest::fixture($name)['judgment'];
                $p->where("replay.teams.{$i}.judgment", fn ($j) => abs((float) $j - (float) $expected) < 1e-6);
                $p->where("replay.reference.{$name}", fn ($j) => abs((float) $j - $engine->judgment(ReferenceTeams::decisions($name))['judgment']) < 1e-9);
            }

            return $p;
        });

        // Every participant is now at the replay.
        $this->actingAs($teams['waiter']['chro'])->get('/play')->assertRedirect('/play/replay');
    }

    public function test_threads_show_the_choice_and_what_came_back(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'teams' => $teams] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2027]);
        $this->actingAs($teams['cutter']['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('cutter')[2027])->assertRedirect();
        $this->actingAs($instructor)->get("/faculty/{$section->id}/2027")->assertPage(fn (AssertableJson $p) => $p
            ->where('teams.2.threads.0.id', 'offers')
            ->where('teams.2.threads.0.value', '81 offers to graduates')
            ->where('teams.2.threads.0.seen', null)
            ->where('teams.2.threads.1.id', 'plan')
            ->where('teams.2.threads.1.value', 'Took it as written')
            ->whereType('teams.2.threads.1.seen', 'string'));
    }

    public function test_an_instructor_reopens_one_teams_latest_year(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'teams' => $teams] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2029]);
        $team = $teams['builder']['team'];
        $this->actingAs($teams['builder']['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2029/confirm', ReferenceTeams::cards('builder')[2029])->assertRedirect();

        $this->actingAs($instructor)->post("/faculty/{$section->id}/teams/{$team->id}/years/2027/reopen")->assertSessionHasErrors('board');
        $this->post("/faculty/{$section->id}/teams/{$team->id}/years/2029/reopen")->assertRedirect();
        $this->assertNull(TeamYear::query()->where('team_id', $team->id)->where('year', 2029)->value('confirmed_at'));
        $this->actingAs($teams['builder']['chro'])->get('/play')->assertRedirect('/play/2029');
    }

    public function test_only_staff_of_the_class_see_its_board(): void
    {
        ['section' => $section, 'teams' => $teams] = $this->classOfFour();
        $this->actingAs($teams['builder']['chro'])->get('/faculty')->assertForbidden();
        $this->get("/faculty/{$section->id}")->assertForbidden();
        $other = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($other)->get("/faculty/{$section->id}")->assertForbidden();
        $this->post("/faculty/{$section->id}/future", ['future' => 'rapid'])->assertForbidden();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get("/faculty/{$section->id}")->assertOk();
    }

    public function test_the_sample_class_shows_what_participants_see(): void
    {
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $response = $this->actingAs($instructor)->post('/faculty/sample', ['future' => 'constrained']);
        $section = Section::query()->firstOrFail();
        $response->assertRedirect("/faculty/{$section->id}/2031");
        $this->get("/faculty/{$section->id}/2031")->assertPage(fn (AssertableJson $p) => $p
            ->where('section.future', 'constrained')
            ->has('teams', 4)
            ->where('teams.0.name', 'Builder')
            ->has('replay.teams', 4)
            ->where('replay.teams.2.judgment', fn ($j) => abs((float) $j - (float) EngineFixtureTest::fixture('cutter')['judgment']) < 1e-6));
        $team = Team::query()->where('section_id', $section->id)->firstOrFail();
        $this->get("/faculty/{$section->id}/teams/{$team->id}/years/2029")->assertOk()->assertViewIs('ashby.play')->assertPage(fn (AssertableJson $p) => $p
            ->where('viewOnly', true)
            ->where('confirmed', true)
            ->has('results.years', 2));
    }

    public function test_the_live_teams_table_is_for_staff_and_follows_the_teams(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'teams' => $teams] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2027]);

        $this->actingAs($teams['builder']['chro']);
        Livewire::test(BoardTeams::class, ['sectionId' => $section->id, 'year' => 2027])->assertForbidden();

        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->actingAs($instructor);
        Livewire::test(BoardTeams::class, ['sectionId' => $section->id, 'year' => 2027])
            ->assertSee('Confirmed by Chief HR Officer')
            ->assertDontSee('0 / 1');
        Livewire::test(BoardTeams::class, ['sectionId' => $section->id, 'year' => 2027, 'show' => 'panel'])
            ->assertSee('0 / 1')
            ->assertDontSee('Confirmed by Chief HR Officer');
    }

    public function test_what_each_team_found_shows_facts_checks_the_flaw_and_the_answer(): void
    {
        // RW-D38: the instructor sees what each team drew out, quiet teams first.
        ['section' => $section, 'instructor' => $instructor, 'teams' => $teams] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2027]);
        $team = Team::query()->findOrFail($teams['builder']['team']->id);
        $this->actingAs($teams['builder']['chro']);
        Livewire::test(Table::class, ['teamId' => $team->id, 'year' => 2027])
            ->set('person', 'claire')->call('ask', 'What does the plan leave out?')->call('check', 'c1');
        $this->post('/play/2027/moment', ['text' => 'We will keep most offers and say why.', 'offers' => 200, 'to_step' => 3]);
        $this->actingAs($teams['cutter']['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('cutter')[2027])->assertRedirect();
        $this->actingAs($instructor);
        Livewire::test(BoardTeams::class, ['sectionId' => $section->id, 'year' => 2027])
            ->assertSee('What each team found in 2027')
            ->assertSee('1 of 8')->assertSee('0 of 8')
            ->assertSee('Check what the AI tools cost')
            ->assertSee('Found')
            ->assertSee('Missed')
            ->assertSee('Answered Maya Okafor')
            ->assertSee('The plan counts salaries only')
            ->assertSeeInOrder([$teams['cutter']['team']->name, $teams['builder']['team']->name]);
    }

    public function test_the_board_uses_plain_future_names_and_joins_lists_without_stray_dots(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'teams' => $teams] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2027]);
        $this->actingAs($instructor);

        $this->get("/faculty/{$section->id}/setup")->assertOk()
            ->assertSee('This class runs in the future where AI moved fast.')
            ->assertSee('AI helped people')
            ->assertSee('AI was held back')
            ->assertDontSee('the rapid future');
        $this->get('/faculty')->assertOk()->assertSee('AI moved fast')->assertSee('AI helped people')->assertSee('AI was held back');

        // Two teams confirm: each gets its own intake figure beside its name, and no list ends on a dot.
        foreach (['builder', 'cutter'] as $name) {
            $this->actingAs($teams[$name]['chro'])->post('/play/2027/confirm', ReferenceTeams::cards($name)[2027])->assertRedirect();
        }
        $this->actingAs($instructor);
        $panel = Livewire::test(BoardTeams::class, ['sectionId' => $section->id, 'year' => 2027, 'show' => 'panel']);
        $panel->assertSee('Team 1 ', false)->assertSee('Team 3 ', false);
        $this->assertMatchesRegularExpression('/Team 1 \d+% · Team 3 \d+%|Team 3 \d+% · Team 1 \d+%/', preg_replace('/\s+/', ' ', strip_tags($panel->html())) ?? '');
        $panel->assertDontSee('· </p>', false)->assertDontSee('·</p>', false);
        $this->assertDoesNotMatchRegularExpression('/·\s*<\/p>/', $panel->html());
    }

    public function test_the_open_note_shows_only_for_a_later_year_that_is_not_open_yet(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2027]);
        $this->actingAs($instructor);
        $note = 'as soon as their CHRO confirms the year before';

        $this->get("/faculty/{$section->id}/2029")->assertOk()->assertSee($note);
        $this->get("/faculty/{$section->id}/2027")->assertOk()->assertDontSee($note);

        $section->update(['open_through' => 2026]);
        $this->get("/faculty/{$section->id}/2027")->assertOk()->assertDontSee($note);
        $this->get("/faculty/{$section->id}/2029")->assertOk()->assertSee($note);
    }

    public function test_the_threads_lead_uses_plain_words(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour();
        $section->update(['future' => 'rapid', 'open_through' => 2031]);
        $this->actingAs($instructor)->get("/faculty/{$section->id}/after/2031")->assertOk()
            ->assertSee('once the year has closed')
            ->assertDontSee('the engine');
    }
}
