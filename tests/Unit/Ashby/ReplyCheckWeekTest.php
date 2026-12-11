<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Ai\ReplyCheck;
use PHPUnit\Framework\TestCase;

/** Walk 11 Dec item 30: "week" is banned only where it means class time. */
class ReplyCheckWeekTest extends TestCase
{
    private function fails(string $text): ?string
    {
        return ReplyCheck::failure($text, [$text], [], 3, 200);
    }

    public function test_a_working_week_and_an_outage_in_weeks_pass(): void
    {
        $this->assertNull($this->fails('Our seniors spend a real share of their week on drafts, and it is on no line.'));
        $this->assertNull($this->fails('Checking now takes real hours every week across the firm.'));
        $this->assertNull($this->fails('The vendor failed for three weeks and the work ran late.'));
    }

    public function test_class_time_still_fails(): void
    {
        foreach (['Bring your numbers this week and we will talk.', 'We can look at it next week together.', 'By week 3 the firm should know more.', 'With two weeks left the plan has to hold.'] as $text) {
            $this->assertNotNull($this->fails($text), $text);
        }
    }

    public function test_the_ai_still_fails(): void
    {
        $this->assertSame('Banned word: "the ai".', $this->fails('The board wants to know what the AI did to our errors.'));
    }
}
