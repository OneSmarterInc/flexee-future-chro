<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Ai\LlmClient;
use App\Ashby\Ai\StubClient;
use App\Ashby\Game\ReferenceTeams;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Layout fixes from Vikram's walk of 11 Dec 2026 (items 5, 8, 9, 13, 14, 23, 25, 28). */
class WalkElevenTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    public function test_the_decide_step_has_panels_a_jump_bar_and_a_pinned_meter(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro']);
        $this->get('/play/2027?step=3')->assertOk()
            ->assertSee('data-test="dials-pin"', false)->assertSee('data-test="decide-jump"', false)
            ->assertSee('href="#card-governance"', false)->assertSee('id="card-chro"', false)
            ->assertSee('data-test="panel-talent"', false)->assertSee('Chief HR Officer');
        // RW-D68: the strip is on every step now, the brief too.
        $this->get('/play/2027?step=0')->assertSee('data-test="dials-pin"', false)->assertSee('Start of 2027');
    }

    public function test_the_request_starts_with_nothing_picked_and_needs_a_choice_to_move_on(): void
    {
        ['seats' => $seats, 'team' => $team] = $this->makeClass();
        $this->actingAs($seats['chro']);
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $page = $this->get('/play/2029?step=2')->assertOk()->assertSee('data-test="moment-next"', false)->assertSee('x-data="{ picked: false }"', false);
        $this->assertStringNotContainsString('value="hr" checked', (string) $page->getContent());
        $this->from('/play/2029?step=2')->post('/play/2029/moment', ['text' => '', 'to_step' => 3])->assertSessionHasErrors('planning');
        $this->from('/play/2029?step=2')->post('/play/2029/moment', ['text' => '', 'to_step' => 1])->assertSessionHasNoErrors();
        $this->post('/play/2029/moment', ['planning' => 'joint', 'text' => '', 'to_step' => 3])->assertSessionHasNoErrors();
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', 2029)->firstOrFail();
        $this->assertSame('joint', $row->cards['planning'] ?? null);
        $this->assertSame('', $row->moment);
        $this->assertMatchesRegularExpression('/value="joint"\s+checked/', (string) $this->get('/play/2029?step=2')->getContent());
        $this->get('/play/2029?step=2')->assertSee('x-data="{ picked: true }"', false);
        $this->get('/play/2027?step=2')->assertSee('x-data="{ picked: true }"', false);
    }

    public function test_results_compare_people_with_the_start_of_the_year_and_the_top_bar_fits(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro']);
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2029/moment', ['planning' => 'joint', 'text' => 'Dear Arjun, together.', 'to_step' => 3]);
        $this->post('/play/2029/confirm', ReferenceTeams::cards('builder')[2029])->assertRedirect();
        $this->get('/play/2029?step=4')->assertOk()->assertSee('Start of 2029')->assertSee('Start of 2027')
            ->assertSee('data-test="levels-year-start"', false)->assertSee('data-test="fact-line"', false)
            ->assertSee('data-test="bar-who"', false);
        $this->get('/play/2027?step=4')->assertDontSee('data-test="levels-year-start"', false);
    }

    public function test_what_each_team_found_shows_a_number_without_a_message_and_teach_names_the_next_segment(): void
    {
        ['section' => $section, 'seats' => $seats] = $this->makeClass('rapid', 2027);
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $this->actingAs($seats['chro']);
        $this->post('/play/2027/moment', ['offers' => 200, 'text' => '', 'to_step' => 3]);
        $this->post('/play/2027/confirm', array_merge(ReferenceTeams::cards('builder')[2027], ['offers' => 200]))->assertRedirect();
        $section->update(['closed_through' => 2027]);
        $this->actingAs($instructor)->get("/faculty/{$section->id}/2027")->assertOk()
            ->assertSee('200 offers · no message written');
        $this->get("/faculty/{$section->id}/teach")->assertOk()
            ->assertSee('Next: Who checks the work?, after you close 2029.')
            ->assertSee('data-test="teach-exercise"', false);
    }

    public function test_asking_daniel_sends_the_button_and_comes_back_to_the_paragraph(): void
    {
        config(['ashby.ai.enabled' => true]);
        $this->app->instance(LlmClient::class, new StubClient);
        ['seats' => $seats] = $this->makeClass('complement', 2027);
        $this->actingAs($seats['chro']);
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $page = $this->get('/play/2027?step=4')->assertOk()->assertSee('data-test="ask-daniel"', false)->getContent();
        // Walk of 12 Dec: a button disabled on submit is left out of the form, so the reply was never asked for.
        $this->assertDoesNotMatchRegularExpression('/name="after" value="feedback"[^>]*x-bind:disabled="[^"]*sending/', (string) $page);
        $this->from('/play/2027?step=4')->post('/play/2027/paragraph', ['paragraph' => 'We now believe AI is steady.'])
            ->assertRedirect('/play/2027?step=4#looking-ahead');
    }
}
