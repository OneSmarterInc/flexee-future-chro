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
}
