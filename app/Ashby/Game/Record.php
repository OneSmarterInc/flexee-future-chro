<?php

namespace App\Ashby\Game;

use App\Models\Team;
use App\Models\TeamYear;

/**
 * What a team has done so far, as the yes-or-no facts the content chooses its words by (RW-D41). A text in the
 * content pack can be an object {"by": fact, "yes": text, "no": text}; resolve() swaps it for the version that
 * is true of this team, so a colleague never tells a team something its own record contradicts.
 */
final class Record
{
    /** The four kinds of client work. */
    public const CLIENT = ['audit_testing', 'tax_returns', 'advisory_research', 'client_reporting'];

    /** Walk 11 Dec item 17: a checking load at or above this share of senior checking time counts as checking a lot. */
    public const CHECKS_A_LOT = 0.25;

    /**
     * The facts for a team before the given year, read from every year it has confirmed.
     *
     * @return array<string, bool>
     */
    public static function facts(Team $team, int $year): array
    {
        $rows = TeamYear::query()->where('team_id', $team->id)->where('year', '<', $year)->whereNotNull('confirmed_at')->orderBy('year')->get();
        // Walk 11 Dec item 17: how much checking the team carried at the end of last year, from the engine's record.
        $wall = null;
        if ($rows->isNotEmpty() && $team->section->future !== null) {
            $ran = app(PlayState::class)->rows($team, $year - 1);
            $wall = $ran === [] ? null : (float) $ran[count($ran) - 1]['wall_ratio'];
        }

        return self::from(array_values($rows->map(fn (TeamYear $r): array => (array) ($r->cards ?? []))->all()), $wall);
    }

    /**
     * The facts from a list of confirmed cards, oldest first.
     *
     * @param  list<array<string, mixed>>  $years
     * @return array<string, bool>
     */
    public static function from(array $years, ?float $wall = null): array
    {
        $last = $years === [] ? [] : $years[count($years) - 1];
        $facts = [
            'told' => (bool) ($last['transparency'] ?? false),
            'shared' => (bool) ($last['share_gains'] ?? false),
            // Walk 12 Dec item 56: whether the board got the people and skills report last year.
            'reported' => (bool) ($last['board_report'] ?? false),
            'taught' => $years !== [] && collect($years)->every(fn (array $c): bool => (float) ($c['mentoring'] ?? 0) >= 5),
            'graduates' => $years !== [] && (float) ($years[0]['offers'] ?? Cards::USUAL_OFFERS) >= 200,
        ];
        $facts['kept_teaching'] = $facts['taught'] && $facts['graduates'];
        // Walk 11 Dec item 17: whether the team has made savings, carries a lot of checking, and has AI drafting client work.
        $facts['saved'] = collect($years)->contains(fn (array $c): bool => (float) ($c['lay_delivery'] ?? 0) > 0 || (float) ($c['lay_ops'] ?? 0) > 0
            || (isset($c['delivery_intake']) && (float) $c['delivery_intake'] < 90) || (float) ($c['ops_intake'] ?? 100) < 90)
            || ($years !== [] && (float) ($years[0]['offers'] ?? Cards::USUAL_OFFERS) < 0.9 * Cards::USUAL_OFFERS);
        $facts['checks'] = $wall !== null && $wall >= self::CHECKS_A_LOT;
        $facts['drafts:client'] = collect(self::CLIENT)->contains(fn (string $w): bool => in_array((string) (((array) ($last['workflows'] ?? []))[$w] ?? 'people'), ['draft_check', 'alone'], true));
        $facts['kept:any'] = self::kept($years, null);
        $facts['kept:client'] = self::kept($years, self::CLIENT);
        foreach (Cards::WORKFLOWS as $w) {
            $facts['kept:'.$w] = self::kept($years, [$w]);
        }

        return $facts;
    }

    /**
     * Whether the team kept the given kinds of work (all eight when null) with people in every year so far.
     *
     * @param  list<array<string, mixed>>  $years
     * @param  list<string>|null  $which
     */
    private static function kept(array $years, ?array $which): bool
    {
        if ($years === []) {
            return false;
        }
        foreach ($years as $cards) {
            foreach ((array) ($cards['workflows'] ?? []) as $key => $mode) {
                if (($which === null || in_array($key, $which, true)) && $mode !== 'people') {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * The content with every {"by", "yes", "no"} choice made for this team. A fact it doesn't know reads as no.
     *
     * @param  array<string, bool>  $facts
     */
    public static function resolve(mixed $node, array $facts): mixed
    {
        if (! is_array($node)) {
            return $node;
        }
        if (isset($node['by']) && is_string($node['by']) && array_key_exists('yes', $node) && array_key_exists('no', $node)) {
            return self::resolve(($facts[$node['by']] ?? false) ? $node['yes'] : $node['no'], $facts);
        }

        return array_map(fn (mixed $v): mixed => self::resolve($v, $facts), $node);
    }

    /**
     * Fills the firm's own figures into the words that carry them (walk 12 Dec item 59): {seniors} and {managers},
     * the senior associates and managers in client work at the end of the year before.
     *
     * @param  array<string, mixed>  $years
     * @return array<string, mixed>
     */
    public static function tokens(array $years, Team $team, int $year): array
    {
        if ($team->section->future === null) {
            return $years;
        }
        $rows = app(PlayState::class)->rows($team, $year - 1);
        if ($rows === []) {
            return $years;
        }
        $levels = array_values((array) ($rows[count($rows) - 1]['delivery_levels'] ?? []));
        $swap = ['{seniors}' => number_format(round((float) ($levels[1] ?? 0))), '{managers}' => number_format(round((float) ($levels[2] ?? 0)))];
        $walk = function (mixed $v) use (&$walk, $swap): mixed {
            return is_array($v) ? array_map($walk, $v) : (is_string($v) ? strtr($v, $swap) : $v);
        };

        $years['talk'] = $walk($years['talk'] ?? []);

        return $years;
    }
}
