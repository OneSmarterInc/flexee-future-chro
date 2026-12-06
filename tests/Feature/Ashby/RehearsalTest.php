<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Game\ReferenceTeams;
use App\Ashby\Game\Seats;
use App\Ashby\Reporting\ReportingViews;
use App\Models\Section;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

/**
 * RW-D26: an instructor's rehearsal team plays like any team and is left out of everything the class is judged on.
 */
class RehearsalTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{section: Section, instructor: User, teams: list<Team>} */
    private function classOfFour(?string $future = 'complement'): array
    {
        $section = Section::query()->create(['name' => 'Workshop', 'timezone' => 'America/New_York', 'future' => $future, 'open_through' => 2026]);
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $teams = [];
        foreach ([1, 2, 3, 4] as $i) {
            $teams[] = Team::query()->create(['section_id' => $section->id, 'name' => "Team {$i}"]);
        }

        return ['section' => $section->fresh() ?? $section, 'instructor' => $instructor, 'teams' => $teams];
    }

    public function test_the_rehearsal_needs_a_future_and_then_opens_the_play_page(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour(null);
        $this->actingAs($instructor)->post("/faculty/{$section->id}/rehearsal")->assertSessionHasErrors('board');
        $this->assertSame(0, Team::query()->where('rehearsal', true)->count());

        $section->update(['future' => 'complement']);
        $this->post("/faculty/{$section->id}/rehearsal")->assertRedirect('/play');
        $team = Team::query()->where('rehearsal', true)->firstOrFail();
        $this->assertSame($section->id, $team->section_id);
        $this->assertSame('chro', $team->members()->where('users.id', $instructor->id)->first()?->pivot?->getAttribute('seat'));
        $this->assertSame(['chro', 'talent', 'learning', 'governance'], Seats::held($team->members()->where('users.id', $instructor->id)->first()?->pivot));

        // Opening it again goes to the same team.
        $this->post("/faculty/{$section->id}/rehearsal")->assertRedirect('/play');
        $this->assertSame(1, Team::query()->where('rehearsal', true)->count());
    }

    public function test_the_instructor_plays_every_year_without_the_class_opening_any(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour();
        $this->actingAs($instructor)->post("/faculty/{$section->id}/rehearsal")->assertRedirect('/play');
        $this->get('/play')->assertRedirect('/play/2027');
        $this->get('/play/2027')->assertOk()->assertSee('Back to your class')->assertSee("Rehearsal: this doesn't count toward results");
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect('/play/2027?step=4');
        $this->get('/play/2029')->assertOk();
        $this->assertSame(2026, $section->fresh()?->open_through, 'The class itself is still closed.');
    }

    public function test_the_rehearsal_is_left_out_of_everything_the_class_is_judged_on(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour();
        $section->update(['open_through' => 2027]);
        $this->actingAs($instructor)->post("/faculty/{$section->id}/rehearsal")->assertRedirect('/play');
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();

        $this->assertSame(4, $section->teams()->count());
        $this->assertSame(1, $section->rehearsalTeams()->count());
        $this->get("/faculty/{$section->id}/2027")->assertPage(fn (AssertableJson $p) => $p->has('teams', 4)->where('panel.confirmed', 0));
        $results = $this->get("/faculty/{$section->id}/export/results.csv")->assertOk()->streamedContent();
        $this->assertStringContainsString('Meeting minutes', $results);
        $this->assertStringNotContainsString('Rehearsal:', $results);
        $grades = $this->get("/faculty/{$section->id}/export/gradebook.csv")->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Rehearsal:', $grades);
        $this->get('/faculty')->assertOk()->assertPage(fn (AssertableJson $p) => $p->where('sections.0.teams', 4));
        $this->assertSame([], app(ReportingViews::class)->closes(), 'Reports never count a rehearsal close.');

        // A confirmed rehearsal year does not fix the future for the class.
        $this->post("/faculty/{$section->id}/future", ['future' => 'rapid'])->assertSessionHasNoErrors();
        $this->assertSame('rapid', $section->fresh()?->future);
    }

    public function test_starting_over_clears_the_rehearsal_and_each_instructor_has_their_own(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour();
        $co = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($co->id, ['role' => 'co']);

        $this->actingAs($instructor)->post("/faculty/{$section->id}/rehearsal");
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $first = Team::query()->where('rehearsal', true)->firstOrFail();
        $this->assertSame(1, $first->years()->whereNotNull('confirmed_at')->count());

        $this->actingAs($co)->post("/faculty/{$section->id}/rehearsal")->assertRedirect('/play');
        $this->assertSame(2, Team::query()->where('rehearsal', true)->count());
        $this->assertSame(0, Team::query()->where('rehearsal', true)->whereKeyNot($first->id)->firstOrFail()->years()->count());

        $this->actingAs($instructor)->post("/faculty/{$section->id}/rehearsal/again")->assertRedirect('/play');
        $this->assertNull(Team::query()->find($first->id));
        $new = Team::query()->where('rehearsal', true)->whereHas('members', fn ($q) => $q->where('users.id', $instructor->id))->firstOrFail();
        $this->assertSame(0, $new->years()->count());
        $this->assertSame(2, Team::query()->where('rehearsal', true)->count());
    }

    public function test_only_the_class_staff_can_open_a_rehearsal(): void
    {
        ['section' => $section] = $this->classOfFour();
        $student = User::factory()->create();
        $this->actingAs($student)->post("/faculty/{$section->id}/rehearsal")->assertForbidden();
        $other = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($other)->post("/faculty/{$section->id}/rehearsal")->assertForbidden();
        $this->post("/faculty/{$section->id}/rehearsal/again")->assertForbidden();
        $this->assertSame(0, Team::query()->where('rehearsal', true)->count());
    }

    public function test_the_start_page_offers_the_rehearsal(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->classOfFour();
        $this->actingAs($instructor)->get("/faculty/{$section->id}")->assertOk()
            ->assertSee('Try it yourself')->assertSee('Open my rehearsal')->assertSee('Start my rehearsal over');
        $section->update(['future' => null]);
        $this->get("/faculty/{$section->id}")->assertOk()->assertSee('Choose the future for the class first')->assertDontSee("/faculty/{$section->id}/rehearsal\"", false);
    }
}
