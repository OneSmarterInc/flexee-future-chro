<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Game\ReferenceTeams;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What a team sees when something changes while it waits or plays (S3, S5, S6).
 */
class PlayNewsTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    public function test_a_waiting_team_is_told_when_its_year_opens(): void
    {
        ['section' => $section, 'seats' => $seats] = $this->makeClass(openThrough: 2026);
        $this->actingAs($seats['chro'])->get('/play')->assertViewHas('poll', true)->assertSee('every 30 seconds');
        $this->getJson('/play/status')->assertOk()->assertExactJson(['go' => null, 'year' => null, 'changed' => false]);

        $section->update(['open_through' => 2027]);
        $this->getJson('/play/status')->assertExactJson(['go' => '/play/2027', 'year' => 2027, 'changed' => false]);
    }

    public function test_a_team_that_has_finished_is_pointed_to_the_replay(): void
    {
        ['seats' => $seats] = $this->makeClass('rapid');
        $this->actingAs($seats['chro']);
        foreach ([2027, 2029, 2031] as $year) {
            $this->post("/play/{$year}/confirm", ReferenceTeams::cards('builder')[$year])->assertRedirect();
        }
        $this->getJson('/play/status')->assertJsonPath('go', '/play/replay')->assertJsonPath('year', null);
    }

    public function test_a_teammates_save_is_flagged_but_a_question_at_the_meeting_is_not(): void
    {
        ['seats' => $seats] = $this->makeClass('rapid');
        $this->actingAs($seats['chro']);
        $page = $this->get('/play/2027?step=3')->assertOk();
        preg_match('/seen=([a-f0-9]{32})/', (string) $page->getContent(), $m);
        $this->assertNotEmpty($m, 'The page carries a stamp of what was saved.');

        $this->getJson("/play/status?year=2027&seen={$m[1]}")->assertJsonPath('changed', false);
        $this->actingAs($seats['talent'])->post('/play/2027/cards', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->actingAs($seats['chro'])->getJson("/play/status?year=2027&seen={$m[1]}")->assertJsonPath('changed', true);
    }

    public function test_the_session_bar_names_the_person_the_class_and_the_team(): void
    {
        ['seats' => $seats] = $this->makeClass('rapid');
        $name = $seats['chro']->name;
        $this->actingAs($seats['chro'])->get('/play/2027')->assertSee($name.' · Test class · Team 1');
    }

    public function test_a_person_outside_a_team_gets_nothing_from_the_status_check(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/play/status')->assertExactJson(['go' => null, 'year' => null, 'changed' => false]);
    }

    public function test_dollar_figures_in_the_words_cannot_break_before_million(): void
    {
        foreach (glob(resource_path('content/ashby/*.json')) ?: [] as $file) {
            $this->assertDoesNotMatchRegularExpression('/\$[0-9][0-9.,]* (million|billion)/', (string) file_get_contents($file), basename($file));
        }
    }
}
