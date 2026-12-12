<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Ai\Replies;
use App\Ashby\Ai\TableVoices;
use App\Ashby\Ai\Writer;
use App\Ashby\Game\Dials;
use App\Ashby\Game\Voices;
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

    public function test_a_voice_does_not_repeat_the_opening_line(): void
    {
        // Item 57: the first sentence echoes the opener, so it goes; the rest stays.
        $opening = 'We will keep people on client work and teach the new hires.';
        $echo = 'Keep people on client work and teach the new hires, yes. The checking load still worries me.';
        $this->assertSame('The checking load still worries me.', TableVoices::withoutOpening($echo, $opening));
        $fresh = 'Fees are rising faster than we planned. The checking load still worries me.';
        $this->assertSame($fresh, TableVoices::withoutOpening($fresh, $opening));
    }

    public function test_voices_change_wording_from_2032(): void
    {
        // Item 58: the same voice line reads differently late in the run.
        $lines = ['taught' => 'early', 'taught_late' => 'late'];
        $this->assertSame('taught', Voices::later($lines, 'taught', 2031));
        $this->assertSame('taught_late', Voices::later($lines, 'taught', 2032));
        $this->assertSame('planned', Voices::later($lines, 'planned', 2034));
    }

    public function test_late_lines_and_the_handover_exist_in_the_content_pack(): void
    {
        $dir = dirname(__DIR__, 3).'/resources/content/ashby/';
        $results = json_decode((string) file_get_contents($dir.'results.json'), true);
        $ai = json_decode((string) file_get_contents($dir.'ai.json'), true);
        $years = json_decode((string) file_get_contents($dir.'years.json'), true);
        $flat = json_encode($results);
        foreach (['taught_late', 'old_way_late', 'planned_late', 'teaching_late', 'fees_rising_late', 'clients_see_late', 'handover_note'] as $key) {
            $this->assertStringContainsString('"'.$key.'"', (string) $flat, $key);
        }
        $this->assertStringContainsString('{learned}', (string) json_encode($ai));
        $this->assertStringContainsString('{opening}', (string) json_encode($ai));
        // Item 55 and 56: the board line follows the report, and Maya's numbers come from the team's own record.
        $this->assertStringContainsString('"reported"', (string) json_encode($years));
        $this->assertStringContainsString('{seniors}', (string) json_encode($years));
        $this->assertStringContainsString('{managers}', (string) json_encode($years));
    }

    public function test_the_replay_has_five_chapters_and_a_summary_card(): void
    {
        $dir = dirname(__DIR__, 3).'/resources/content/ashby/';
        $replay = json_decode((string) file_get_contents($dir.'replay.json'), true);
        $this->assertSame(['result', 'futures', 'years', 'reading', 'teaches', 'conclusions'], array_keys($replay['chapters']));
        $this->assertSame(['future', 'judgment', 'shortfall', 'forecast', 'board', 'foot'], array_keys($replay['summary']));
        // RW-D72: one chapter at a time, each ending with a button to the next.
        $this->assertStringContainsString('{chapter}', $replay['next']);
        $view = (string) file_get_contents(dirname(__DIR__, 3).'/resources/views/ashby/replay.blade.php');
        foreach (['result', 'futures', 'years', 'reading', 'teaches', 'conclusions'] as $ch) {
            $this->assertStringContainsString('id="ch-'.$ch.'"', $view);
        }
    }

    public function test_a_handover_reply_that_doubts_the_team_is_dropped(): void
    {
        // Item 61.
        $this->assertNotNull(Replies::doubtsTheTeam('What Arjun said is not supported by the record.'));
        $this->assertNotNull(Replies::doubtsTheTeam("That finding isn't in my notes."));
        $this->assertNotNull(Replies::doubtsTheTeam('I see no evidence for it.'));
        $this->assertNull(Replies::doubtsTheTeam('Keep the checking. What will you tell the board?'));
    }
}
