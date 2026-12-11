<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Story;
use PHPUnit\Framework\TestCase;

/** Item 96: the results story follows what moved, so a team whose profit rose never reads that it had a hard year. */
class StoryTest extends TestCase
{
    public function test_the_story_follows_what_moved_not_how_large_the_profit_is(): void
    {
        $before = ['profit' => 90e6, 'trust' => 60, 'strain' => 35];
        $this->assertSame('up_steady', Story::pick(['profit' => 95e6, 'trust' => 61, 'strain' => 36, 'incidents' => 0], $before));
        $this->assertSame('up_slipped', Story::pick(['profit' => 95e6, 'trust' => 61, 'strain' => 36, 'incidents' => 2], $before));
        $this->assertSame('up_strain', Story::pick(['profit' => 95e6, 'trust' => 61, 'strain' => 48, 'incidents' => 0], $before));
        $this->assertSame('down_trust', Story::pick(['profit' => 60e6, 'trust' => 50, 'strain' => 30, 'incidents' => 0], $before));
        $this->assertSame('down_mixed', Story::pick(['profit' => 60e6, 'trust' => 50, 'strain' => 30, 'incidents' => 3], $before));
        // A low profit that rose is still a rise: the old bands told this team it had a hard year.
        $this->assertSame('up_steady', Story::pick(['profit' => 50e6, 'trust' => 60, 'strain' => 35, 'incidents' => 0], ['profit' => 40e6, 'trust' => 60, 'strain' => 35]));
        $this->assertSame('down_steady', Story::pick(['profit' => 90e6, 'trust' => 60, 'strain' => 30, 'incidents' => 0], null));
    }

    public function test_every_story_the_code_can_pick_is_written(): void
    {
        $stories = (array) (new ContentPack(dirname(__DIR__, 3).'/resources/content/ashby'))->file('results')['stories'];
        foreach (['up_', 'down_'] as $way) {
            foreach (['steady', 'slipped', 'strain', 'trust', 'mixed'] as $what) {
                $this->assertArrayHasKey($way.$what, $stories);
            }
        }
        $this->assertCount(10, $stories);
    }
}
