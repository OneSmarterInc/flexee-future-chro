<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Ai\Ask;
use App\Ashby\Ai\LlmClient;
use App\Ashby\Ai\LlmReply;
use App\Ashby\Ai\RankCheck;
use App\Ashby\Ai\ReplyCheck;
use App\Ashby\Ai\StubClient;
use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\SampleClass;
use App\Ashby\Game\ReferenceTeams;
use App\Livewire\Ashby\AskPanel;
use App\Models\Enrolment;
use App\Models\FacultyQuestion;
use App\Models\Section;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Layer 5: Ask Claude on every instructor page (F13), built the way the marketing strategy sim builds it (RW-D21).
 */
class AskClaudeTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    private StubClient $stub;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ashby.ai.enabled' => true]);
        $this->stub = new StubClient;
        $this->app->instance(LlmClient::class, $this->stub);
    }

    /** @return array{section: Section, team: Team, seats: array<string, User>, instructor: User} */
    private function classWithInstructor(): array
    {
        $made = $this->makeClass();
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $made['section']->staff()->attach($instructor->id, ['role' => 'owner']);
        foreach ($made['seats'] as $user) {
            Enrolment::query()->create(['section_id' => $made['section']->id, 'user_id' => $user->id, 'status' => 'active']);
        }
        RateLimiter::clear('ask:'.$made['section']->id);

        return $made + ['instructor' => $instructor];
    }

    private function panel(User $user, Section $section, string $page = 'run')
    {
        $this->actingAs($user);

        return Livewire::test(AskPanel::class, ['sectionId' => $section->id, 'page' => $page]);
    }

    private function toolUse(string $name, array $input = []): LlmReply
    {
        return new LlmReply('', 10, 5, 'stub', false, [['id' => 'tu_1', 'name' => $name, 'input' => $input]], [['type' => 'tool_use', 'id' => 'tu_1', 'name' => $name, 'input' => $input]]);
    }

    public function test_an_answer_built_on_a_lookup_is_shown_with_what_was_looked_at(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classWithInstructor();
        $this->stub->queue($this->toolUse('class_overview'), 'No team has confirmed 2027 yet.');
        $this->panel($instructor, $section)->set('question', 'Where is the class?')->call('ask')->assertSee('No team has confirmed 2027 yet.')->assertSee('Looked at: Class overview');
        $row = FacultyQuestion::query()->firstOrFail();
        $this->assertSame('shown', $row->status);
        $this->assertSame('run', $row->page);
        $this->assertSame($instructor->id, $row->user_id);
        $this->assertGreaterThan(0, $row->input_tokens);
    }

    public function test_a_figure_the_lookups_returned_passes_and_one_they_did_not_is_dropped(): void
    {
        ['section' => $section, 'team' => $team, 'seats' => $seats, 'instructor' => $instructor] = $this->classWithInstructor();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $lookup = app(Ask::class)->lookup($section, 'team_year', ['team' => $team->name, 'year' => 2027]);
        $figures = array_keys(ReplyCheck::dollarFigures($lookup));
        $this->assertNotEmpty($figures, 'The lookup should carry a dollar figure.');

        $this->stub->queue($this->toolUse('team_year', ['team' => $team->name, 'year' => 2027]), "{$team->name} made {$figures[0]} in profit in 2027.");
        $this->panel($instructor, $section)->set('question', 'How did the team do?')->call('ask')->assertSee($figures[0]);
        $this->assertSame('shown', FacultyQuestion::query()->latest('id')->firstOrFail()->status);

        $this->stub->queue($this->toolUse('team_year', ['team' => $team->name, 'year' => 2027]), "{$team->name} made \$987.6 million in profit in 2027.");
        $this->panel($instructor, $section)->set('question', 'And again?')->call('ask')->assertDontSee('made $987.6 million in profit', false)->assertSee('No answer was shown.');
        $row = FacultyQuestion::query()->latest('id')->firstOrFail();
        $this->assertSame('dropped', $row->status);
        $this->assertNull($row->answer);
        $this->assertStringContainsString('dollar figure', implode(' ', $row->dropped ?? []));
    }

    public function test_a_word_the_checks_refuse_drops_the_answer(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classWithInstructor();
        $this->stub->queue('As an AI, I think the model says Team 1 is ahead.');
        $this->panel($instructor, $section)->set('question', 'Who leads?')->call('ask');
        $this->assertSame('dropped', FacultyQuestion::query()->firstOrFail()->status);
    }

    public function test_the_class_switch_turns_it_off_and_the_switch_page_accepts_it(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classWithInstructor();
        $this->actingAs($instructor)->post("/faculty/{$section->id}/ai", ['feature' => 'ask', 'on' => 0])->assertRedirect();
        $this->assertContains('ask', $section->refresh()->ai_off ?? []);
        $this->panel($instructor, $section)->assertSee('Ask Claude is off for this class.')->set('question', 'Anything?')->call('ask')->assertSee('Ask Claude is off for this class.');
        $this->assertSame(0, FacultyQuestion::query()->count());
    }

    public function test_the_site_ceiling_and_the_burst_limit_stop_it(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classWithInstructor();
        FacultyQuestion::query()->create(['section_id' => $section->id, 'user_id' => $instructor->id, 'page' => 'run', 'question' => 'Earlier', 'status' => 'shown', 'cost_usd' => '50.0000']);
        $this->panel($instructor, $section)->set('question', 'One more?')->call('ask')->assertSee("This month's spending limit for Ask Claude has been reached.");
        $this->assertSame([], $this->stub->calls);

        FacultyQuestion::query()->delete();
        for ($i = 0; $i < Ask::BURST; $i++) {
            RateLimiter::hit('ask:'.$section->id, Ask::BURST_SECONDS);
        }
        $this->panel($instructor, $section)->set('question', 'Too many?')->call('ask')->assertSee('That is a lot of questions in a short time.');
    }

    public function test_a_class_may_have_a_monthly_count_but_none_is_set_by_default(): void
    {
        $this->assertSame(0, (int) config('ashby.ask.per_class_month'));
        ['section' => $section, 'instructor' => $instructor] = $this->classWithInstructor();
        config(['ashby.ask.per_class_month' => 1]);
        FacultyQuestion::query()->create(['section_id' => $section->id, 'user_id' => $instructor->id, 'page' => 'run', 'question' => 'Earlier', 'status' => 'shown']);
        $this->panel($instructor, $section)->set('question', 'Another?')->call('ask')->assertSee('This class has used its questions for the month.');
    }

    public function test_only_staff_of_the_class_can_use_the_panel(): void
    {
        ['section' => $section, 'seats' => $seats] = $this->classWithInstructor();
        $other = User::factory()->create(['role' => User::ROLE_FACULTY]);
        foreach ([$other, $seats['chro']] as $user) {
            $this->panel($user, $section)->assertStatus(404);
        }
    }

    public function test_the_panel_is_on_every_class_page_for_staff_and_never_for_a_team(): void
    {
        ['section' => $section, 'team' => $team, 'seats' => $seats, 'instructor' => $instructor] = $this->classWithInstructor();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->actingAs($instructor);
        foreach (['', '/setup', '/after', '/replay', '/2027', "/teams/{$team->id}/years/2027"] as $path) {
            $this->get("/faculty/{$section->id}{$path}")->assertOk()->assertSee('data-test="ask-open"', false);
        }
        $this->get('/faculty')->assertOk()->assertDontSee('data-test="ask-open"', false);
        $this->actingAs($seats['chro'])->get('/play')->assertDontSee('data-test="ask-open"', false);
    }

    public function test_the_lookups_name_nobody_and_each_page_has_three_starters(): void
    {
        ['section' => $section, 'team' => $team, 'seats' => $seats] = $this->classWithInstructor();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $ask = app(Ask::class);
        $text = implode("\n", [
            $ask->lookup($section, 'class_overview', []),
            $ask->lookup($section, 'year_spread', ['year' => 2027]),
            $ask->lookup($section, 'team_year', ['team' => $team->name, 'year' => 2027]),
            $ask->lookup($section, 'replay', []),
        ]);
        foreach ($seats as $user) {
            $this->assertStringNotContainsString($user->name, $text);
            $this->assertStringNotContainsString($user->email, $text);
        }
        $this->assertStringContainsString($team->name, $text);
        $this->assertSame('No such lookup.', $ask->lookup($section, 'delete_everything', []));
        $this->assertSame('No team with that name.', $ask->lookup($section, 'team_year', ['team' => 'Nobody', 'year' => 2027]));

        $starters = (array) app(ContentPack::class)->file('faculty')['ask']['starters'];
        foreach (['start', 'setup', 'run', 'after', 'replay', 'team'] as $page) {
            $this->assertCount(3, $starters[$page]);
        }
    }

    public function test_the_replay_lookup_gives_plain_future_names_and_each_places_from_code(): void
    {
        ['instructor' => $instructor] = $this->classWithInstructor();
        $section = app(SampleClass::class)->make($instructor, 'rapid');
        $lookup = app(Ask::class)->lookup($section, 'replay', []);

        foreach (['AI moved fast', 'AI helped people', 'AI was held back'] as $name) {
            $this->assertStringContainsString($name, $lookup);
        }
        foreach (['rapid ', 'complement ', 'constrained '] as $code) {
            $this->assertStringNotContainsString($code, $lookup);
        }
        $this->assertStringContainsString('(ranked ', $lookup);
        $this->assertStringContainsString(' of 4)', $lookup);
        $this->assertMatchesRegularExpression('/first in one future and last in another|No team was first in one future/', $lookup);
        // The place a team is told it took in a future is the place its own scores give it.
        preg_match_all('/^(?!Reference)([^:\n]+): (.+?); judgment/m', $lookup, $teams, PREG_SET_ORDER);
        $this->assertCount(4, $teams);
        $this->assertNull(RankCheck::failure('Nothing to check here.', [$lookup]));
    }

    public function test_a_starter_asks_its_question(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classWithInstructor();
        $this->panel($instructor, $section, 'run')->call('starter', 0)->assertSee('Which teams have not confirmed the open year?');
        $this->assertSame('Which teams have not confirmed the open year?', FacultyQuestion::query()->firstOrFail()->question);
    }
}
