<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Admin\ResultsExport;
use App\Ashby\Ai\LlmClient;
use App\Ashby\Ai\StubClient;
use App\Ashby\Faculty\StaffBar;
use App\Ashby\Game\ReferenceTeams;
use App\Livewire\Ashby\StaffBar as StaffBarComponent;
use App\Models\Enrolment;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Layer 3: the mark on a paragraph (F10), the bell (F8), the search (F9), the teaching note (F14) and threads for each team (F18).
 */
class InstructorToolsTest extends TestCase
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

    /** @return array{section: Section, team: Team, seats: array<string, User>, instructor: User, row: TeamYear} */
    private function writtenClass(): array
    {
        $made = $this->makeClass();
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $made['section']->staff()->attach($instructor->id, ['role' => 'owner']);
        foreach ($made['seats'] as $user) {
            Enrolment::query()->create(['section_id' => $made['section']->id, 'user_id' => $user->id, 'status' => 'active']);
        }
        $this->actingAs($made['seats']['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2027/paragraph', ['paragraph' => 'We expect AI to move slowly, so we kept graduate hiring up and trained people.'])->assertSessionHasNoErrors();
        $row = TeamYear::query()->where('team_id', $made['team']->id)->where('year', 2027)->firstOrFail();

        return $made + ['instructor' => $instructor, 'row' => $row];
    }

    public function test_the_instructor_marks_a_paragraph_and_the_adjustment_is_added_once(): void
    {
        ['section' => $section, 'team' => $team, 'instructor' => $instructor, 'row' => $row] = $this->writtenClass();
        $url = "/faculty/{$section->id}/teams/{$team->id}/years/2027/mark";
        $this->actingAs($instructor)->post($url, ['score' => 7, 'adjustment' => 2, 'note' => 'Clear, and tied to the record.'])->assertRedirect()->assertSessionHas('notice', 'mark_saved');
        $row->refresh();
        $this->assertSame(7, $row->writing_score);
        $this->assertSame(2, $row->writing_adjustment);
        $this->assertSame(9.0, $row->writingMark(), 'Seven plus two, added once.');
        $this->post($url, ['score' => 9, 'adjustment' => 3]);
        $this->assertSame(10.0, $row->refresh()->writingMark(), 'Kept at ten.');
        $this->post($url, ['score' => 3, 'adjustment' => -5]);
        $this->assertSame(0.0, $row->refresh()->writingMark(), 'Kept at zero.');
        $this->post($url, ['score' => 6]);
        $this->assertSame(0, $row->refresh()->writing_adjustment, 'The adjustment starts at zero.');
        $this->assertSame(6.0, $row->writingMark());
    }

    public function test_a_mark_outside_the_range_or_from_the_wrong_person_is_refused(): void
    {
        ['section' => $section, 'team' => $team, 'instructor' => $instructor, 'seats' => $seats, 'row' => $row] = $this->writtenClass();
        $url = "/faculty/{$section->id}/teams/{$team->id}/years/2027/mark";
        $this->actingAs($instructor)->post($url, ['score' => 11])->assertSessionHasErrors('score');
        $this->post($url, ['score' => 5, 'adjustment' => 11])->assertSessionHasErrors('adjustment');
        $this->assertNull($row->refresh()->writing_score);
        $this->actingAs($seats['chro'])->post($url, ['score' => 10])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]))->post($url, ['score' => 10])->assertForbidden();
        $this->actingAs($instructor)->post("/faculty/{$section->id}/teams/{$team->id}/years/2031/mark", ['score' => 4])->assertNotFound();
    }

    public function test_the_grades_tab_shows_the_paragraph_and_the_gradebook_has_a_writing_column(): void
    {
        ['section' => $section, 'team' => $team, 'instructor' => $instructor] = $this->writtenClass();
        $this->actingAs($instructor)->post("/faculty/{$section->id}/teams/{$team->id}/years/2027/mark", ['score' => 8, 'adjustment' => -1, 'note' => 'Good.']);
        $html = (string) $this->get("/faculty/{$section->id}/after/2027")->assertOk()->assertSee('Grades for 2027')->assertSee('Graded · 1')->getContent();
        $this->assertStringContainsString('7 of 10', $html);
        $this->get("/faculty/{$section->id}/grade/{$team->id}/2027")->assertOk()->assertSee('We expect AI to move slowly')->assertSee('Uses the evidence');
        $rows = app(ResultsExport::class)->gradebook($section);
        $this->assertContains('Writing grade (0 to 10)', $rows[0]);
        $column = array_search('Writing grade (0 to 10)', $rows[0], true);
        $this->assertSame(7.0, (float) $rows[1][$column]);
        $this->assertSame(1, $rows[1][array_search('Paragraphs graded', $rows[0], true)]);
        $this->assertSame(7.0, (float) $rows[1][array_search('2027 grade (0 to 10)', $rows[0], true)]);
    }

    public function test_the_ai_drafts_four_parts_and_feedback_but_only_the_instructor_decides_the_grade(): void
    {
        ['section' => $section, 'team' => $team, 'instructor' => $instructor, 'seats' => $seats, 'row' => $row] = $this->writtenClass();
        $this->stub->queue("Evidence: 2 | It cites graduate hiring and training from the firm's figures.\nTrade-off: 1.5 | It names training but not what it cost.\nBelief: 2 | It says AI will move slowly and why.\nChange of mind: 0.5 | It doesn't say what would change its view.\nFeedback: You tied your plan to what you saw, and you were clear about hiring. Say next time what would make you change direction, and what you would do then.");
        $this->actingAs($instructor)->postJson("/faculty/{$section->id}/teams/{$team->id}/years/2027/mark/draft")->assertOk()->assertJson(['drafted' => true]);
        $row->refresh();
        $this->assertSame(6.0, (float) ($row->writing_draft['total'] ?? 0));
        $this->assertSame(1.5, (float) ($row->writing_draft['parts'][1]['score'] ?? 0));
        $this->assertNull($row->writing_score, 'A draft is never the grade.');
        $this->get("/faculty/{$section->id}/grade/{$team->id}/2027")->assertOk()->assertSee('AI 1.5')->assertSee('It names training but not what it cost.')
            ->assertSee('You tied your plan to what you saw');
        // Evidence +1 is kept at 2.5, Change of mind +1 makes 1.5: 2.5 + 1.5 + 2 + 1.5 = 7.5.
        $this->post("/faculty/{$section->id}/grade/{$team->id}/2027", ['adjust' => [1, 0, 0, 1], 'note' => 'Fair.', 'feedback' => 'You used what you saw well.'])
            ->assertRedirect()->assertSessionHas('notice', 'grade_saved');
        $row->refresh();
        $this->assertSame(7.5, $row->writingMark());
        $this->assertSame(2.5, (float) $row->grade_parts[0]['final'], 'Each part stays at 2.5 or under.');
        $this->assertSame('You used what you saw well.', $row->grade_feedback);
        // G2: the team reads the feedback, never the number.
        $this->actingAs($seats['chro'])->get('/play/2027?step=4')->assertSee('A note from your instructor')->assertSee('You used what you saw well.')->assertDontSee('7.5 of 10');
        $this->post("/faculty/{$section->id}/grade/{$team->id}/2027", ['adjust' => [0, 0, 0, 0]])->assertForbidden();
    }

    public function test_a_draft_that_fails_is_dropped_with_its_reason_and_the_switch_turns_it_off(): void
    {
        ['section' => $section, 'team' => $team, 'instructor' => $instructor, 'row' => $row] = $this->writtenClass();
        $this->stub->queue('A fine note, in my view, and worth a good mark overall because it reads well and shows that the team thought about the firm.');
        $this->actingAs($instructor)->post("/faculty/{$section->id}/teams/{$team->id}/years/2027/mark/draft");
        $row->refresh();
        $this->assertNull($row->writing_draft);
        $this->assertNotNull($row->writing_draft_note);
        $this->post("/faculty/{$section->id}/ai", ['feature' => 'marking', 'on' => false])->assertSessionHasNoErrors();
        $calls = count($this->stub->calls);
        $this->post("/faculty/{$section->id}/teams/{$team->id}/years/2027/mark/draft")->assertSessionHasErrors('board');
        $this->assertCount($calls, $this->stub->calls, 'With the switch off nothing is asked.');
    }

    public function test_the_bell_says_what_needs_the_instructor_and_stays_quiet_for_everyone_else(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'seats' => $seats] = $this->writtenClass();
        $bar = app(StaffBar::class);
        $texts = array_column($bar->bell($instructor), 'text');
        $this->assertContains('Test class: every team has confirmed 2027. You can close it.', $texts);
        $this->assertContains('Test class: 1 paragraph waits for a grade.', $texts);
        $section->update(['open_through' => 2027]);
        Team::query()->create(['section_id' => $section->id, 'name' => 'Team 2']);
        $texts = array_column($bar->bell($instructor), 'text');
        $this->assertContains("Test class: 1 of 2 teams haven't confirmed 2027.", $texts);
        $section->calendar()->create(['year' => 2027, 'opens_at' => CarbonImmutable::now()->subDay(), 'closes_at' => CarbonImmutable::now()->addHours(3)]);
        $this->assertNotEmpty(array_filter(array_column($bar->bell($instructor), 'text'), fn (string $t): bool => str_contains($t, '2027 closes')));
        $this->assertSame([], $bar->bell($seats['chro']), 'A participant has no bell.');
    }

    public function test_the_bell_looks_at_a_limited_number_of_classes(): void
    {
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        for ($i = 0; $i < StaffBar::BELL_CLASSES + 2; $i++) {
            $section = Section::query()->create(['name' => 'Class '.$i, 'timezone' => 'America/New_York', 'future' => 'complement', 'open_through' => 2027]);
            $section->staff()->attach($instructor->id, ['role' => 'owner']);
            Team::query()->create(['section_id' => $section->id, 'name' => 'T']);
        }
        $this->assertCount(StaffBar::BELL_CLASSES, app(StaffBar::class)->bell($instructor));
    }

    public function test_search_finds_pages_classes_people_and_the_manual_for_staff_only(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'seats' => $seats] = $this->writtenClass();
        $other = Section::query()->create(['name' => 'Someone else', 'timezone' => 'America/New_York']);
        $stranger = User::factory()->create(['role' => User::ROLE_STUDENT, 'name' => 'Zed Stranger', 'email' => 'zed@example.edu']);
        Enrolment::query()->create(['section_id' => $other->id, 'user_id' => $stranger->id, 'status' => 'active']);
        $bar = app(StaffBar::class);
        $labels = fn (string $q) => array_column($bar->search($instructor, $q, $section->id), 'label');
        $this->assertContains('After the year · Test class', $labels('after'));
        $this->assertContains('Test class', $labels('test cl'));
        $person = $seats['chro']->name;
        $this->assertContains($person.' · Test class', $labels($person));
        $this->assertSame([], $labels('Zed Stranger'), "Another class's people are not found.");
        $this->assertSame([], $labels('a'), 'One letter is too little.');
        $this->assertNotEmpty(array_filter($bar->search($instructor, 'paragraph', $section->id), fn (array $h): bool => $h['group'] === 'Manual'));
        $this->assertSame([], $bar->search($seats['chro'], $person, $section->id), 'A participant finds nothing, not even themselves.');
        $this->assertLessThanOrEqual(StaffBar::MAX_HITS, count($bar->search($instructor, 'the', $section->id)));
    }

    public function test_the_header_has_the_bell_and_search_for_staff_and_never_for_participants(): void
    {
        ['section' => $section, 'instructor' => $instructor, 'seats' => $seats] = $this->writtenClass();
        $this->actingAs($instructor)->get("/faculty/{$section->id}")->assertSee('data-test="bell"', false)->assertSee('data-test="search-open"', false);
        $this->actingAs($seats['chro'])->get('/play/2027')->assertDontSee('data-test="bell"', false)->assertDontSee('data-test="search-open"', false);
        Livewire::actingAs($instructor)->test(StaffBarComponent::class, ['sectionId' => $section->id])->set('query', 'after')->assertSee('After the year · Test class');
    }

    public function test_the_teaching_note_sits_beside_a_team_s_page_for_staff_and_not_for_the_team(): void
    {
        ['section' => $section, 'team' => $team, 'instructor' => $instructor, 'seats' => $seats] = $this->writtenClass();
        $this->actingAs($instructor)->get("/faculty/{$section->id}/teams/{$team->id}/years/2027")->assertOk()
            ->assertSee('data-test="teaching-note"', false)->assertSee('Our expectation, not yet measured.')->assertSee('Ask:');
        $this->actingAs($seats['chro'])->get('/play/2027')->assertDontSee('data-test="teaching-note"', false)->assertDontSee('Our expectation');
    }

    public function test_threads_are_shown_for_each_team(): void
    {
        ['section' => $section, 'instructor' => $instructor] = $this->writtenClass();
        Team::query()->create(['section_id' => $section->id, 'name' => 'The other team']);
        $html = (string) $this->actingAs($instructor)->get("/faculty/{$section->id}/after/2027")->assertOk()->assertSee('Threads for each team')->getContent();
        $this->assertStringContainsString('data-test="threads-', $html);
        $this->assertStringContainsString('The other team', $html);
        $this->assertStringContainsString('Nothing has started for this team yet.', $html);
    }
}
