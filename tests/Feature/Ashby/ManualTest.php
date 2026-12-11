<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Help\Manual;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

/**
 * The manuals that can't fall behind (H2). The first group is the check itself; the second watches it fail,
 * because a check never seen failing proves nothing; the third is who may read what.
 */
class ManualTest extends TestCase
{
    use MakesAClass;
    use RefreshDatabase;

    private string $copy = '';

    protected function tearDown(): void
    {
        if ($this->copy !== '' && is_dir($this->copy)) {
            array_map('unlink', glob($this->copy.'/*') ?: []);
            rmdir($this->copy);
        }
        parent::tearDown();
    }

    public function test_the_manuals_agree_with_the_product(): void
    {
        $this->assertSame([], app(Manual::class)->problems());
    }

    public function test_the_instructor_manual_opens_with_how_the_simulation_teaches(): void
    {
        // RW-D38 part 3: the first instructor section says what the simulation is built to teach.
        $sections = array_values(array_filter((array) app(ContentPack::class)->file('manual')['sections'], fn (array $s): bool => $s['for'] === 'instructor'));
        $this->assertSame('teaches', $sections[0]['id']);
        $this->assertSame('How this simulation teaches', $sections[0]['title']);
    }

    public function test_the_what_changed_log_is_current(): void
    {
        $this->assertTrue(app(Manual::class)->logIsCurrent(), 'Run: php artisan ashby:manual-log');
        $this->artisan('ashby:manual-log', ['--check' => true])->assertSuccessful();
    }

    public function test_a_year_nothing_explains_is_found(): void
    {
        $problems = $this->broken(fn (array $m): array => $this->editSection($m, 'years', fn (array $s): array => [...$s, 'covers' => array_values(array_diff($s['covers'], ['year:2033']))]))->problems();
        $this->assertContains('No section in the participant manual covers [year:2033].', $problems);
        $this->assertContains('No section in the instructor manual covers [year:2033].', $problems);
    }

    public function test_a_board_button_nothing_explains_is_found(): void
    {
        $problems = $this->broken(fn (array $m): array => $this->editSection($m, 'board', fn (array $s): array => [...$s, 'covers' => array_values(array_diff($s['covers'], ['button:reopen']))]))->problems();
        $this->assertContains('No section in the instructor manual covers [button:reopen].', $problems);
    }

    public function test_a_note_about_something_that_is_gone_is_found(): void
    {
        $problems = $this->broken(fn (array $m): array => $this->editSection($m, 'table', fn (array $s): array => [...$s, 'covers' => [...$s['covers'], 'step:vanished']]))->problems();
        $this->assertContains('Section [table] covers [step:vanished], which no longer exists.', $problems);
    }

    public function test_a_number_typed_into_a_note_is_found(): void
    {
        $problems = $this->broken(fn (array $m): array => $this->editSection($m, 'table', fn (array $s): array => [...$s, 'body' => ['You have 15 minutes in the meeting.']]))->problems();
        $this->assertNotEmpty(array_filter($problems, fn (string $p): bool => str_contains($p, 'has a number that is not a token')));
    }

    public function test_a_banned_word_in_the_participant_manual_is_found(): void
    {
        $problems = $this->broken(fn (array $m): array => $this->editSection($m, 'moment', fn (array $s): array => [...$s, 'body' => ['Each round has one moment.']]))->problems();
        $this->assertContains('The participant manual uses the banned word [round]: Each round has one moment.', $problems);
    }

    public function test_a_token_the_product_does_not_have_is_found(): void
    {
        $problems = $this->broken(fn (array $m): array => $this->editSection($m, 'table', fn (array $s): array => [...$s, 'body' => ['You have {made_up} minutes.']]))->problems();
        $this->assertContains("The manual uses a token the product doesn't have: {made_up}.", $problems);
    }

    public function test_a_teaching_note_without_its_time_or_the_label_is_found(): void
    {
        $noTime = $this->broken(fn (array $m): array => $this->editSection($m, 'teach-2028', fn (array $s): array => ['body' => array_values(array_filter($s['body'], fn ($l): bool => ! str_starts_with((string) $l, 'Time:')))] + $s));
        $this->assertContains('Teaching note [teach-2028] has no line giving its time.', $noTime->problems());
        $noLabel = $this->broken(fn (array $m): array => $this->editSection($m, 'teach-2029', fn (array $s): array => ['body' => array_map(fn ($l) => is_string($l) ? str_replace(' '.Manual::NOT_MEASURED, '', $l) : $l, $s['body'])] + $s));
        $this->assertNotEmpty(array_filter($noLabel->problems(), fn (string $p): bool => str_contains($p, '[teach-2029] gives a time without the label')));
    }

    public function test_a_tour_step_that_points_at_nothing_is_found(): void
    {
        $manual = $this->broken(function (array $m): array {
            $m['tours']['instructor'][0]['anchor'] = 'nowhere';

            return $m;
        });
        $this->assertContains('Step 1 of the instructor tour points at [nowhere], which is not a part of a page.', $manual->problems());
    }

    public function test_every_tour_anchor_is_on_the_page_the_tour_plays_on(): void
    {
        $manual = app(Manual::class);
        $anchors = [];
        foreach (['participant', 'instructor'] as $tour) {
            foreach ($manual->tour($tour) as $step) {
                if (isset($step['anchor'])) {
                    $anchors[$tour][] = $step['anchor'];
                }
            }
        }
        $this->assertNotEmpty($anchors['participant'] ?? []);
        $this->assertNotEmpty($anchors['instructor'] ?? []);
        ['section' => $section, 'seats' => $seats] = $this->makeClass();
        $page = (string) $this->actingAs($seats['talent'])->get('/play/2027')->assertOk()->getContent();
        foreach ($anchors['participant'] as $anchor) {
            $this->assertStringContainsString('data-tour="'.$anchor.'"', $page, "Participant tour points at [{$anchor}].");
        }
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $page = (string) $this->actingAs($instructor)->get("/faculty/{$section->id}")->assertOk()->getContent();
        foreach ($anchors['instructor'] as $anchor) {
            $this->assertStringContainsString('data-tour="'.$anchor.'"', $page, "Instructor tour points at [{$anchor}].");
        }
        $this->assertSame([], array_diff(array_merge(...array_values($anchors)), Manual::ANCHORS));
    }

    public function test_help_replays_a_tour_for_the_people_who_can_have_it(): void
    {
        ['section' => $section, 'seats' => $seats] = $this->makeClass();
        $mine = (string) $this->actingAs($seats['talent'])->get('/help')->assertOk()->getContent();
        $this->assertStringContainsString('data-test="replay-participant"', $mine);
        $this->assertStringNotContainsString('data-test="replay-instructor"', $mine);
        $this->assertStringNotContainsString('data-test="replay-admin"', $mine);
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $theirs = (string) $this->actingAs($instructor)->get('/faculty/help')->assertOk()->getContent();
        $this->assertStringContainsString('Your classes', $theirs);
        $this->assertStringContainsString('data-test="manual-contents"', $theirs);
        $this->assertStringContainsString('data-test="replay-instructor"', $theirs);
        $this->assertStringContainsString('data-test="replay-participant"', $theirs);
        $this->assertStringNotContainsString('data-test="replay-admin"', $theirs);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/faculty/help')->assertSee('data-test="replay-admin"', false);
        $this->post('/help/tours/participant/done')->assertRedirect();
        $this->get('/faculty/help')->assertSee('data-test="replay-participant"', false);
    }

    public function test_participants_read_their_manual_and_staff_read_both(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent'])->get('/help')->assertOk()
            ->assertViewIs('ashby.help')
            ->assertViewHas('audience', 'participant')
            ->assertViewHas('sections', fn ($s) => collect($s)->every(fn ($x) => $x['for'] === 'participant'))
            ->assertViewHas('sections', fn ($s) => str_contains((string) $s[1]['body'][1]['list'][0], 'You have 15 minutes in the meeting'))
            ->assertViewHas('changes')
            ->assertSee('You have 15 minutes in the meeting');
        $this->get('/faculty/help')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_FACULTY]))->get('/faculty/help')->assertOk()
            ->assertViewHas('audience', 'instructor')
            ->assertViewHas('sections', fn ($s) => collect($s)->contains(fn ($x) => $x['id'] === 'teach-2032'));
    }

    public function test_the_welcome_tour_shows_once(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent'])->get('/play/2027')->assertPage(fn (AssertableJson $p) => $p->has('tour', 5)->where('yearMinutes', 45));
        $this->post('/help/tours/participant/done')->assertRedirect();
        $this->get('/play/2027')->assertPage(fn (AssertableJson $p) => $p->where('tour', null));
        $this->post('/help/tours/nonsense/done')->assertNotFound();
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $this->actingAs($instructor)->post('/help/tours/instructor/done');
        $this->assertSame(['instructor'], $instructor->fresh()?->tours_done);
    }

    /**
     * A copy of the content pack with manual.json changed, read by a fresh Manual.
     *
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    private function broken(callable $change): Manual
    {
        $this->copy = sys_get_temp_dir().'/ashby-manual-'.bin2hex(random_bytes(4));
        mkdir($this->copy);
        foreach (glob(resource_path('content/ashby').'/*.json') ?: [] as $file) {
            copy($file, $this->copy.'/'.basename($file));
        }
        /** @var array<string, mixed> $manual */
        $manual = json_decode((string) file_get_contents($this->copy.'/manual.json'), true);
        file_put_contents($this->copy.'/manual.json', json_encode($change($manual)));

        return new Manual(new ContentPack($this->copy), app(AshbyEngine::class));
    }

    /**
     * @param  array<string, mixed>  $manual
     * @param  callable(array<string, mixed>): array<string, mixed>  $edit
     * @return array<string, mixed>
     */
    private function editSection(array $manual, string $id, callable $edit): array
    {
        $manual['sections'] = array_map(fn (array $s): array => $s['id'] === $id ? $edit($s) : $s, (array) $manual['sections']);

        return $manual;
    }
}
