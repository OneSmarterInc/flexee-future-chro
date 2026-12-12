<?php

namespace App\Ashby\Game;

/**
 * The concern meter (RW-D42, RW-D51): six half dials, each with green, amber and red slices, the number and a
 * trend arrow. The colours use the same marks as the eight-year view in the replay (Ending::light), plus profit
 * against the year before and the checking load. Only figures the team already sees go in.
 */
final class Dials
{
    /**
     * Each dial: the range drawn, where amber and red begin, and whether lower is better.
     *
     * @var array<string, array{min: float, max: float, amber: float, red: float, low: bool}>
     */
    public const SPEC = [
        'profit' => ['min' => -30.0, 'max' => 30.0, 'amber' => 0.0, 'red' => -10.0, 'low' => false],
        'strain' => ['min' => 20.0, 'max' => 80.0, 'amber' => 40.0, 'red' => 45.0, 'low' => true],
        'trust' => ['min' => 20.0, 'max' => 100.0, 'amber' => 60.0, 'red' => 50.0, 'low' => false],
        'bench' => ['min' => 0.2, 'max' => 1.4, 'amber' => 0.95, 'red' => 0.8, 'low' => false],
        'checking' => ['min' => 0.0, 'max' => 150.0, 'amber' => 70.0, 'red' => 100.0, 'low' => true],
        'incidents' => ['min' => 0.0, 'max' => 10.0, 'amber' => 1.0, 'red' => 3.0, 'low' => true],
    ];

    /** The firm at the start of 2027, before any decision. */
    public const START = ['profit' => 98_000_000.0, 'trust' => 60.0, 'strain' => 30.0, 'bench' => 1.0, 'checking' => 0.0, 'incidents' => 0.0];

    /**
     * The six dials for a year's figures against the year before them. Profit is the change in $ million.
     *
     * @param  array<string, mixed>|null  $now  The figures shown, or null for the start of 2027.
     * @param  array<string, mixed>|null  $before  The figures a year earlier, or null when there are none.
     * @return list<array{key: string, value: float, known: bool, light: string, trend: string|null, angle: float, slices: list<array{0: float, 1: float, 2: string}>}>
     */
    public static function all(?array $now, ?array $before): array
    {
        $n = self::values($now ?? self::START, $now === null ? null : ($before ?? self::START));
        $b = $now === null || $before === null ? null : self::values($before, null);
        $dials = [];
        foreach (self::SPEC as $key => $s) {
            $v = (float) $n[$key];
            // Profit's dial is already a change, so its arrow says whether profit rose or fell.
            $was = $key === 'profit' ? ($n['profit_known'] ? 0.0 : null) : (isset($b[$key]) ? (float) $b[$key] : null);
            $dials[] = [
                'key' => $key,
                'value' => $v,
                'light' => $key === 'profit' && ! $n['profit_known'] ? 'none' : self::light($key, $v),
                'known' => $key !== 'profit' || (bool) $n['profit_known'],
                'trend' => $was === null ? null : (abs($v - $was) < self::step($key) ? 'flat' : ($v > $was ? 'up' : 'down')),
                'angle' => self::angle($key, $v),
                'slices' => self::slices($key),
            ];
        }

        return $dials;
    }

    /**
     * @param  array<string, mixed>  $f
     * @param  array<string, mixed>|null  $before
     * @return array<string, float|bool>
     */
    private static function values(array $f, ?array $before): array
    {
        return [
            'profit' => $before === null ? 0.0 : ((float) $f['profit'] - (float) $before['profit']) / 1e6,
            'profit_known' => $before !== null,
            'strain' => (float) $f['strain'],
            'trust' => (float) $f['trust'],
            'bench' => (float) $f['bench'],
            'checking' => 100 * (float) ($f['checking'] ?? 0),
            'incidents' => (float) $f['incidents'],
        ];
    }

    /** Item 32: whether a figure sits within a point of where its colour changes. */
    public static function near(string $key, float $v): bool
    {
        $s = self::SPEC[$key];

        return abs($v - $s['amber']) < 1 || abs($v - $s['red']) < 1;
    }

    /** The smallest move the arrow shows. */
    private static function step(string $key): float
    {
        return match ($key) {
            'bench' => 0.02,
            'incidents' => 0.1,
            default => 1.0,
        };
    }

    public static function light(string $key, float $v): string
    {
        $s = self::SPEC[$key];

        return $s['low']
            ? ($v > $s['red'] ? 'red' : ($v > $s['amber'] ? 'amber' : 'green'))
            : ($v < $s['red'] ? 'red' : ($v < $s['amber'] ? 'amber' : 'green'));
    }

    /** Where the needle points: 180 degrees at the low end of the range, 0 at the high end. */
    public static function angle(string $key, float $v): float
    {
        $s = self::SPEC[$key];
        $f = max(0.0, min(1.0, ($v - $s['min']) / ($s['max'] - $s['min'])));

        return 180.0 * (1 - $f);
    }

    /**
     * The three coloured slices, as angle ranges from the left end.
     *
     * @return list<array{0: float, 1: float, 2: string}>
     */
    private static function slices(string $key): array
    {
        $s = self::SPEC[$key];
        $a = self::angle($key, $s['amber']);
        $r = self::angle($key, $s['red']);

        return $s['low']
            ? [[180.0, $a, 'green'], [$a, $r, 'amber'], [$r, 0.0, 'red']]
            : [[180.0, $r, 'red'], [$r, $a, 'amber'], [$a, 0.0, 'green']];
    }
}
