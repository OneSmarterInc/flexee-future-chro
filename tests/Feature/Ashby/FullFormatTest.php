<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Admin\Calendar;
use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Engine\ModelData;
use App\Ashby\Game\Cards;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\ReferenceTeams;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;
use Tests\Unit\Ashby\EngineFixtureTest;

/**
 * The full format (FF-D5): a decision every year from 2027 to 2034, then the replay.
 */
class FullFormatTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    public function test_each_reference_team_played_every_year_through_the_routes_matches_its_fixture(): void
    {
        $engine = new AshbyEngine(new ModelData);
        foreach (EngineFixtureTest::TEAMS as $name) {
            ['team' => $team, 'seats' => $seats] = $this->makeClass('rapid', 2034, 'full');
            $this->actingAs($seats['chro']);
            foreach (ReferenceTeams::cards($name, PlayState::FULL_YEARS) as $year => $cards) {
                $this->get('/play')->assertRedirect("/play/{$year}");
                $this->post("/play/{$year}/confirm", $cards)->assertRedirect("/play/{$year}?step=4");
            }
            $fixture = EngineFixtureTest::fixture($name);
            $played = app(PlayState::class)->decisions(Team::query()->findOrFail($team->id));
            $this->assertCount(8, $played);
            foreach (ModelData::FUTURES as $future) {
                $rows = $engine->play($played, $future);
                foreach ($fixture['futures'][$future]['rows'] as $i => $row) {
                    foreach (['profit', 'revenue', 'headcount', 'trust', 'strain', 'expert_bench'] as $field) {
                        $this->assertEqualsWithDelta((float) $row[$field], (float) $rows[$i][$field], max(1e-4, 1e-6 * abs((float) $row[$field])), "{$name} {$future} {$row['year']} {$field}.");
                    }
                    $this->assertSame($row['notes'], $rows[$i]['notes'], "{$name} {$future} {$row['year']} notes.");
                }
            }
            $this->get('/play/2028')->assertPage(fn (AssertableJson $p) => $p->has('results.years', 1)->where('results.years.0.year', 2028));
            $this->get('/play/2034')->assertPage(fn (AssertableJson $p) => $p->has('results.years', 2)->where('results.years.1.year', 2035));
            $this->get('/play')->assertRedirect('/play/replay');
            $this->get('/play/replay')->assertViewIs('ashby.replay')->assertSee('Your decisions, year by year')->assertSee('AI works alone on')->assertSee('Graduate offers in client work:')->assertPage(fn (AssertableJson $p) => $p->where('replay.judgment', fn ($j) => abs((float) $j - (float) $fixture['judgment']) < 1e-6));
            // RW-D45 to RW-D47: two signals a year, the evidence and the board's answer on Results, and the ending.
            $this->get('/play/2028?step=0')->assertSee('Two signals this year');
            $this->get('/play/2034')->assertSee("The board's answer")->assertSee('In 2035 AI could do');
            $this->get('/play/replay')->assertSee('Your eight years in one view')->assertSee('What your plan did in each future')
                ->assertSee('What this simulation teaches')->assertSee("The board's answer")->assertSee('The CHRO of the future')->assertSee('Take it back to your own organization');
        }
    }

    public function test_the_new_choices_reach_the_engine_the_results_and_the_record(): void
    {
        // RW-D49: Sofia's request, the promotion card and the record at the end.
        ['team' => $team, 'seats' => $seats] = $this->makeClass('rapid', 2034, 'full');
        $this->actingAs($seats['chro']);
        $cards = ReferenceTeams::cards('middle', PlayState::FULL_YEARS);
        $this->post('/play/2027/confirm', $cards[2027])->assertRedirect();
        $this->post('/play/2028/moment', ['sofia' => 'agree', 'text' => 'Sofia, four days it is.'])->assertSessionHasNoErrors();
        $this->post('/play/2028/moment', ['text' => 'No choice made.'])->assertSessionHasErrors('sofia');
        $saved = TeamYear::query()->where('team_id', $team->id)->where('year', 2028)->firstOrFail();
        $this->assertSame('agree', $saved->cards['sofia']);
        $this->post('/play/2028/confirm', array_merge($cards[2028], ['sofia' => 'agree']))->assertRedirect();
        $this->get('/play/2028')->assertSee('Sofia Lindqvist moved to four days and stayed.');
        $played = app(PlayState::class)->decisions(Team::query()->findOrFail($team->id));
        $this->assertSame('agree', $played['2028']['sofia']);
        foreach ([2029, 2030] as $year) {
            $this->post("/play/{$year}/confirm", array_merge($cards[$year], $year === 2030 ? ['discount' => 'yes'] : []))->assertRedirect();
        }
        $this->get('/play/2031?step=3')->assertSee("How you decide who's ready to be a manager")->assertDontSee('Retrain operations people');
        $this->post('/play/2031/confirm', array_merge($cards[2031], ['promotion' => 'engagement']))->assertRedirect();
        $played = app(PlayState::class)->decisions(Team::query()->findOrFail($team->id));
        $this->assertSame('engagement', $played['2031']['promotion']);
        $this->assertSame('yes', $played['2030']['discount']);
    }

    public function test_the_faculty_replay_lists_each_teams_decisions_and_the_page_has_a_quiet_refresh(): void
    {
        ['seats' => $seats, 'section' => $section] = $this->makeClass('rapid', 2034, 'full');
        $this->actingAs($seats['chro']);
        foreach (ReferenceTeams::cards('builder', PlayState::FULL_YEARS) as $year => $cards) {
            $this->post("/play/{$year}/confirm", $cards)->assertRedirect();
        }
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->get("/faculty/{$section->id}/replay")->assertOk()
            ->assertSee('Your decisions, year by year')->assertSee('replay-decisions', false)
            ->assertSee('AI works alone on')->assertSee('Reconnecting', false)
            ->assertSee('The numbers behind the results')->assertSee('data-test="assumptions"', false);
    }

    public function test_the_waiting_notes_name_the_last_year_of_this_class_and_empty_cells_show_a_dash(): void
    {
        ['section' => $section] = $this->makeClass('rapid', 2034, 'full');
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->get("/faculty/{$section->id}/replay")->assertOk()
            ->assertSee('once every team has confirmed 2034')->assertDontSee('confirmed 2031')
            ->assertSee('You can write the note once the replay shows.');
        $this->get("/faculty/{$section->id}/2027")->assertOk()->assertSee('<td class="n">—</td>', false)
            ->assertSee('What the columns mean')->assertSee('Plan checks');
        $this->get("/faculty/{$section->id}/after")->assertOk()->assertSee('Nothing to show yet. This fills in once a team confirms 2027.');
    }

    public function test_odds_must_add_to_100_and_the_replay_scores_them_with_the_plan_record(): void
    {
        ['seats' => $seats, 'section' => $section] = $this->makeClass('complement', 2034, 'full');
        $this->actingAs($seats['chro']);
        $this->get('/play/2027?step=3')->assertSee('Your odds on the three futures');
        $cards = ReferenceTeams::cards('builder', PlayState::FULL_YEARS);
        $this->post('/play/2027/confirm', $cards[2027] + ['forecast' => ['rapid' => 50, 'complement' => 30, 'constrained' => 30]])
            ->assertSessionHasErrors('forecast');
        foreach ($cards as $year => $c) {
            if ($year === 2029) {
                $this->get('/play/2029?step=3')->assertSee('value="80"', false);
            }
            $odds = $year === 2027 ? [] : ['forecast' => ['rapid' => 10, 'complement' => 80, 'constrained' => 10]];
            $this->post("/play/{$year}/confirm", $c + $odds)->assertRedirect();
        }
        $this->get('/play/replay')->assertOk()
            ->assertSee('How well you read the signals')->assertSee('2027: 33% (left at even odds)')->assertSee('2028: 80%')
            ->assertSee('Your forecast score: 0.14', false)
            ->assertSee('How you used the plan checks')->assertSee('In the years the plan was sound')
            ->assertSee('You found what was wrong in 0 of the 6 years it was wrong.');
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->get("/faculty/{$section->id}/replay")->assertOk()->assertSee('Forecast score');
        $this->get("/faculty/{$section->id}/after?year=2028")->assertOk();
    }

    public function test_a_guided_first_year_shows_two_workflows_and_a_primer(): void
    {
        ['seats' => $seats, 'section' => $section] = $this->makeClass('complement', 2034, 'full');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get("/faculty/{$section->id}/setup")->assertSee('Guided first year')->assertSee('Turn it on');
        $this->post("/faculty/{$section->id}/guided", ['guided' => 1])->assertSessionHasNoErrors();
        $this->get("/faculty/{$section->id}/after")->assertSee('Mark each paragraph on four parts');
        $this->actingAs($seats['chro']);
        $this->get('/play/2027?step=0')->assertSee('how a firm like Ashby Calder grows its people');
        $page = $this->get('/play/2027?step=3')->assertSee('data-test="guided-note"', false)->assertSee('aria-label="Audit testing"', false)
            ->assertDontSee('aria-label="Billing"', false)->assertSee('name="workflows[billing]"', false);
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder', PlayState::FULL_YEARS)[2027])->assertRedirect();
        $this->get('/play/2028?step=3')->assertSee('aria-label="Billing"', false)->assertDontSee('data-test="primer"', false)
            ->assertDontSee('hold for two years');
        $this->get('/play/2027?step=4')->assertSee('Start of 2027')->assertSee('Heads of function')->assertDontSee('over the two years');

        $this->actingAs($admin)->post("/faculty/{$section->id}/guided", ['guided' => 0])->assertSessionHasErrors('board');
    }

    public function test_a_team_that_kept_work_with_people_is_not_told_its_ai_savings_arrived(): void
    {
        ['seats' => $seats, 'section' => $section] = $this->makeClass('complement', 2034, 'full');
        $section->update(['format' => 'term']);
        $this->actingAs($seats['chro']);
        $this->post('/play/2027/confirm', Cards::defaults())->assertRedirect();
        $this->get('/play/2028?step=0')->assertSee('You kept the work with people')->assertDontSee('The savings from AI arrived')
            ->assertSee('This year is one week');
        $this->get('/play/2027?step=4')->assertSee("I'm learning the work the old way")->assertDontSee('Half my friends');
        $this->get('/play/2028?step=1')->assertSee('Staff say their workload is about right')->assertSee('you have 12 minutes')->assertSee('up to 8 of your 12 minutes');
    }

    public function test_a_retirement_is_not_told_as_a_vendor_loss(): void
    {
        ['seats' => $seats] = $this->makeClass('rapid', 2034, 'full');
        $this->actingAs($seats['chro']);
        foreach (ReferenceTeams::cards('builder', PlayState::FULL_YEARS) as $year => $cards) {
            if ($year > 2032) {
                break;
            }
            $this->post("/play/{$year}/confirm", $cards)->assertRedirect("/play/{$year}?step=4");
        }

        $this->get('/play/2032?step=4')
            ->assertSee(': Ruth Adeyemi retired, and you kept', false)
            ->assertDontSee("the vendor's new terms cost");
    }

    public function test_the_new_years_have_a_shorter_table(): void
    {
        ['seats' => $seats] = $this->makeClass('complement', 2028, 'full');
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->get('/play/2028')->assertPage(fn (AssertableJson $p) => $p
            ->where('minutesLeft', 12)
            ->where('checkingMinutes', 8)
            ->has('people', 3)
            ->where('people.2.key', 'tomas')
            ->where('words.brief.title', 'January 2028')
            ->where('standing.year', 2027));
        $this->post('/play/2028/check', ['check' => 'c7'])->assertSessionHasNoErrors();
        $this->post('/play/2028/check', ['check' => 'c8'])->assertSessionHasNoErrors();
        $this->post('/play/2028/check', ['check' => 'c9'])->assertSessionHasNoErrors();
        $this->post('/play/2028/ask', ['person' => 'claire', 'question' => 'Where did the rest of the savings go?'])->assertSessionHasNoErrors();
        $this->get('/play/2028')->assertPage(fn (AssertableJson $p) => $p->where('checkingUsed', 8)->where('minutesLeft', 3)->where('people.0.messages.0.new', true));
    }

    public function test_ruth_s_terms_are_set_in_the_2032_moment_and_change_the_numbers(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass('complement', 2032, 'full');
        $this->actingAs($seats['chro']);
        $cards = ReferenceTeams::cards('middle', PlayState::FULL_YEARS);
        foreach ([2027, 2028, 2029, 2030, 2031] as $year) {
            $this->post("/play/{$year}/confirm", $cards[$year])->assertRedirect();
        }
        $this->get('/play/2032')->assertPage(fn (AssertableJson $p) => $p->where('words.moment.sets', 'ruth')->has('words.moment.choices', 3));
        $this->post('/play/2032/moment', ['text' => 'Stay and teach.', 'ruth' => 'nope'])->assertSessionHasErrors('ruth');
        $this->post('/play/2032/moment', ['text' => 'Stay and teach.', 'ruth' => 'stay'])->assertSessionHasNoErrors();
        $this->get('/play/2032')->assertPage(fn (AssertableJson $p) => $p->where('cards.ruth', 'stay'));
        $this->post('/play/2032/confirm', array_merge($cards[2032], ['ruth' => 'stay']))->assertRedirect();

        $rows = app(PlayState::class)->rows(Team::query()->findOrFail($team->id), 2035);
        $notes = array_merge(...array_map(fn (array $r): array => $r['notes'], $rows));
        $this->assertContains('Ruth Adeyemi retired; 85% of her knowledge kept', $notes, 'She stays two years and teaches the hard cases (item 99).');
        $this->assertSame([], $rows[5]['notes'], 'She is still at work in 2032.');
    }

    public function test_the_handover_runs_to_300_words_and_no_more(): void
    {
        ['seats' => $seats] = $this->makeClass('complement', 2034, 'full');
        $this->actingAs($seats['chro']);
        foreach (ReferenceTeams::cards('builder', PlayState::FULL_YEARS) as $year => $cards) {
            $this->post("/play/{$year}/confirm", $cards)->assertRedirect();
        }
        $this->post('/play/2033/paragraph', ['paragraph' => str_repeat('word ', 320)])->assertSessionHasNoErrors();
        $this->post('/play/2034/paragraph', ['paragraph' => str_repeat('word ', 320)])->assertSessionHasErrors('paragraph');
        $this->post('/play/2034/paragraph', ['paragraph' => str_repeat('word ', 290)])->assertSessionHasNoErrors();
    }

    public function test_the_board_runs_eight_years_and_the_workshop_calendar_takes_two_half_days(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $lead = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($admin)->post('/admin/classes', ['name' => 'Full', 'format' => 'workshop', 'length' => 'full', 'instructor_id' => $lead->id, 'teams' => 1])->assertSessionHasNoErrors();
        $section = Section::query()->firstOrFail();
        $this->assertSame('full', $section->length);

        $this->actingAs($lead)->get("/faculty/{$section->id}")->assertPage(fn (AssertableJson $p) => $p->has('years', 8)->where('years.7.year', 2034)->where('lastYear', 2034));
        $this->post("/faculty/{$section->id}/future", ['future' => 'rapid']);
        $this->post("/faculty/{$section->id}/years/2027/open")->assertSessionHasNoErrors();
        $this->post("/faculty/{$section->id}/years/2029/open")->assertSessionHasErrors('board');
        $this->post("/faculty/{$section->id}/years/2028/open")->assertSessionHasNoErrors();
        $this->post("/faculty/{$section->id}/years/2027/close")->assertSessionHasNoErrors();
        $this->assertSame(2027, $section->fresh()?->closed_through);
        $this->get("/faculty/{$section->id}/2027")->assertOk()->assertSee('2027 is closed and every team', false);

        $plan = Calendar::plan('workshop', CarbonImmutable::parse('2027-03-01 09:00', 'UTC'), PlayState::FULL_YEARS);
        $local = array_map(fn (array $t): string => $t['opens_at']->format('D H:i'), $plan);
        $this->assertSame(['Mon 09:00', 'Mon 09:55', 'Mon 10:50', 'Mon 11:45', 'Tue 09:00', 'Tue 09:55', 'Tue 10:50', 'Tue 11:45'], array_values($local));
        $this->assertSame('09:45', $plan[2027]['closes_at']->format('H:i'));
        $this->post("/faculty/{$section->id}/calendar/fill", ['first' => '2027-03-01T09:00'])->assertSessionHasNoErrors();
        $this->get("/faculty/{$section->id}")->assertPage(fn (AssertableJson $p) => $p->where('calendar.2031.opens_at', '2027-03-02T09:00'));
    }

    public function test_the_full_format_briefs_say_one_year_has_passed(): void
    {
        ['seats' => $seats] = $this->makeClass('complement', 2029, 'full');
        $this->actingAs($seats['chro']);
        foreach ([2027, 2028] as $year) {
            $this->post("/play/{$year}/confirm", ReferenceTeams::cards('builder', PlayState::FULL_YEARS)[$year])->assertRedirect();
        }
        $this->get('/play/2029')->assertPage(fn (AssertableJson $p) => $p->where('words.brief.paragraphs.0', fn ($t) => str_starts_with((string) $t, 'Two years in.')));
    }
}
