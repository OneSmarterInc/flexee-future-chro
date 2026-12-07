<?php

namespace App\Ashby\Game;

use App\Ashby\Engine\ModelData;

/**
 * A team's yearly odds on the three futures and their score at the replay (PA-4, PF-1, PF-2).
 * Odds are whole percentages that add to 100. A year with no odds counts as even odds.
 */
final class Forecast
{
    /** What the box shows before anyone changes it. */
    public const START = ['rapid' => 34, 'complement' => 33, 'constrained' => 33];

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        $rules = ['forecast' => ['sometimes', 'array']];
        foreach (ModelData::FUTURES as $future) {
            $rules['forecast.'.$future] = ['required_with:forecast', 'integer', 'between:0,100'];
        }

        return $rules;
    }

    /**
     * The odds to save from a request's validated data, or null when the box was left as it started.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, int>|null
     */
    public static function from(array $data): ?array
    {
        if (! isset($data['forecast']) || ! is_array($data['forecast'])) {
            return null;
        }
        $odds = [];
        foreach (ModelData::FUTURES as $future) {
            $odds[$future] = (int) $data['forecast'][$future];
        }

        return $odds === self::START ? null : $odds;
    }

    /** @param  array<string, mixed>  $data */
    public static function addsUp(array $data): bool
    {
        if (! isset($data['forecast']) || ! is_array($data['forecast'])) {
            return true;
        }

        return array_sum(array_map('intval', $data['forecast'])) === 100;
    }

    /**
     * The Brier score for one year: the sum of squared gaps between the odds and what happened (0 best, 2 worst).
     *
     * @param  array<string, int|float>|null  $odds
     */
    public static function brier(?array $odds, string $happened): float
    {
        $score = 0.0;
        foreach (ModelData::FUTURES as $future) {
            $p = $odds === null ? 1 / 3 : ((float) ($odds[$future] ?? 0)) / 100;
            $score += ($p - ($future === $happened ? 1.0 : 0.0)) ** 2;
        }

        return $score;
    }

    /**
     * Each year's odds on the future that happened, and the average Brier score.
     *
     * @param  array<int, array<string, int|float>|null>  $byYear
     * @return array{score: float|null, years: array<int, array{on_happened: int, left: bool}>}
     */
    public static function score(array $byYear, string $happened): array
    {
        $years = [];
        $total = 0.0;
        foreach ($byYear as $year => $odds) {
            $years[$year] = ['on_happened' => $odds === null ? 33 : (int) ($odds[$happened] ?? 0), 'left' => $odds === null];
            $total += self::brier($odds, $happened);
        }

        return ['score' => $years === [] ? null : $total / count($years), 'years' => $years];
    }
}
