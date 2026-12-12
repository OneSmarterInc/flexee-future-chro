<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Ai\LlmClient;
use App\Ashby\Ai\Replies;
use App\Ashby\Ai\ReplyCheck;
use App\Ashby\Ai\StubClient;
use App\Ashby\Ai\Writer;
use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\BoardView;
use App\Ashby\Game\Decisions;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\ReferenceTeams;
use App\Livewire\Ashby\BoardTeams;
use App\Models\SectionYear;
use App\Models\TableMessage;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PR 6's "done" test: every AI text passes its guardrails with the stand-in, and one that fails never reaches a team.
 */
class AiVoicesTest extends TestCase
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

    private function ask(string $person, string $question): TableMessage
    {
        $this->post('/play/2027/ask', ['person' => $person, 'question' => $question])->assertSessionHasNoErrors();

        return TableMessage::query()->orderByDesc('id')->firstOrFail();
    }

    public function test_with_ai_off_on_the_server_people_give_their_fixed_replies(): void
    {
        config(['ashby.ai.enabled' => false]);
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $m = $this->ask('claire', 'Hello?');
        $this->assertSame('fixed', $m->source);
        $this->assertSame('The plan came from our AI planning tool. I haven\'t checked it line by line.', $m->answer);
        $this->assertSame([], $this->stub->calls);
    }

    public function test_a_voice_answers_in_its_own_words_and_the_screen_says_where_it_came_from(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $this->stub->queue('I brought the plan because the savings look real on paper. I would like your view before I take it any further with the partners.');
        $m = $this->ask('claire', 'Why did you bring this plan?');
        $this->assertSame('ai', $m->source);
        $this->assertNull($m->dropped_reason);
        $this->assertStringStartsWith('I brought the plan', $m->answer);
        $this->get('/play/2027')->assertPage(fn (AssertableJson $p) => $p->where('people.1.messages.0.ai', true));
        $this->assertStringContainsString('Claire Whitman, CFO of Ashby Calder', $this->stub->calls[0]['system']);
    }

    public function test_a_suggested_question_with_an_approved_answer_keeps_its_point(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro']);
        $this->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->stub->queue('The pay figures in it are right. I would look at which years it learned from before I trusted it.');
        $this->post('/play/2029/ask', ['person' => 'claire', 'question' => 'Can we trust the new forecast?'])->assertSessionHasNoErrors();
        $system = $this->stub->calls[0]['system'];
        $this->assertStringContainsString('This question has a known answer', $system);
        $this->assertStringContainsString('which years it learned from, because our work has changed since', $system);
        $this->assertStringContainsString('in one to three plain sentences', $system);
        $this->assertStringContainsString('Never write "the AI"', $system);
        $this->assertSame('ai', TableMessage::query()->orderByDesc('id')->firstOrFail()->source);
    }

    public function test_a_held_back_fact_is_never_given_to_the_writer_until_its_trigger_is_met(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $this->stub->queue('The plan is the tool\'s work and I have not been through it line by line yet. Ask me what you need and I will tell you what I can.');
        $this->ask('claire', 'Is the plan any good?');
        $first = $this->stub->calls[0]['system'];
        $this->assertStringNotContainsString("8.4\u{00A0}million", $first);
        $this->assertStringNotContainsString('eight analyst-hours', $first);

        $this->stub->queue('It counts salaries only. The tools themselves cost about $8.4 million a year, so before any checking we are nearer $10 million in savings.');
        $m = $this->ask('claire', 'What does the plan leave out?');
        $this->assertSame('aicost', $m->revealed);
        $this->assertSame('ai', $m->source);
        $second = $this->stub->calls[1]['system'];
        $this->assertStringContainsString('you must tell them this', $second);
        $this->assertStringContainsString("\$8.4\u{00A0}million", $second);
        $this->assertStringNotContainsString('eight analyst-hours', $second, 'Only the fact whose trigger was met.');
        $this->assertSame([['role' => 'user', 'content' => 'Is the plan any good?'], ['role' => 'assistant', 'content' => TableMessage::query()->orderBy('id')->firstOrFail()->answer], ['role' => 'user', 'content' => 'What does the plan leave out?']], $this->stub->calls[1]['messages']);
    }

    public function test_an_answer_that_leaves_out_the_fact_falls_back_to_the_fixed_reply(): void
    {
        ['section' => $section, 'seats' => $seats] = $this->makeClass();
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $this->actingAs($seats['talent']);
        $this->stub->queue('It counts salaries only, and the tools cost money on top of that, which the plan does not show anywhere at all.');
        $m = $this->ask('claire', 'What does the plan leave out?');
        $this->assertSame('fixed', $m->source);
        $this->assertStringContainsString("\$8.4\u{00A0}million", $m->answer);
        $this->assertSame('It left out the figure it had to give ($8.4 million).', $m->dropped_reason);
        $this->actingAs($instructor)->get("/faculty/{$section->id}/2027")->assertPage(fn (AssertableJson $p) => $p->where('teams.0.ai_notes.0.note', $m->dropped_reason));
        $this->actingAs($seats['talent'])->get('/play/2027')->assertPage(fn (AssertableJson $p) => $p->missing('people.1.messages.0.dropped_reason'));
        // Item 71: the team's line on Run the year says a reply fell back.
        $this->actingAs($instructor);
        Livewire::test(BoardTeams::class, ['sectionId' => $section->id, 'year' => 2027])->assertSee('1 AI reply fell back; open the row for why');
    }

    public function test_a_voice_that_invents_a_fact_is_dropped(): void
    {
        // Items 44 and 101: a planted invention (a counting word and a name its notes don't hold) is dropped.
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $this->stub->queue('I brought the plan because I sit on a dozen client boards that use these tools, and I would like your view before I take it further.');
        $m = $this->ask('claire', 'Why did you bring this plan?');
        $this->assertSame('fixed', $m->source);
        $this->assertSame("Added something its notes don't hold: dozen.", $m->dropped_reason);
        $this->stub->queue('I brought the plan because Marcus at the bank said the savings look real, and I would like your view before I take it any further.');
        $m = $this->ask('claire', 'Why did you bring this plan?');
        $this->assertSame("Added something its notes don't hold: Marcus.", $m->dropped_reason);
    }

    public function test_each_guardrail_drops_a_bad_answer_and_the_team_gets_the_fixed_reply(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $bad = [
            'A banned word' => ['Your score on this is fine and I would take the savings now before the partners change their minds about it.', 'It used a word teams may not see ("score").'],
            'A made-up figure' => ['The savings are really about $50 million once you count everything properly, and that is what I will tell the partners.', 'It quoted a dollar figure that is not in the record ($50 million).'],
            'A made-up percentage' => ['About 40% of the analysts could go this year and nobody outside the firm would notice the difference at all.', 'It quoted a percentage that is not in the record (40%).'],
            'Advice' => ['You should take the plan as written and cut the graduate intake this year, because the numbers are clear enough.', 'It told the team what to choose ("you should").'],
            'A list' => ["Three things:\n- the savings\n- the timing\n- the partners, who will want to see this before anything moves forward", 'It used a list or heading.'],
            'Too short' => ['No.', 'It was the wrong length (1 words (allowed 12 to 75)).'],
            'The writer itself' => ['As an AI I cannot say, but the language model behind this suggests the plan is broadly right in what it claims.', 'It used a word teams may not see ("language model").'],
        ];
        foreach ($bad as $what => [$text, $note]) {
            $this->stub->queue($text);
            $m = $this->ask('daniel', 'How do the partners see this?');
            $this->assertSame('fixed', $m->source, $what);
            $this->assertSame($note, $m->dropped_reason, $what);
            $this->assertStringNotContainsString($text, (string) $m->answer, $what);
        }
    }

    public function test_the_team_s_own_words_may_come_back_to_it(): void
    {
        ['seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['talent']);
        $this->stub->queue('If by score you mean how the partners keep count, they look at fees and at who runs the work. That is what I hear from them.');
        $m = $this->ask('daniel', 'What score do the partners keep?');
        $this->assertSame('ai', $m->source);
    }

    public function test_the_instructor_switches_a_feature_off_for_the_class_and_no_one_else_can(): void
    {
        ['section' => $section, 'seats' => $seats] = $this->makeClass();
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $this->actingAs($seats['chro'])->post("/faculty/{$section->id}/ai", ['feature' => 'table', 'on' => false])->assertForbidden();
        $this->actingAs($instructor)->post("/faculty/{$section->id}/ai", ['feature' => 'table', 'on' => false])->assertSessionHasNoErrors();
        $this->get("/faculty/{$section->id}")->assertPage(fn (AssertableJson $p) => $p->where('ai.available', true)->where('ai.features.0.id', 'table')->where('ai.features.0.on', false)->where('ai.features.1.on', true));
        $this->actingAs($seats['talent']);
        $m = $this->ask('claire', 'Why this plan?');
        $this->assertSame('fixed', $m->source);
        $this->assertSame([], $this->stub->calls);
        $this->actingAs($instructor)->post("/faculty/{$section->id}/ai", ['feature' => 'table', 'on' => true]);
        $this->assertSame([], $section->fresh()?->ai_off);
    }

    public function test_daniel_replies_once_to_the_paragraph_using_only_the_record(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2027/feedback')->assertSessionHasErrors('feedback');
        $this->post('/play/2027/paragraph', ['paragraph' => 'We expect AI to move slowly, so we kept graduate hiring at 70% and trained people.'])->assertSessionHasNoErrors();
        $this->stub->queue('Your note says you kept graduate hiring at 70%, and the record agrees: you made 161 offers. You expect AI to move slowly; what the record shows so far is a firm that still has its analysts in place.');
        $this->post('/play/2027/feedback')->assertSessionHasNoErrors();
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', 2027)->firstOrFail();
        $this->assertStringStartsWith('Your note says', (string) $row->feedback);
        $this->assertStringContainsString('Graduate offers in client work: 161', $this->stub->calls[0]['system']);
        $this->assertStringContainsString('In 2028: profit $', $this->stub->calls[0]['system']);
        $this->post('/play/2027/feedback')->assertSessionHasErrors('feedback');
        $this->assertCount(1, $this->stub->calls, 'Once per year.');
        $this->get('/play/2027')->assertPage(fn (AssertableJson $p) => $p->where('feedback.text', $row->feedback)->where('feedback.tried', true));
    }

    public function test_daniel_is_given_every_card_and_the_figures_as_the_screens_show_them(): void
    {
        // Walk of 10 Dec, items 61, 75, 91, 92, 98, 114: Daniel told correct teams they were wrong because his input
        // left out their cards, rounded nothing, named the level differently and dropped last year's figures.
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2029/confirm', ReferenceTeams::cards('builder')[2029])->assertRedirect();
        $this->post('/play/2029/paragraph', ['paragraph' => 'We checked every piece of client work and kept our graduates.'])->assertSessionHasNoErrors();
        $this->stub->queue('Your note matches the record: you check every piece of client work, and your graduate intake holds in client work this year.');
        $this->post('/play/2029/feedback')->assertSessionHasNoErrors();
        $system = $this->stub->calls[0]['system'];
        foreach (['Audit testing (Client work):', 'Billing (Operations):', "Checking AI's work:", 'Teaching time from managers and partners:', 'Graduate intake in client work:', 'New associates in operations:', 'Firm knowledge kept:', 'AI work planned by', 'Their odds on the three futures:', 'In 2028: profit $', 'in operations', 'at the start of 2027', 'future managers coming up'] as $needle) {
            $this->assertStringContainsString($needle, $system);
        }
        $this->assertStringContainsString('senior associates', $system, 'W1: the screens use each family\'s own titles.');
        $this->assertStringNotContainsString(' experienced,', $system);
        $this->assertStringNotContainsString('units of work', $system);
        $this->assertDoesNotMatchRegularExpression('/reached a client: \d+\.\d/', $system, 'Errors are rounded as the screens show them.');
        $this->assertDoesNotMatchRegularExpression('/\b[a-z]+_[a-z]+\b/', $system, 'No code word reaches the writer.');
        $this->assertStringContainsString('(changed this year)', $system);
        // Walk 11 Dec item 26: Daniel sees what the team saw, and replies in his own voice.
        $this->assertStringContainsString('What else they saw on their results', $system);
        $this->assertStringContainsString('% of entry-level work', $system);
        $this->assertStringContainsString('checking load', $system);
        $this->assertStringContainsString('Signal this year:', $system);
        $this->assertStringContainsString('Where the money moved against the year before', $system);
        $this->assertStringContainsString('End with one question', $system);
        $this->assertStringContainsString('Graduate offers in client work:', implode(' ', Decisions::lines(ReferenceTeams::cards('builder')[2027], app(ContentPack::class)->file('cards'), (array) app(ContentPack::class)->file('replay')['decisions'], 2027)));
    }

    public function test_a_dropped_reply_from_daniel_can_be_asked_again(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2027/paragraph', ['paragraph' => 'We expect AI to move slowly, so we kept graduate hiring at 70% and trained people.'])->assertSessionHasNoErrors();
        $this->stub->queue(trim(str_repeat('Your note matches the record on graduate hiring and on teaching. ', 14)));
        $this->post('/play/2027/feedback');
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', 2027)->firstOrFail();
        $this->assertNull($row->feedback, 'Too long: dropped.');
        $this->get('/play/2027')->assertSee("Daniel's reply didn't come through")->assertPage(fn (AssertableJson $p) => $p->where('feedback.tried', false)->where('feedback.dropped', true));
        $this->stub->queue('Your note says you kept graduate hiring at 70%, and the record agrees: you made 161 offers. You expect AI to move slowly; what the record shows so far is a firm that still has its analysts in place.');
        $this->post('/play/2027/feedback')->assertSessionHasNoErrors();
        $this->assertStringStartsWith('Your note says', (string) $row->fresh()?->feedback);
        $this->post('/play/2027/feedback')->assertSessionHasErrors('feedback');
        $this->assertStringContainsString('under 120 words', $this->stub->calls[0]['system']);
    }

    public function test_a_reply_left_half_written_does_not_block_asking_again(): void
    {
        ['team' => $team, 'seats' => $seats] = $this->makeClass();
        $this->actingAs($seats['chro'])->post('/play/2027/confirm', ReferenceTeams::cards('builder')[2027])->assertRedirect();
        $this->post('/play/2027/paragraph', ['paragraph' => 'We expect AI to move slowly, so we kept graduate hiring at 70% and trained people.'])->assertSessionHasNoErrors();
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', 2027)->firstOrFail();
        // A request that dies while Daniel writes leaves its claim behind (walk of 10 Dec).
        $row->update(['feedback_note' => 'Writing']);
        $this->get('/play/2027')->assertPage(fn (AssertableJson $p) => $p->where('feedback.dropped', true));
        $row->update(['feedback_note' => 'Writing '.now()->subMinutes(5)->toIso8601String()]);
        $this->stub->queue('Your note says you kept graduate hiring at 70%, and the record agrees: you made 161 offers. You expect AI to move slowly; what the record shows so far is a firm that still has its analysts in place.');
        $this->post('/play/2027/feedback')->assertSessionHasNoErrors();
        $this->assertStringStartsWith('Your note says', (string) $row->fresh()?->feedback);
        $row->update(['feedback' => null, 'feedback_note' => 'Writing '.now()->toIso8601String()]);
        $this->post('/play/2027/feedback')->assertSessionHasErrors('feedback');
        $this->assertTrue(Replies::writing((string) $row->fresh()?->feedback_note), 'A fresh claim still blocks a second request.');
    }

    public function test_the_class_reading_and_debrief_are_for_the_instructor_once_every_team_is_in(): void
    {
        ['section' => $section, 'team' => $team, 'seats' => $seats] = $this->makeClass('rapid');
        $instructor = User::factory()->create(['role' => User::ROLE_FACULTY]);
        $section->staff()->attach($instructor->id, ['role' => 'owner']);
        $this->actingAs($instructor)->post("/faculty/{$section->id}/years/2027/reading")->assertSessionHasErrors('board');
        $this->actingAs($seats['chro'])->post("/faculty/{$section->id}/years/2027/reading")->assertForbidden();

        foreach (ReferenceTeams::cards('middle') as $year => $cards) {
            $this->actingAs($seats['chro'])->post("/play/{$year}/confirm", $cards)->assertRedirect();
        }
        $reading = 'Across the class, every team kept most of its analysts and moved work to drafts with people checking. The contrast worth raising is how differently teams spoke about the pace of change, given the same evidence on the table in 2027 and the same pilot results from the firm.'
            .' One team made 138 graduate offers rather than the usual intake and still talked about building the next generation of managers, which is a good thread to pull on in the discussion that follows, and a fair question for the whole group to answer together.';
        $this->stub->queue($reading);
        $this->actingAs($instructor)->post("/faculty/{$section->id}/years/2027/reading")->assertSessionHasNoErrors();
        $this->assertSame($reading, SectionYear::query()->where('section_id', $section->id)->where('year', 2027)->value('reading'));
        $this->assertStringNotContainsString('rapid', $this->stub->calls[0]['system'], 'The reading does not name the future.');
        // Walk-through changes 8 to 10: the reading quotes the one row the board table shows, with no raw code words.
        $figures = app(BoardView::class)->teams($section, 2027)[0]['figures'];
        $system = $this->stub->calls[0]['system'];
        $this->assertSame(2028, $figures['year']);
        $this->assertStringContainsString('In 2028: profit '.Writer::money((float) $figures['profit']), $system);
        $this->assertStringNotContainsString('In 2027: profit', $system, 'Only the year the table shows.');
        $this->assertDoesNotMatchRegularExpression('/\b[a-z]+_[a-z]+\b/', $system, 'No snake_case value reaches the writer.');
        $this->assertStringContainsString('Name the team beside every figure', $system);
        $this->actingAs($instructor)->get("/faculty/{$section->id}/2027")->assertOk()->assertSee('Profit, trust and strain are for 2028, the last year the teams see after this decision.');

        $debrief = str_repeat('The replay shows that the team which drafted with AI and kept people checking held up across all three futures, while its gains were largest in the rapid one. ', 5);
        $this->stub->queue($debrief);
        $this->post("/faculty/{$section->id}/debrief")->assertSessionHasNoErrors();
        $this->assertSame(trim($debrief), $section->fresh()?->debrief);
        $system = $this->stub->calls[1]['system'];
        $this->assertStringContainsString('class ran in the future where AI moved fast', $system);
        $this->assertStringContainsString('AI helped people ', $system, 'The futures keep their plain names.');
        $this->assertDoesNotMatchRegularExpression('/\b(rapid|complement|constrained)\b/', $system);
        $this->assertDoesNotMatchRegularExpression('/\b(room|commit)\b/i', $system);
        $this->get("/faculty/{$section->id}/2031")->assertPage(fn (AssertableJson $p) => $p->where('ai.debrief.text', trim($debrief)));
    }

    public function test_the_live_check_runs_one_question_through_the_checks(): void
    {
        $this->artisan('ashby:ai-check')->assertSuccessful();
        $this->stub->queue('Cutting analyst work saves about 11% of our costs, and I would take it.');
        $this->artisan('ashby:ai-check')
            ->expectsOutputToContain('11%')
            ->expectsOutputToContain('What was written')
            ->assertFailed();
        $this->assertStringContainsString("Don't work out new ones", $this->stub->calls[1]['system']);
        config(['ashby.ai.enabled' => false]);
        $this->artisan('ashby:ai-check')->assertFailed();
    }

    public function test_figures_are_read_the_way_people_write_them(): void
    {
        $this->assertSame(['$8.4 million' => 8.4e6, '$3,750M' => 3.75e9, '$12k' => 12000.0], ReplyCheck::dollarFigures('About $8.4 million, or $3,750M, or $12k.'));
        $this->assertSame(['8%' => 8.0, '12.5 percent' => 12.5], ReplyCheck::percentFigures('Costs fall 8% and fees 12.5 percent.'));
        $this->assertNull(ReplyCheck::missingFrom('nearer $8.4m in all', 'about $8.4 million a year'));
        $this->assertSame('$8.4 million', ReplyCheck::missingFrom('some money', 'about $8.4 million a year'));
    }

    public function test_daniel_takes_what_the_team_learned_as_real_in_the_handover(): void
    {
        // Walk 12 Dec item 61: Daniel is given the facts the team drew out and the checks it ran, and a handover reply
        // that calls them unsupported, or says "the record", is dropped.
        ['team' => $team, 'seats' => $seats] = $this->makeClass('complement', 2034, 'full');
        $this->actingAs($seats['chro']);
        foreach (ReferenceTeams::cards('builder', PlayState::FULL_YEARS) as $year => $cards) {
            $this->post("/play/{$year}/confirm", $cards)->assertRedirect();
        }
        TeamYear::query()->where('team_id', $team->id)->where('year', 2030)->update(['revealed' => json_encode(['a30'])]);
        TeamYear::query()->where('team_id', $team->id)->where('year', 2031)->update(['checks' => json_encode(['c8'])]);
        $this->post('/play/2034/paragraph', ['paragraph' => 'Keep checking AI\'s work. In 2030 Arjun told us we lost half of what AI did where people checked it, and in 2031 our check found managers rate few senior associates ready.'])->assertSessionHasNoErrors();
        $row = fn () => TeamYear::query()->where('team_id', $team->id)->where('year', 2034)->firstOrFail();

        $this->stub->queue('Keep the checking you held every year, and keep the graduates coming through. What Arjun said about 2030 is not supported by the record, so I would leave it out of the handover. I would push you on fees, because clients pay for the work. What will you ask the board first?');
        $this->post('/play/2034/feedback');
        $this->assertNull($row()->feedback, 'Doubting the team and saying "the record": dropped.');
        $this->assertStringContainsString('the record', (string) $row()->feedback_note);
        $system = $this->stub->calls[0]['system'];
        $this->assertStringContainsString('2030, Arjun', $system);
        $this->assertStringContainsString('told them:', $system);
        $this->assertStringContainsString('2031, their check "Check it against what managers say" found:', $system);
        $this->assertMatchesRegularExpression('/2031, the AI-written document \(.+\) was (sound|flawed)\./', $system);
        $this->assertStringContainsString('Never say "the record"', $system);

        $this->stub->queue('Keep the checking: you held it every year, and your people trusted you for it. I would push you on fees, because clients pay for the work, not the checking. What will you tell the board about the senior associates who are not ready yet?');
        $this->post('/play/2034/feedback')->assertSessionHasNoErrors();
        $this->assertStringStartsWith('Keep the checking: you held it', (string) $row()->feedback);
    }
}
