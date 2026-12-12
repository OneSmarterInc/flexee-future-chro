<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Game\PlayState;
use App\Ashby\Game\ReferenceTeams;
use App\Ashby\Game\Seats;
use App\Livewire\Ashby\Table;
use App\Models\TableMessage;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The Blade play page and its Livewire table (design/15-livewire-migration.md, PR 3).
 */
class PlayPageTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    public function test_every_step_of_every_year_draws(): void
    {
        ['seats' => $seats] = $this->makeClass('complement', 2034, 'full');
        $this->actingAs($seats['chro']);
        $cards = ReferenceTeams::cards('middle', PlayState::FULL_YEARS);
        foreach (PlayState::FULL_YEARS as $year) {
            foreach ([0, 1, 2, 3] as $step) {
                $this->get("/play/{$year}?step={$step}")->assertOk()->assertViewIs('ashby.play')->assertViewHas('step', $step);
            }
            $this->post("/play/{$year}/confirm", $cards[$year])->assertRedirect("/play/{$year}?step=4");
            $this->get("/play/{$year}")->assertOk()->assertViewHas('step', 4)->assertSee($year === 2034 ? 'handover' : 'Next', false);
            $this->get("/play/{$year}?step=3")->assertOk()->assertSee('disabled', false);
        }
    }

    public function test_the_results_step_waits_for_the_confirm(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent'])->get('/play/2027?step=4')->assertViewHas('step', 3);
    }

    public function test_moving_between_steps_saves_the_moment_and_the_cards(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $this->post('/play/2027/moment', ['text' => 'Keep most offers.', 'offers' => 180, 'to_step' => 3])->assertRedirect('/play/2027?step=3');
        $this->post('/play/2027/cards', $this->cards(['tutor' => 40, 'offers' => 180, 'to_step' => 2]))->assertRedirect('/play/2027?step=2');
        $row = TeamYear::query()->where('team_id', $team->id)->firstOrFail();
        $this->assertSame('Keep most offers.', $row->moment);
        $this->assertSame(40, (int) ($row->cards['tutor'] ?? 0));
        $this->assertSame(180, (int) ($row->cards['offers'] ?? 0));
        // The cards step posts every card, shown or not, so the form round-trips.
        $this->get('/play/2027?step=3')->assertSee('name="planning" value="hr"', false)->assertSee('name="offers" value="180"', false);
    }

    public function test_the_results_page_saves_the_paragraph_and_moves_on(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', $this->cards())->assertRedirect();
        $this->post('/play/2027/paragraph', ['paragraph' => 'We watch the reviewers.', 'after' => 'next'])->assertRedirect('/play/2029');
        $this->assertSame('We watch the reviewers.', TeamYear::query()->where('team_id', $team->id)->value('paragraph'));
        $this->post('/play/2027/paragraph', ['paragraph' => 'Changed.', 'to_step' => 3])->assertRedirect('/play/2027?step=3');
    }

    public function test_the_meeting_has_its_full_name_once_and_short_names_after(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->get('/play/2027?step=1')->assertOk()
            ->assertSee('The annual HR strategy meeting')
            ->assertSee('Meeting time')
            ->assertSee('The strategy meeting')
            ->assertDontSee('Table time')
            ->assertDontSee('The table');
    }

    public function test_the_table_asks_and_checks_for_the_team(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['learning']);
        Livewire::test(Table::class, ['teamId' => $team->id, 'year' => 2027])
            ->assertSet('person', 'daniel')
            ->call('ask', 'What do the graduates think?')
            ->assertHasNoErrors()
            ->assertSee('What do the graduates think?')
            ->assertDispatched('minutes-left', minutes: 14)
            ->set('person', 'claire')
            ->set('question', 'Who checked the plan?')
            ->call('ask')
            ->assertSet('question', '')
            ->call('check', 'c2')
            ->assertSee('4 of');
        $row = TeamYear::query()->where('team_id', $team->id)->firstOrFail();
        $this->assertSame(2, TableMessage::query()->where('team_id', $team->id)->count());
        $this->assertSame(4, $row->checking_used);
        $this->assertSame(6, $row->minutes_used);
    }

    public function test_the_wording_pass_reaches_every_screen(): void
    {
        // RW-D50 part 2: the opening, the year line, the colleague's request, the meeting's two halves, the key to
        // the kinds of work, people beside layoffs, the results story, each family's own titles and the paragraph note.
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro']);
        $this->get('/play/2027')->assertOk()->assertSee("The job you're stepping into")->assertSee('Over three years')->assertDontSee('data-test="year-of"', false);
        $this->get('/play/2027?step=2')->assertSee('needs an answer now. This year it&#039;s Maya Okafor', false)->assertSee('Your answer goes into your decisions');
        $this->get('/play/2027?step=3')->assertSee('People do it: slow, and people learn.')->assertSee('10% (about 52 people)')->assertSee('Trust falls about 15 points');
        Livewire::test(Table::class, ['teamId' => $team->id, 'year' => 2027])
            ->assertSee('Talk to your colleagues')->assertSee('Check the document')->assertSee('Cares about: savings she can show this year.')
            ->call('ask', 'What do the graduates think?')->assertSee('Meeting time: 1 of 15 minutes · checks: 0 of up to 10');
        // Item 69: each change saves as it's made.
        $this->get('/play/2027?step=3')->assertSee('data-test="saved"', false);
        $this->postJson('/play/2027/cards', $this->cards())->assertOk()->assertJson(['saved' => true]);
        $this->postJson('/play/2027/cards', array_merge($this->cards(), ['forecast' => ['rapid' => 90, 'complement' => 30, 'constrained' => 30]]))->assertStatus(422);
        $this->post('/play/2027/confirm', $this->cards())->assertRedirect();
        $this->post('/play/2027/paragraph', ['paragraph' => 'We watch the reviewers.', 'to_step' => 3]);
        $this->get('/play/2027?step=4')->assertOk()
            ->assertSee('Senior associates')->assertSee('Heads of function')->assertDontSee('>Experienced<', false)
            ->assertSee('Future managers coming up')->assertSee('when they start to leave')->assertSee('data-test="fact-line"', false)
            ->assertSee('over the two years')->assertSee('Your paragraph saves when you press any button below.')->assertSee('Saved.');
        $this->get('/play/2029')->assertOk()->assertSee('Year 2 of 3.');
        // RW-D42: the full dials on the brief and Results, the slim strip on the steps between.
        // RW-D68: one pinned strip on every step, labelled start or end of the year.
        $this->get('/play/2029')->assertSee('data-test="dials-pin"', false)->assertDontSee('data-test="dials"', false)->assertSee('Start of 2029')->assertSee('Checking load');
        $this->get('/play/2029?step=1')->assertSee('data-test="dials-mini"', false)->assertDontSee('data-test="dials"', false)->assertSee('data-test="dials-pin"', false);
        $this->get('/play/2027?step=4')->assertSee('data-test="dials-pin"', false)->assertSee('End of 2028')->assertSee('Green at 60 or more')
            ->assertSee('Why profit moved')->assertSee('(the firm as you found it) to')->assertSee('Where the money moved:')->assertSee('What your choices did:')->assertSee('The parts don&#039;t add exactly', false);
        $this->get('/play/2027?step=0')->assertSee('No year before to compare');
    }

    public function test_the_table_turns_away_other_teams_staff_and_a_confirmed_year(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        ['seats' => $others] = $this->makeClass();
        $this->actingAs($others['chro']);
        Livewire::test(Table::class, ['teamId' => $team->id, 'year' => 2027])->assertForbidden();

        $this->actingAs($seats['chro']);
        Livewire::test(Table::class, ['teamId' => $team->id, 'year' => 2027, 'viewOnly' => true])->assertForbidden();

        $this->post('/play/2027/confirm', $this->cards())->assertRedirect();
        Livewire::test(Table::class, ['teamId' => $team->id, 'year' => 2027])->call('ask', 'Too late?')->assertStatus(409);
        $this->assertSame(0, TableMessage::query()->count());
    }

    public function test_the_chro_gives_seats_to_teammates_and_the_chro_seat_never_goes_empty(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->get('/play/2027')->assertOk()->assertSee('Who holds which role');
        $this->actingAs($seats['talent'])->get('/play/2027')->assertOk()->assertDontSee('Who holds which role');

        $this->actingAs($seats['talent'])->post('/play/2027/seats', ['person' => $seats['talent']->id, 'seats' => ['chro']])->assertForbidden();

        $this->actingAs($seats['chro'])->post('/play/2027/seats', ['person' => $seats['talent']->id, 'seats' => ['talent', 'learning']])->assertSessionHasNoErrors();
        $held = fn (User $u): array => Seats::held($team->members()->where('users.id', $u->id)->first()?->pivot);
        $this->assertSame(['talent', 'learning'], $held($seats['talent']));
        $this->assertSame([], $held($seats['learning']));

        $this->post('/play/2027/seats', ['person' => $seats['chro']->id])->assertSessionHasErrors('seats');
        $this->assertSame(['chro'], $held($seats['chro']), 'The CHRO seat stays held.');

        $this->post('/play/2027/seats', ['person' => $seats['talent']->id, 'seats' => ['chro', 'talent']])->assertSessionHasNoErrors();
        $this->post('/play/2027/confirm', $this->cards())->assertSessionHasErrors('confirm');
        $this->actingAs($seats['talent'])->post('/play/2027/confirm', $this->cards())->assertSessionHasNoErrors();
    }
}
