<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Engine\ModelData;
use App\Ashby\Game\Ending;
use PHPUnit\Framework\TestCase;

/** RW-D45, RW-D46 and RW-D47: what the record says at the end, and the evidence on the way. */
class EndingTest extends TestCase
{
    public function test_two_signals_always_include_the_drawn_futures_own_and_keep_their_order(): void
    {
        $signals = ['fast', 'helped', 'held'];
        $tags = ['rapid', 'complement', 'constrained'];
        foreach ([2028, 2029, 2030, 2031] as $year) {
            foreach (ModelData::FUTURES as $future) {
                $shown = Ending::signals($signals, $tags, $future, $year);
                $this->assertCount(2, $shown);
                $this->assertContains($signals[array_search($future, $tags, true)], $shown);
                $this->assertSame(array_values(array_intersect($signals, $shown)), $shown, 'Content order is kept.');
            }
        }
        $this->assertNotSame(Ending::signals($signals, $tags, 'rapid', 2028), Ending::signals($signals, $tags, 'rapid', 2029), 'The other signal alternates.');
        $this->assertSame($signals, Ending::signals($signals, [], 'rapid', 2027), 'A year with no tags shows all three.');
        $this->assertSame($signals, Ending::signals($signals, $tags, null, 2028), 'No future drawn yet: all three.');
    }

    public function test_the_evidence_comes_from_the_future_that_is_playing(): void
    {
        $data = new ModelData;
        $this->assertSame(100, Ending::evidence($data, 'rapid', 2027)['fees']);
        $this->assertGreaterThan(Ending::evidence($data, 'constrained', 2033)['mid'], Ending::evidence($data, 'rapid', 2033)['mid']);
    }

    public function test_the_boards_answer_follows_the_marks(): void
    {
        $row = fn (float $trust, float $bench, float $profit): array => ['trust' => $trust, 'expert_bench' => $bench, 'profit' => $profit];
        $this->assertSame('declined', Ending::board($row(74, 0.80, 33e6)));
        $this->assertSame('for_now', Ending::board($row(73, 0.53, 77e6)));
        $this->assertSame('accepted', Ending::board($row(39, 0.27, 90e6)));
        $this->assertSame('accepted', Ending::board($row(70, 1.06, -22e6)), 'A loss is never "for now".');
    }

    public function test_standing_in_each_future_and_the_weakest_result(): void
    {
        $this->assertSame(['rapid' => 'close', 'complement' => 'led', 'constrained' => 'far'], Ending::standing(['rapid' => 3.8, 'complement' => 0.0, 'constrained' => 9.9]));
        $futures = ['rapid' => ['overall' => 62.3], 'complement' => ['overall' => 73.4], 'constrained' => ['overall' => 67.4]];
        $this->assertTrue(Ending::weakestHappened($futures, 'rapid'));
        $this->assertFalse(Ending::weakestHappened($futures, 'complement'));
        $this->assertSame('red', Ending::light('strain', 61));
        $this->assertSame('amber', Ending::light('bench', 0.83));
    }
}
