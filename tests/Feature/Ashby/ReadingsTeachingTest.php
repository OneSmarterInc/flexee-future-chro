<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Game\PlayState;
use App\Ashby\Game\Readings;
use App\Ashby\Game\ReferenceTeams;
use App\Models\Enrolment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RW-D56 readings, RW-D57 teaching segments, and walk 11 Dec items 1 and 2.
 */
class ReadingsTeachingTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    private function instructorOf(Section $section): User
    {
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);

        return $instructor;
    }

    public function test_teams_read_the_starter_list_and_the_debrief_list_only_once_the_replay_is_ready(): void
    {
        ['seats' => $seats] = $this->makeClass('rapid');
        $this->actingAs($seats['chro']);
        $this->get('/play/2027')->assertOk()->assertSee('Before you start: 3 short readings')->assertSee('href="/play/readings"', false);
        $this->get('/play/readings')->assertOk()
            ->assertSee('The Reinvention of the CHRO in an AI-Driven Enterprise')
            ->assertDontSee('The bottom rung returns')
            ->assertDontSee('workslop')
            ->assertSee('More readings open here once your replay is ready.');
        foreach ([2027, 2029, 2031] as $year) {
            $this->post("/play/{$year}/confirm", ReferenceTeams::cards('builder')[$year])->assertRedirect();
        }
        $this->get('/play/readings')->assertSee('The bottom rung returns')->assertSee('Readings for the debrief')->assertDontSee('workslop');
        $this->get('/play/replay')->assertOk()->assertSee('Readings for the debrief')->assertSee('https://www.ibm.com/think/news/entry-level-roles-get-reset-ai', false);
    }

    public function test_an_instructor_changes_the_readings_for_one_class_only(): void
    {
        ['section' => $a, 'seats' => $seatsA] = $this->makeClass('rapid');
        ['seats' => $seatsB] = $this->makeClass('rapid');
        $instructor = $this->instructorOf($a);
        $setup = "/faculty/{$a->id}/setup";

        $this->actingAs($instructor)->get($setup)->assertOk()->assertSee('Add a reading')->assertSee('For class discussion');
        $this->from($setup)->post("/faculty/{$a->id}/readings", ['action' => 'hide', 'id' => 'bcg-chro'])->assertSessionHas('notice', 'readings_saved');
        $this->post("/faculty/{$a->id}/readings", ['action' => 'add', 'list' => 'before', 'title' => 'Our own case', 'source' => 'Wright State', 'why' => 'A short case from our school.', 'url' => 'https://example.edu/case'])
            ->assertSessionHasNoErrors();
        $this->post("/faculty/{$a->id}/readings", ['action' => 'add', 'list' => 'before', 'title' => 'Plain link', 'source' => 'X', 'why' => 'Y', 'url' => 'http://example.edu/x'])
            ->assertSessionHasErrors('url');
        $this->post("/faculty/{$a->id}/readings", ['action' => 'up', 'id' => 'tr-judgment'])->assertSessionHasNoErrors();
        $this->post("/faculty/{$a->id}/readings", ['action' => 'hide', 'id' => 'nothing'])->assertSessionHasErrors('board');

        $order = array_column(app(Readings::class)->forClass($a->fresh() ?? $a), 'id');
        $this->assertLessThan(array_search('wef-entry', $order, true), array_search('tr-judgment', $order, true));

        $this->actingAs($seatsA['chro'])->get('/play/readings')->assertDontSee('The Reinvention of the CHRO')->assertSee('Our own case');
        $this->actingAs($seatsB['chro'])->get('/play/readings')->assertSee('The Reinvention of the CHRO')->assertDontSee('Our own case');

        $this->actingAs($instructor)->post("/faculty/{$a->id}/readings", ['action' => 'remove', 'id' => 'own-1'])->assertSessionHasNoErrors();
        $this->post("/faculty/{$a->id}/readings", ['action' => 'remove', 'id' => 'bcg-chro'])->assertSessionHasErrors('board');
        $this->actingAs($seatsA['chro'])->get('/play/readings')->assertDontSee('Our own case');
        $this->post("/faculty/{$a->id}/readings", ['action' => 'show', 'id' => 'bcg-chro'])->assertForbidden();
    }

    public function test_the_teach_panel_shows_the_class_figures_and_never_a_reading_before_its_point(): void
    {
        ['section' => $section, 'team' => $team, 'seats' => $seats] = $this->makeClass('rapid');
        $instructor = $this->instructorOf($section);
        $this->actingAs($instructor)->get("/faculty/{$section->id}/teach")->assertOk()
            ->assertSee('data-test="teach-title">The job you&#039;re stepping into', false)->assertSee('The Reinvention of the CHRO');

        $this->actingAs($seats['chro']);
        foreach ([2027, 2029] as $year) {
            $this->post("/play/{$year}/confirm", ReferenceTeams::cards('builder')[$year])->assertRedirect();
        }
        $section->update(['closed_through' => 2029]);
        $row = app(PlayState::class)->shownRow($team->fresh() ?? $team, 2029);

        $this->actingAs($instructor)->get("/faculty/{$section->id}/teach")->assertOk()
            ->assertSee('data-test="teach-title">Who checks the work?', false)
            ->assertSee('The hidden cost of AI workslop')
            ->assertSee(round(100 * (float) $row['wall_ratio']).'%')
            ->assertSee('Reference teams')
            ->assertDontSee('The bottom rung returns');
        $this->get("/faculty/{$section->id}/teach?teach=start")->assertSee('data-test="teach-title">The job you&#039;re stepping into', false);
        $this->get("/faculty/{$section->id}/teach?teach=debrief")->assertSee('data-test="teach-title">Who checks the work?', false);
        $section->update(['open_through' => 2029]);
        foreach ($seats as $user) {
            Enrolment::query()->create(['section_id' => $section->id, 'user_id' => $user->id, 'status' => 'active']);
        }
        $this->get("/faculty/{$section->id}/2029")->assertSee('data-test="next-step"', false)->assertSee('Your teaching plan is ready: Who checks the work?');
        // Walk 12 Dec: the card points to Teach this now; on that page, and on any year of After the year once it points there, no button.
        $this->get("/faculty/{$section->id}/teach")->assertDontSee('data-test="next-step-go"', false);
        $this->get("/faculty/{$section->id}/teach/2029?figures=1&length=45")->assertOk()->assertSee('Your teams')->assertSee('Team exercise');
        $this->get("/faculty/{$section->id}/teach/2029?length=15")->assertOk()->assertDontSee('Your teams')->assertDontSee('Pair exercise');
        $this->get("/faculty/{$section->id}/teach/debrief")->assertNotFound();
        $this->actingAs($seats['chro'])->get("/faculty/{$section->id}/teach/2029")->assertForbidden();
    }

    public function test_a_drawn_future_stays_hidden_from_faculty_until_one_asks(): void
    {
        $section = Section::query()->create(['name' => 'Drawn', 'timezone' => 'America/New_York']);
        $instructor = $this->instructorOf($section);
        $setup = "/faculty/{$section->id}/setup";
        $this->actingAs($instructor)->from($setup)->post("/faculty/{$section->id}/future", ['future' => 'draw'])->assertSessionHasNoErrors();
        $section->refresh();
        $this->assertTrue($section->future_drawn);

        $this->get($setup)->assertSee("This class runs in a future drawn at random. You'll see which at the replay")
            ->assertSee('Show me the future')->assertDontSee('This class runs in the future where');
        $this->from($setup)->post("/faculty/{$section->id}/future/show")->assertRedirect($setup);
        $this->assertNotNull($section->fresh()?->future_seen_at);
        $this->get($setup)->assertSee('This class runs in the future where')->assertSee('An instructor looked at the drawn future on');
        $this->get($setup)->assertDontSee('This class runs in the future where')->assertSee('An instructor looked at the drawn future on');
    }

    public function test_archived_classes_have_their_own_page_under_classes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Section::query()->create(['name' => 'Running now', 'open_through' => 2027]);
        $old = Section::query()->create(['name' => 'Ran last spring', 'open_through' => 2027]);
        $old->forceFill(['archived_at' => now()->subDays(5)])->save();

        $this->actingAs($admin)->get('/admin')->assertSee('Running now')->assertDontSee('Ran last spring')->assertSee('href="/admin/archived"', false);
        $this->get('/admin/archived')->assertOk()->assertSee('Archived classes')->assertSee('Ran last spring')->assertDontSee('Running now')
            ->assertSee('Delete for good')->assertDontSee('Make the class and open it');
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]))->get('/admin/archived')->assertForbidden();
    }

    public function test_a_year_reading_shows_in_its_brief_and_the_readings_open_with_the_years(): void
    {
        ['seats' => $seats] = $this->makeClass('complement', 2029);
        $this->actingAs($seats['chro'])->get('/play/2027')->assertOk()->assertDontSee('data-test="year-reading"', false);
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->get('/play/2029')->assertOk()->assertSee('data-test="year-reading"', false)->assertSee("This year's reading");
        $this->get('/play/readings')->assertOk()->assertSee('Year by year')
            ->assertSee("Don't Overcomplicate It")->assertSee('Saved copy')->assertSee('https://web.archive.org/web/', false)->assertDontSee('Piecing Together the Talent Puzzle');
    }
}
