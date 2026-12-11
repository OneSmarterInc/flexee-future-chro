<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Engine\ModelData;
use App\Ashby\Game\Cards;
use App\Ashby\Game\ProfitWhy;
use PHPUnit\Framework\TestCase;

/** Items 58 and 90: why profit moved. The money adds up exactly; each changed card is undone alone. */
class ProfitWhyTest extends TestCase
{
    /** @return array<int, array<string, mixed>> */
    private function walk(): array
    {
        $y27 = Cards::defaults();
        foreach (['billing', 'scheduling', 'it_support', 'client_service'] as $w) {
            $y27['workflows'][$w] = 'draft_check';
        }
        foreach (['audit_testing', 'tax_returns', 'client_reporting'] as $w) {
            $y27['workflows'][$w] = 'assist';
        }
        $y27 = array_merge($y27, ['mentoring' => 10, 'offers' => 200, 'ops_intake' => 50, 'transparency' => true, 'share_gains' => true]);
        $y28 = array_merge($y27, ['tutor' => 50, 'oversight' => 'strong', 'delivery_intake' => 100]);
        $y28['workflows']['audit_testing'] = 'draft_check';

        return [2027 => $y27, 2028 => $y28];
    }

    public function test_the_money_adds_up_and_each_change_is_named(): void
    {
        $engine = new AshbyEngine(new ModelData);
        $cards = $this->walk();
        $decisions = [];
        foreach ($cards as $y => $c) {
            $decisions[(string) $y] = Cards::toEngine($c, $y);
        }
        $rows = $engine->play($decisions, 'rapid', 2028);
        [$before, $now] = [$rows[0], $rows[1]];
        $money = ProfitWhy::money($now, $before);
        $this->assertEqualsWithDelta($now['profit'] - $before['profit'], array_sum($money), 1.0, 'Fees and the four costs add up to the change in profit.');

        $why = ProfitWhy::choices($engine, $cards, 'rapid', 2028, 2028, (float) $before['profit']);
        $keys = array_map(fn ($c) => $c['key'].($c['item'] ? ':'.$c['item'] : ''), $why['changes']);
        $this->assertEqualsCanonicalizing(['workflow:audit_testing', 'tutor', 'oversight'], $keys, 'Only the cards changed this year are listed (graduate intake at 100% is how 2027\'s offers carry on).');
        $this->assertLessThan(0, $why['total']);
        $this->assertEqualsWithDelta($now['profit'] - $before['profit'], $why['total'] + $why['rest'], 1.0);

        $pack = new ContentPack(dirname(__DIR__, 3).'/resources/content/ashby');
        $label = ProfitWhy::label($why['changes'][0], (array) $pack->file('results')['why']['labels'], $pack->file('cards'), $pack->file('years'));
        $this->assertSame('Audit testing: AI drafts, people check', $label);
    }

    public function test_two_contrasting_teams_read_different_splits(): void
    {
        // RW-D41: a team whose own changes moved profit most, and one whose year was moved mostly by the market.
        $engine = new AshbyEngine(new ModelData);
        $quiet = [2027 => Cards::defaults(), 2028 => Cards::defaults()];
        $busy = $quiet;
        $busy[2028]['lay_delivery'] = 25;
        $play = function (array $cards) use ($engine): array {
            $d = [];
            foreach ($cards as $y => $c) {
                $d[(string) $y] = Cards::toEngine($c, $y);
            }

            return $engine->play($d, 'complement', 2028);
        };
        $q = ProfitWhy::choices($engine, $quiet, 'complement', 2028, 2028, (float) $play($quiet)[0]['profit']);
        $b = ProfitWhy::choices($engine, $busy, 'complement', 2028, 2028, (float) $play($busy)[0]['profit']);
        $this->assertSame([], $q['changes']);
        $this->assertEqualsWithDelta(0.0, $q['total'], 1.0);
        $this->assertSame('lay_delivery', $b['changes'][0]['key']);
        $this->assertGreaterThan(abs($b['rest']), abs($b['total']), 'Letting a quarter of analysts go moves profit more than the market does.');
    }
}
