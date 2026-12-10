<?php

namespace App\Ashby\Game;

use App\Ashby\Engine\ModelData;

/**
 * What the record says at the end, and the evidence a team reads on the way (RW-D45, RW-D46, RW-D47). Every choice
 * here is made by code from the team's own record; every word comes from the content pack.
 */
final class Ending
{
    /** RW-D46: the board's marks for turning the offer down, read from the team's 2034 figures. */
    public const BOARD_TRUST = 65;

    public const BOARD_PIPELINE = 0.75;

    public const BOARD_PROFIT = 20_000_000;

    /** RW-D47: how far short of the best counts as leading, and as close behind. */
    public const LED = 0.5;

    public const CLOSE = 8.0;

    /**
     * RW-D45: two of the year's three signals, always the drawn future's own and one of the other two in turn, kept
     * in the content's order so their place gives nothing away. With no future drawn yet, all three.
     *
     * @param  list<string>  $signals
     * @param  list<string>  $tags  the future each signal belongs to, in the same order
     * @return list<string>
     */
    public static function signals(array $signals, array $tags, ?string $future, int $year): array
    {
        if ($future === null || count($tags) !== count($signals) || ! in_array($future, $tags, true)) {
            return $signals;
        }
        $others = array_values(array_filter(ModelData::FUTURES, fn (string $f): bool => $f !== $future));
        $other = $others[abs($year) % 2] ?? $others[0] ?? $future;
        $keep = [];
        foreach ($signals as $i => $s) {
            if ($tags[$i] === $future || $tags[$i] === $other) {
                $keep[] = $s;
            }
        }

        return $keep;
    }

    /**
     * RW-D45: what AI could do this year, and fees for the same work against 2027, in the future that is playing.
     *
     * @return array{entry: int, mid: int, fees: int}
     */
    public static function evidence(ModelData $data, string $future, int $year): array
    {
        $fx = $data->futures[$future][$year];
        $base = $data->futures[$future][2027];

        return ['entry' => (int) round(100 * (float) $fx['ai_entry_cap']), 'mid' => (int) round(100 * (float) $fx['ai_mid_cap']),
            'fees' => (int) round(100 * (float) $fx['price_index'] / max(1e-9, (float) $base['price_index']))];
    }

    /**
     * RW-D46: the board's answer on the offer: declined, for_now or accepted.
     *
     * @param  array<string, mixed>  $row  the team's 2034 figures
     */
    public static function board(array $row): string
    {
        $marks = (int) ((float) $row['trust'] >= self::BOARD_TRUST) + (int) ((float) $row['expert_bench'] >= self::BOARD_PIPELINE)
            + (int) ((float) $row['profit'] >= self::BOARD_PROFIT);
        if ($marks === 3) {
            return 'declined';
        }

        return (float) $row['profit'] > 0 && $marks >= 2 ? 'for_now' : 'accepted';
    }

    /**
     * RW-D47: led, close or far in each future, from the shortfall against the best team there.
     *
     * @param  array<string, float>  $shortfall
     * @return array<string, string>
     */
    public static function standing(array $shortfall): array
    {
        return array_map(fn (float $s): string => $s < self::LED ? 'led' : ($s <= self::CLOSE ? 'close' : 'far'), $shortfall);
    }

    /**
     * Whether the team's weakest overall result came in the future that happened.
     *
     * @param  array<string, array{overall: float}>  $futures
     */
    public static function weakestHappened(array $futures, string $happened): bool
    {
        $overall = array_map(fn (array $f): float => (float) $f['overall'], $futures);
        if ($overall === []) {
            return false;
        }

        return array_keys($overall, min($overall), true)[0] === $happened;
    }

    /**
     * The traffic-light class for one figure in the eight-year view, with the thresholds the page states.
     */
    public static function light(string $figure, float $value): string
    {
        return match ($figure) {
            'profit' => $value < 0 ? 'red' : ($value < 30_000_000 ? 'amber' : 'green'),
            'trust' => $value < 50 ? 'red' : ($value < 60 ? 'amber' : 'green'),
            'strain' => $value > 45 ? 'red' : ($value > 40 ? 'amber' : 'green'),
            'bench' => $value < 0.8 ? 'red' : ($value < 0.95 ? 'amber' : 'green'),
            'incidents' => $value >= 3 ? 'red' : ($value >= 1 ? 'amber' : 'green'),
            default => 'green',
        };
    }
}
