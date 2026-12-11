<?php

namespace App\Ashby\Game;

use App\Ashby\Engine\AshbyEngine;

/**
 * "Why profit moved" on Results (items 58 and 90, RW-D55). Two parts: where the money moved (fees and four kinds of
 * cost against the year before, which add up to the change exactly), and what each card the team changed this year
 * did to profit, found by undoing that change alone and playing the record again.
 */
final class ProfitWhy
{
    /** Cards that never reach the engine, or that the engine reads only in another card's place. */
    private const SKIP = ['odds'];

    /** A choice that moved profit by less than this is left off the list (it still counts in the total). */
    public const SHOWN_FROM = 100_000.0;

    /**
     * Fees and the four kinds of cost, each as what it did to profit against the year before.
     *
     * @param  array<string, mixed>  $now
     * @param  array<string, mixed>  $before
     * @return array<string, float>
     */
    public static function money(array $now, array $before): array
    {
        $d = fn (string $k): float => (float) $now[$k] - (float) $before[$k];

        return [
            'fees' => $d('revenue'),
            'people' => -$d('cost_people'),
            'ai' => -$d('ai_cost'),
            'errors' => -$d('cost_errors'),
            'other' => -$d('cost_other'),
        ];
    }

    /**
     * What each card changed in the decision year did to profit in the last year shown.
     *
     * @param  array<int, array<string, mixed>>  $cardsByYear  The team's confirmed cards, by year, oldest first.
     * @return array{changes: list<array{key: string, item: string|null, value: mixed, effect: float}>, total: float, rest: float}
     */
    public static function choices(AshbyEngine $engine, array $cardsByYear, string $future, int $year, int $through, float $profitBefore): array
    {
        $actual = self::profit($engine, $cardsByYear, $future, $through);
        $prior = $cardsByYear[$year - 1] ?? Cards::defaults();
        $now = array_merge(Cards::defaults(), $cardsByYear[$year]);
        $prior = array_merge(Cards::defaults(), $prior);
        $changes = [];
        foreach ($now as $key => $value) {
            if (in_array($key, self::SKIP, true)) {
                continue;
            }
            if ($key === 'workflows') {
                foreach (Cards::WORKFLOWS as $w) {
                    $mine = (string) ($value[$w] ?? 'people');
                    $was = (string) ($prior['workflows'][$w] ?? 'people');
                    if ($mine !== $was) {
                        $undo = $cardsByYear;
                        $undo[$year]['workflows'][$w] = $was;
                        $changes[] = ['key' => 'workflow', 'item' => $w, 'value' => $mine, 'effect' => $actual - self::profit($engine, $undo, $future, $through)];
                    }
                }

                continue;
            }
            if (self::same($value, $prior[$key] ?? null)) {
                continue;
            }
            $undo = $cardsByYear;
            $undo[$year][$key] = $prior[$key] ?? null;
            $changes[] = ['key' => $key, 'item' => null, 'value' => $value, 'effect' => $actual - self::profit($engine, $undo, $future, $through)];
        }
        usort($changes, fn (array $a, array $b): int => abs($b['effect']) <=> abs($a['effect']));
        $held = $cardsByYear;
        $held[$year] = $prior;
        $total = $actual - self::profit($engine, $held, $future, $through);

        return ['changes' => $changes, 'total' => $total, 'rest' => $actual - $profitBefore - $total];
    }

    /**
     * Walk 11 Dec item 29: a short reason after a choice that costs money but shows a gain.
     *
     * @param  array<string, mixed>  $change
     * @param  array<string, mixed>  $reasons
     */
    public static function reason(array $change, array $reasons): ?string
    {
        if ((float) $change['effect'] <= 0) {
            return null;
        }
        $key = (string) $change['key'];
        $on = $change['value'] === true || $change['value'] === 1 || $change['value'] === '1' || ($key === 'planning' && $change['value'] === 'joint');
        $reason = $reasons[$key === 'planning' ? 'planning_joint' : $key] ?? null;

        return $on && is_string($reason) ? $reason : null;
    }

    /**
     * The plain line for one change, from the content pack's words.
     *
     * @param  array{key: string, item: string|null, value: mixed, effect: float}  $change
     * @param  array<string, string>  $labels  The `why.labels` words.
     * @param  array<string, mixed>  $cards  The cards content file.
     * @param  array<string, mixed>  $years  The years content file.
     */
    public static function label(array $change, array $labels, array $cards, array $years): string
    {
        $pick = function (array $options, mixed $value): string {
            foreach ($options as $o) {
                if ((string) $o[0] === (string) $value || (is_numeric($o[0]) && is_numeric($value) && (float) $o[0] === (float) $value)) {
                    return (string) $o[1];
                }
            }

            return (string) $value;
        };
        // Lower the first letter only, and not in a word like "AI".
        $low = fn (string $x): string => preg_match('/^\p{Lu}\p{Ll}/u', $x) === 1 ? mb_strtolower(mb_substr($x, 0, 1)).mb_substr($x, 1) : $x;
        $key = $change['key'];
        $v = $change['value'];
        $value = match ($key) {
            'workflow' => $low($pick((array) $cards['governance']['modes'], $v)),
            'oversight' => $low($pick((array) $cards['governance']['oversight'], $v)),
            'mentoring' => $low($pick((array) $cards['learning']['mentoring'], $v)),
            'knowledge' => $low($pick((array) $cards['learning']['knowledge'], $v)),
            'lateral' => $low($pick((array) $cards['talent']['lateral'], $v)),
            'promotion' => $low($pick((array) $cards['talent']['promotion'], $v)),
            'planning' => (string) ($cards['chro']['planning_names'][(string) $v] ?? $v),
            'ruth', 'sofia', 'discount' => $low($pick(self::momentChoices($years, $key), $v)),
            default => is_bool($v) ? '' : (string) (is_numeric($v) ? round((float) $v) : $v),
        };
        $template = is_bool($v) || in_array($key, ['checking', 'transparency', 'share_gains', 'board_report', 'ai_check'], true)
            ? (string) ($labels[$key.((bool) $v ? '_on' : '_off')] ?? $key)
            : (string) ($labels[$key] ?? $key);
        $work = '';
        if ($change['item'] !== null) {
            foreach ((array) $cards['governance']['workflows'] as $w) {
                if ($w[0] === $change['item']) {
                    $work = (string) $w[1];
                }
            }
        }

        return strtr($template, ['{value}' => $value, '{work}' => $work]);
    }

    /**
     * @param  array<string, mixed>  $years
     * @return list<array<int, mixed>>
     */
    private static function momentChoices(array $years, string $sets): array
    {
        foreach ((array) $years['moments'] as $m) {
            if (($m['sets'] ?? null) === $sets) {
                return array_values(array_map(fn (mixed $c): array => (array) $c, (array) ($m['choices'] ?? [])));
            }
        }

        return [];
    }

    /** @param  array<int, array<string, mixed>>  $cardsByYear */
    private static function profit(AshbyEngine $engine, array $cardsByYear, string $future, int $through): float
    {
        $decisions = [];
        foreach ($cardsByYear as $y => $cards) {
            $decisions[(string) $y] = Cards::toEngine($cards, $y);
        }
        $rows = $engine->play($decisions, $future, $through);

        return (float) $rows[count($rows) - 1]['profit'];
    }

    private static function same(mixed $a, mixed $b): bool
    {
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 1e-9;
        }

        return $a === $b || (is_bool($a) || is_bool($b) ? (bool) $a === (bool) $b : (string) json_encode($a) === (string) json_encode($b));
    }
}
