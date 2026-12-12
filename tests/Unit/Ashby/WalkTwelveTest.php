<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Ai\Replies;
use App\Ashby\Ai\Writer;
use App\Ashby\Game\Dials;
use PHPUnit\Framework\TestCase;

/** The walk of 12 Dec (design/40-walk-12-dec-change-list.md). */
class WalkTwelveTest extends TestCase
{
    public function test_strain_and_trust_show_a_decimal_only_near_a_colour_change(): void
    {
        // Item 32: 45.3 is red (above 45), so it must not read as 45.
        $this->assertTrue(Dials::near('strain', 45.3));
        $this->assertSame('45.3', Writer::dial('strain', 45.3));
        $this->assertSame('52', Writer::dial('strain', 52.2));
        $this->assertSame('59.6', Writer::dial('trust', 59.6));
        $this->assertSame('70', Writer::dial('trust', 70.4));
    }

    public function test_daniel_hears_the_dial_names_the_team_sees(): void
    {
        // Item 33: no "pipeline strength", only "future managers coming up".
        $text = Writer::figures(['year' => 2030, 'profit' => 79.7e6, 'revenue' => 419.7e6, 'headcount' => 2408, 'trust' => 62.0, 'strain' => 48.0, 'incidents' => 0.2, 'expert_bench' => 1.1, 'wall_ratio' => 0.12]);
        $this->assertStringNotContainsString('pipeline', $text);
        $this->assertStringContainsString('future managers coming up 1.10', $text);
        // Walk 12 Dec: Daniel corrected a team's 45.4 to 45; he must see the figure as the dial shows it.
        $near = Writer::figures(['year' => 2031, 'profit' => 90.2e6, 'revenue' => 440.5e6, 'headcount' => 2483, 'trust' => 64.2, 'strain' => 45.4, 'incidents' => 0.3, 'expert_bench' => 1.1, 'wall_ratio' => 0.12]);
        $this->assertStringContainsString('strain 45.4 out of 100', $near);
        $this->assertStringContainsString('trust 64 out of 100', $near);
    }

    public function test_a_grade_draft_is_read_only_in_its_five_line_form(): void
    {
        $good = "Evidence: 2 | Uses the figures.\nTrade-off: 1.5 | Names the cost.\nBelief: 2.5 | Clear.\nChange of mind: 0 | Leaves it out.\nFeedback: You used what you saw. Say what would change your mind.";
        $draft = Replies::gradeDraft($good);
        $this->assertNotNull($draft);
        $this->assertSame(6.0, $draft['total']);
        $this->assertSame('You used what you saw. Say what would change your mind.', $draft['feedback']);
        // G3: steps of 0.5, nothing above 2.5, all four parts and the feedback.
        $this->assertNull(Replies::gradeDraft(str_replace('Evidence: 2 ', 'Evidence: 2.2 ', $good)));
        $this->assertNull(Replies::gradeDraft(str_replace('Belief: 2.5', 'Belief: 3', $good)));
        $this->assertNull(Replies::gradeDraft(str_replace("Change of mind: 0 | Leaves it out.\n", '', $good)));
        $this->assertNull(Replies::gradeDraft(preg_replace('/Feedback:.*$/s', '', $good)));
    }
}
