<?php

namespace Tests\Feature\Ashby\Portal;

use App\Ashby\Content\ContentPack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Ashby\MakesAClass;
use Tests\TestCase;

/**
 * The participant's pages in the Marketing Strategy portal's frame: Home, Your results, About and All pages, and the
 * year's five steps in the left menu.
 */
class ParticipantPortalTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    public function test_a_participant_lands_on_home_with_the_next_step_and_the_years(): void
    {
        ['seats' => $seats] = $this->makeClass(openThrough: 2027);
        $this->actingAs($seats['talent'])->get('/dashboard')->assertRedirect('/home');
        $html = (string) $this->get('/home')->assertOk()
            ->assertSee('data-test="home-next"', false)
            ->assertSee('href="/play/2027"', false)
            ->assertSee('Go to 2027')
            ->assertSee('Head of Talent')
            ->assertSee('data-test="participant-menu"', false)
            ->assertSee('data-test="home-tiles"', false)
            ->assertSee('data-test="home-class"', false)
            ->assertSee('0 of 3 years confirmed')
            ->assertSee('Upcoming decisions')
            ->getContent();
        $this->assertSame(3, substr_count($html, 'data-test="year-tile"'));
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_results_show_each_confirmed_year_and_home_shows_the_latest(): void
    {
        ['seats' => $seats] = $this->makeClass(openThrough: 2029);
        $this->actingAs($seats['chro'])->get('/results')->assertOk()->assertSee('data-test="results-none"', false);
        $this->post('/play/2027/confirm', $this->cards())->assertRedirect();
        $this->get('/results')->assertOk()->assertSee('data-test="results-year"', false)->assertSee('How the firm is doing, end of 2028');
        $this->get('/home')->assertSee('data-test="dials"', false)->assertSee('Go to 2029');
    }

    public function test_the_replay_shows_on_home_once_every_year_is_confirmed(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro']);
        foreach ([2027, 2029, 2031] as $year) {
            $this->post("/play/{$year}/confirm", $this->cards())->assertRedirect();
        }
        $this->get('/home')->assertSee('href="/play/replay"', false)->assertSee('See the replay');
    }

    public function test_the_steps_sit_in_the_menu_and_the_help_pages_open(): void
    {
        ['seats' => $seats] = $this->makeClass(openThrough: 2027);
        $common = app(ContentPack::class)->file('common');
        $html = (string) $this->actingAs($seats['chro'])->get('/play/2027')->assertOk()->getContent();
        $this->assertStringContainsString('data-test="menu-team"', $html);
        $this->assertSame(2, substr_count($html, 'class="play-steps'));
        $this->get('/help/about')->assertOk()->assertSee($common['opening']['job'])->assertSee('Over three years');
        $this->get('/help/pages')->assertOk()->assertSee('href="/results"', false)->assertSee('href="/help/about"', false);
    }

    public function test_someone_with_no_team_goes_on_to_the_message(): void
    {
        $this->actingAs(User::factory()->create())->get('/home')->assertRedirect('/play');
        $this->get('/help/about')->assertOk();
    }
}
