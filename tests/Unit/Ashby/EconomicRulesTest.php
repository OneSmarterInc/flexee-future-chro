<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Engine\ModelData;
use PHPUnit\Framework\TestCase;

/**
 * The lessons the engine must teach, in plain English. These mirror economics/check.py
 * and run on the PHP engine, so a port that drifts from the model fails here by name.
 */
class EconomicRulesTest extends TestCase
{
    /** @var array<string, array<string, list<array<string, mixed>>>> */
    private static array $plays = [];

    private static AshbyEngine $engine;

    public static function setUpBeforeClass(): void
    {
        self::$engine = new AshbyEngine(new ModelData);
        foreach (EngineFixtureTest::TEAMS as $team) {
            foreach (ModelData::FUTURES as $future) {
                self::$plays[$team][$future] = self::$engine->play(EngineFixtureTest::decisions($team), $future);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function year(string $team, string $future, int $year): array
    {
        foreach (self::$plays[$team][$future] as $row) {
            if ($row['year'] === $year) {
                return $row;
            }
        }
        self::fail("No {$year} for {$team} {$future}.");
    }

    private static function cumulative(string $team, string $future): float
    {
        return self::$engine->summary(self::$plays[$team][$future])['cum_profit_m'];
    }

    public function test_the_firm_as_you_find_it_earns_a_healthy_margin_in_2027(): void
    {
        $row = self::year('waiter', 'complement', 2027);
        $margin = $row['profit'] / $row['revenue'];
        $this->assertGreaterThanOrEqual(0.18, $margin);
        $this->assertLessThanOrEqual(0.32, $margin);
        $this->assertGreaterThan(0.98, $row['met_demand']);
    }

    public function test_doing_nothing_gets_squeezed_when_ai_moves_fast(): void
    {
        $this->assertLessThan(0, self::year('waiter', 'rapid', 2035)['profit']);
    }

    /** RW-D48 retired PA-1's money checks; cutting still pays first against the middle team. */
    public function test_cutting_pays_in_2028_when_ai_arrives_fast(): void
    {
        $this->assertGreaterThan(self::year('middle', 'rapid', 2028)['profit'], self::year('cutter', 'rapid', 2028)['profit']);
    }

    public function test_cutting_ahead_of_slow_ai_leaves_the_firm_short_of_people(): void
    {
        foreach (['complement', 'constrained'] as $future) {
            $this->assertLessThan(0.6, self::year('cutter', $future, 2033)['met_demand'], $future);
        }
    }

    public function test_no_single_plan_wins_in_every_future(): void
    {
        $winners = [];
        foreach (ModelData::FUTURES as $future) {
            $best = null;
            $bestOverall = -INF;
            foreach (EngineFixtureTest::TEAMS as $team) {
                $overall = self::$engine->summary(self::$plays[$team][$future])['overall'];
                if ($overall > $bestOverall) {
                    [$best, $bestOverall] = [$team, $overall];
                }
            }
            $winners[$future] = $best;
        }
        $this->assertGreaterThan(1, count(array_unique($winners)));
    }

    public function test_the_builder_shows_the_best_judgment(): void
    {
        $judgments = [];
        foreach (EngineFixtureTest::TEAMS as $team) {
            $judgments[$team] = self::$engine->judgment(EngineFixtureTest::decisions($team))['judgment'];
        }
        arsort($judgments);
        $this->assertSame('builder', array_key_first($judgments));
    }

    public function test_cutting_is_not_simply_wrong_when_ai_moves_fast(): void
    {
        foreach (['middle', 'waiter'] as $team) {
            $this->assertGreaterThan(self::cumulative($team, 'rapid'), self::cumulative('cutter', 'rapid'), $team);
        }
    }

    /** RW-D48: cutting earns more than doing nothing when AI moves fast (PA-1's "the most of the four" is retired). */
    public function test_cutting_earns_more_than_doing_nothing_when_ai_moves_fast(): void
    {
        $this->assertGreaterThan(self::cumulative('waiter', 'rapid'), self::cumulative('cutter', 'rapid'));
    }

    public function test_the_builder_falls_least_short_of_the_best_and_regret_matches_the_fixtures(): void
    {
        $overall = [];
        foreach (EngineFixtureTest::TEAMS as $team) {
            $overall[$team] = self::$engine->judgment(EngineFixtureTest::decisions($team))['overall'];
        }
        $best = [];
        foreach (array_keys($overall['builder']) as $future) {
            $best[$future] = max(array_column($overall, $future));
        }
        $regret = [];
        foreach ($overall as $team => $o) {
            $regret[$team] = self::$engine->regret($o, $best)['regret'];
            $fixture = json_decode((string) file_get_contents(dirname(__DIR__, 3).'/economics/fixtures/'.$team.'.json'), true);
            $this->assertEqualsWithDelta((float) $fixture['regret'], $regret[$team], 1e-6, $team);
        }
        asort($regret);
        $this->assertSame('builder', array_key_first($regret));
    }

    public function test_checking_ai_is_hidden_work(): void
    {
        $row = self::year('middle', 'complement', 2028);
        $this->assertGreaterThanOrEqual(0.10 * $row['ai_units'], $row['review_units']);
    }

    public function test_review_load_wears_people_down(): void
    {
        foreach (ModelData::FUTURES as $future) {
            $this->assertGreaterThan(self::year('builder', $future, 2029)['strain'], self::year('middle', $future, 2029)['strain'], $future);
        }
    }

    public function test_knowledge_in_a_firm_owned_system_outlasts_knowledge_in_people(): void
    {
        foreach (ModelData::FUTURES as $future) {
            $this->assertGreaterThan(self::year('middle', $future, 2035)['knowledge'], self::year('builder', $future, 2035)['knowledge'], $future);
        }
    }

    public function test_the_verification_wall_comes_only_after_2031(): void
    {
        foreach (EngineFixtureTest::TEAMS as $team) {
            foreach (ModelData::FUTURES as $future) {
                foreach (self::$plays[$team][$future] as $row) {
                    if ($row['year'] <= 2031) {
                        $this->assertLessThanOrEqual(1.0, $row['wall_ratio'], "{$team} {$future} {$row['year']}");
                    }
                }
            }
        }
    }

    public function test_headcount_never_goes_negative(): void
    {
        foreach (self::$plays as $team => $futures) {
            foreach ($futures as $future => $rows) {
                foreach ($rows as $row) {
                    foreach (array_merge($row['delivery_levels'], $row['operations_levels']) as $people) {
                        $this->assertGreaterThanOrEqual(0, $people, "{$team} {$future} {$row['year']}");
                    }
                }
            }
        }
    }

    public function test_retraining_moves_only_people_operations_can_spare(): void
    {
        // RW-D54: the waiter's operations need everyone, so nobody moves; the middle team's AI freed people, who move and earn trust.
        $with = function (string $team): array {
            $d = EngineFixtureTest::decisions($team);
            $d['2033'] = array_merge($d['2033'] ?? [], ['retrain' => 0.10]);

            return self::$engine->play($d, 'rapid');
        };
        $pick = fn (array $rows, int $y): array => array_values(array_filter($rows, fn (array $r): bool => $r['year'] === $y))[0];
        $waiter = $with('waiter');
        $this->assertContains('Retrained nobody: operations needs everyone it has', $pick($waiter, 2033)['notes']);
        $this->assertEqualsWithDelta(self::year('waiter', 'rapid', 2035)['profit'], $pick($waiter, 2035)['profit'], 1.0);
        $middle = $with('middle');
        $this->assertGreaterThan(self::year('middle', 'rapid', 2035)['trust'], $pick($middle, 2035)['trust']);
        $this->assertGreaterThanOrEqual(self::year('middle', 'rapid', 2035)['met_demand'] - 1e-9, $pick($middle, 2035)['met_demand']);
    }
}
