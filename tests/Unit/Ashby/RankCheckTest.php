<?php

declare(strict_types=1);

namespace Tests\Unit\Ashby;

use App\Ashby\Ai\RankCheck;
use PHPUnit\Framework\TestCase;

class RankCheckTest extends TestCase
{
    /** @return list<string> */
    private function lookup(): array
    {
        return [
            'Builder: AI moved fast 71.2 (ranked first of 4), AI helped people 66.0 (ranked first of 4), AI was held back 60.0 (ranked second of 4); judgment 60.0',
            'Middle path: AI moved fast 57.9 (ranked third of 4), AI helped people 64.1 (ranked second of 4), AI was held back 58.0 (ranked third of 4); judgment 57.9',
            'Waiter: AI moved fast 59.8 (ranked second of 4), AI helped people 50.0 (ranked fourth of 4), AI was held back 61.5 (ranked first of 4); judgment 50.0',
            'Cutter: AI moved fast 40.0 (ranked fourth of 4), AI helped people 30.0 (ranked fourth of 4), AI was held back 40.0 (ranked fourth of 4); judgment 30.0',
        ];
    }

    public function test_the_middle_path_is_third_when_ai_moved_fast_and_not_second(): void
    {
        $this->assertSame('Place not in its inputs: second.', RankCheck::failure('Middle path ranked second when AI moved fast, behind Builder.', $this->lookup()));
        $this->assertNull(RankCheck::failure('Middle path ranked third when AI moved fast, with 57.9.', $this->lookup()));
    }

    public function test_a_place_is_checked_for_the_team_and_the_future_the_sentence_names(): void
    {
        $this->assertNull(RankCheck::failure('Waiter came first when AI was held back, with 61.5.', $this->lookup()));
        $this->assertSame('Place not in its inputs: first.', RankCheck::failure('Waiter came first when AI moved fast.', $this->lookup()));
        $this->assertNull(RankCheck::failure('Cutter finished last in every future.', $this->lookup()));
        $this->assertSame('Place not in its inputs: last.', RankCheck::failure('Builder finished last when AI was held back.', $this->lookup()));
    }

    public function test_a_score_that_no_lookup_returned_is_refused_and_dollars_and_percentages_are_left_alone(): void
    {
        $this->assertSame('Score not in its inputs: 70.1.', RankCheck::failure('Builder scored 70.1 when AI moved fast.', $this->lookup()));
        $this->assertNull(RankCheck::failure('Profit was $57.0M and trust rose 5.5%.', $this->lookup()));
        $this->assertSame(['59.8', '2.5'], RankCheck::scores('Waiter 59.8, up $1.2M and 3.4% on 2.5'));
    }

    public function test_places_are_counted_and_worded(): void
    {
        $this->assertSame(2, RankCheck::placeCount('Cutter finished last and Builder came first.'));
        $this->assertSame('first', RankCheck::word(1));
        $this->assertSame('11th', RankCheck::word(11));
        $this->assertSame('22nd', RankCheck::word(22));
    }
}
