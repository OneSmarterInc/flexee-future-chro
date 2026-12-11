<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Game\Cards;
use App\Ashby\Game\Voices;
use PHPUnit\Framework\TestCase;

class VoicesTest extends TestCase
{
    public function test_a_team_that_kept_work_with_people_hears_lines_that_say_so(): void
    {
        $v = Voices::pick(Cards::defaults(), ['strain' => 40, 'incidents' => 0, 'stalled' => 0, 'revenue' => 389_000_000]);
        $this->assertSame(['analyst' => 'old_way', 'manager' => 'right_busy', 'partner' => 'clients_see'], $v);
    }

    public function test_layoffs_errors_and_stalled_promotions_pick_their_own_lines(): void
    {
        $cards = Cards::defaults();
        $cards['workflows']['audit_testing'] = 'draft_check';
        $this->assertSame('reviewing', Voices::pick($cards, ['strain' => 40])['analyst']);
        $this->assertSame('no_seat', Voices::pick($cards, ['stalled' => 9])['analyst']);
        $this->assertSame('evenings', Voices::pick($cards, ['strain' => 60])['manager']);
        $this->assertSame('errors', Voices::pick($cards, ['incidents' => 1.2])['partner']);
        $this->assertSame('fees_falling', Voices::pick($cards, ['revenue' => 360_000_000])['partner']);
        $cards['lay_delivery'] = 10;
        $this->assertSame('laid_off', Voices::pick($cards, ['stalled' => 9])['analyst']);
    }

    public function test_teaching_checking_and_fees_pick_their_own_lines(): void
    {
        $cards = Cards::defaults();
        $cards['mentoring'] = 10;
        $this->assertSame(['analyst' => 'taught', 'manager' => 'teaching', 'partner' => 'fees_rising'], Voices::pick($cards, ['strain' => 35, 'revenue' => 420_000_000]));
        $cards['workflows']['audit_testing'] = 'draft_check';
        $this->assertSame('checking_load', Voices::pick($cards, ['strain' => 40, 'wall_ratio' => 0.4])['manager']);
        // Walk 11 Dec item 22: a light checking load gets its own line.
        $this->assertSame('light_checking', Voices::pick($cards, ['strain' => 40, 'wall_ratio' => 0.08])['manager']);
        $cards['checking'] = true;
        $this->assertSame('planned', Voices::pick($cards, ['strain' => 40])['manager']);
    }

    public function test_the_analyst_speaks_about_client_work_only(): void
    {
        // Item 57: AI drafting in operations alone isn't something analysts review.
        $cards = Cards::defaults();
        foreach (['billing', 'scheduling', 'it_support', 'client_service'] as $w) {
            $cards['workflows'][$w] = 'draft_check';
        }
        $this->assertSame('old_way', Voices::pick($cards, ['strain' => 35])['analyst']);
        $cards['workflows']['tax_returns'] = 'assist';
        $this->assertSame('assisted', Voices::pick($cards, ['strain' => 35])['analyst']);
    }

    public function test_the_partner_talks_about_savings_only_when_there_were_some(): void
    {
        $cards = Cards::defaults();
        $cards['workflows']['billing'] = 'draft_check';
        $this->assertSame('no_savings', Voices::pick($cards, ['strain' => 35])['partner']);
        $this->assertSame('savings', Voices::pick($cards, ['strain' => 35], true)['partner']);
        $cards['lay_ops'] = 10;
        $this->assertSame('savings', Voices::pick($cards, ['strain' => 35])['partner']);
    }
}
