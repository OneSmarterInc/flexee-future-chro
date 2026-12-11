<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Record;
use App\Ashby\Game\TableTalk;
use PHPUnit\Framework\TestCase;

/** Items 43, 76, 100 and 112: what a question at the strategy meeting draws out. */
class TableTalkTest extends TestCase
{
    /** Suggested questions still waiting for the written replies in `31-meeting-replies.md`. This list only shrinks. */
    private const AWAITING_REPLIES = [
        '2029 daniel: What do you think of Arjun\'s memo?', '2029 claire: Can we trust the new forecast?', '2031 daniel: What do clients expect now?',
        '2031 claire: What do outside hires cost?', '2031 claire: Can we trust the promotion ratings?', '2031 arjun: What did the outage teach us?',
        '2031 arjun: Should we add a second vendor?', '2031 grace: What will the board judge us on?', '2028 claire: What will you tell the partners?',
        '2028 arjun: What failures have you seen?', '2030 helen: What will you tell the client?', '2030 claire: What does the vendor pay us?',
        '2032 daniel: Why does Ruth want to go?', '2032 grace: What does the board want?',
    ];

    /** @return array<string, mixed> */
    private function years(): array
    {
        return (array) Record::resolve((new ContentPack(dirname(__DIR__, 3).'/resources/content/ashby'))->file('years'), []);
    }

    public function test_word_forms_match(): void
    {
        $this->assertTrue(TableTalk::touches('Are the managers worried?', 'worry'));
        $this->assertTrue(TableTalk::touches('What worries you?', 'worried'));
        $this->assertTrue(TableTalk::touches('Who is checking the drafts?', 'checks'));
        $this->assertFalse(TableTalk::touches('Who is tired?', 'part time'));
        $this->assertFalse(TableTalk::touches('Is it known?', 'own the agents'));
    }

    public function test_one_question_can_draw_out_two_facts(): void
    {
        $claire = (array) $this->years()['talk']['2027']['claire'];
        $a = TableTalk::answer($claire, 'Were the managers burning out during the pilot?', [], 0);
        $this->assertSame(['pilot', 'late'], $a['revealed']);
        $this->assertStringContainsString('working late', $a['answer']);
    }

    public function test_every_suggested_question_draws_out_a_fact_or_gets_a_written_reply(): void
    {
        $missing = [];
        foreach ((array) $this->years()['talk'] as $year => $people) {
            foreach ((array) $people as $key => $person) {
                foreach ((array) ($person['suggested'] ?? []) as $q) {
                    $a = TableTalk::answer((array) $person, (string) $q, [], 0);
                    $says = array_map('strval', (array) ($person['says'] ?? []));
                    if ($a['revealed'] === [] && in_array($a['answer'], $says, true)) {
                        $missing[] = "{$year} {$key}: {$q}";
                    }
                }
            }
        }
        $this->assertSame([], array_values(array_diff($missing, self::AWAITING_REPLIES)), 'A suggested question that unlocks nothing and has no written reply.');
    }
}
