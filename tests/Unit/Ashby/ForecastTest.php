<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Game\Forecast;
use PHPUnit\Framework\TestCase;

class ForecastTest extends TestCase
{
    public function test_even_odds_score_two_thirds_and_certainty_scores_zero_or_two(): void
    {
        $this->assertEqualsWithDelta(2 / 3, Forecast::brier(null, 'rapid'), 1e-9);
        $this->assertEqualsWithDelta(0.0, Forecast::brier(['rapid' => 100, 'complement' => 0, 'constrained' => 0], 'rapid'), 1e-9);
        $this->assertEqualsWithDelta(2.0, Forecast::brier(['rapid' => 0, 'complement' => 100, 'constrained' => 0], 'rapid'), 1e-9);
    }

    public function test_the_score_averages_the_years_and_says_which_were_left_even(): void
    {
        $s = Forecast::score([2027 => null, 2028 => ['rapid' => 20, 'complement' => 70, 'constrained' => 10]], 'complement');
        $this->assertEqualsWithDelta((2 / 3 + (0.04 + 0.09 + 0.01)) / 2, (float) $s['score'], 1e-9);
        $this->assertTrue($s['years'][2027]['left']);
        $this->assertSame(70, $s['years'][2028]['on_happened']);
    }

    public function test_odds_left_as_they_started_are_saved_as_none_and_must_add_to_100(): void
    {
        $this->assertNull(Forecast::from(['forecast' => Forecast::START]));
        $this->assertSame(['rapid' => 50, 'complement' => 30, 'constrained' => 20], Forecast::from(['forecast' => ['rapid' => '50', 'complement' => '30', 'constrained' => '20']]));
        $this->assertFalse(Forecast::addsUp(['forecast' => ['rapid' => 50, 'complement' => 30, 'constrained' => 30]]));
        $this->assertTrue(Forecast::addsUp([]));
    }
}
