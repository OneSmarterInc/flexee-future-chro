<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Cards;
use App\Ashby\Game\Record;
use PHPUnit\Framework\TestCase;

/** RW-D41: what a colleague says about the team's own firm follows its record, tested with two contrasting teams. */
class RecordTest extends TestCase
{
    /** @return array<string, mixed> */
    private function years(): array
    {
        return (new ContentPack(dirname(__DIR__, 3).'/resources/content/ashby'))->file('years');
    }

    /** @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>} */
    private function teams(): array
    {
        $open = Cards::defaults();
        $open['transparency'] = true;
        $open['share_gains'] = true;
        $open['mentoring'] = 10;
        $quiet = Cards::defaults();
        $quiet['offers'] = 100;
        foreach (Cards::WORKFLOWS as $w) {
            $quiet['workflows'][$w] = 'alone';
        }

        return [[$open, $open], [$quiet, $quiet]];
    }

    public function test_a_team_that_told_people_is_never_told_that_nobody_was_told(): void
    {
        [$open, $quiet] = $this->teams();
        $a = (array) Record::resolve($this->years(), Record::from($open));
        $b = (array) Record::resolve($this->years(), Record::from($quiet));
        $this->assertStringNotContainsString('Nobody has been told', implode(' ', $a['talk']['2028']['tomas']['says']));
        $this->assertStringContainsString('Nobody has been told', implode(' ', $b['talk']['2028']['tomas']['says']));
        $this->assertStringNotContainsString('Nobody told them', $a['talk']['2033']['tomas']['opens']);
        $this->assertStringContainsString('Nobody told them', $b['talk']['2033']['tomas']['opens']);
        $this->assertStringContainsString('came back to them', implode(' ', $a['talk']['2028']['tomas']['says']));
    }

    public function test_teaching_and_kept_work_change_what_people_say(): void
    {
        [$open, $quiet] = $this->teams();
        $a = (array) Record::resolve($this->years(), Record::from($open));
        $b = (array) Record::resolve($this->years(), Record::from($quiet));
        $this->assertStringContainsString('kept their time for teaching', implode(' ', $a['briefs']['2028']['paragraphs']));
        $this->assertStringContainsString('out of teaching', implode(' ', $b['briefs']['2028']['paragraphs']));
        $this->assertStringContainsString('still does its own scheduling', $a['talk']['2033']['tomas']['opens']);
        $helen = fn (array $y): string => (string) $y['talk']['2030']['helen']['holds_back'][0]['says'];
        $this->assertStringContainsString('teaching since 2027', $helen($a));
        $this->assertStringContainsString('last person', $helen($b));
    }

    public function test_no_choice_is_left_unresolved_for_either_team(): void
    {
        foreach ($this->teams() as $team) {
            $resolved = json_encode(Record::resolve($this->years(), Record::from($team)));
            $this->assertStringNotContainsString('"by":', (string) $resolved);
        }
        $this->assertSame([], array_filter(Record::from([]), fn (bool $v): bool => $v), 'A team with no record yet has no facts.');
    }

    public function test_client_work_is_counted_by_its_real_names(): void
    {
        $cards = Cards::defaults();
        $cards['workflows']['client_reporting'] = 'draft_check';
        $facts = Record::from([$cards]);
        $this->assertFalse($facts['kept:client']);
        $this->assertTrue($facts['kept:scheduling']);
        $this->assertSame(Record::CLIENT, array_slice(Cards::WORKFLOWS, 0, 4));
    }
}
