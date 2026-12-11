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

    /**
     * The facts for a team before the given year, read from every year it has confirmed.
     *
     * @return array<string, bool>
     */
    public static function facts(Team $team, int $year): array
    {
        $rows = TeamYear::query()->where('team_id', $team->id)->where('year', '<', $year)->whereNotNull('confirmed_at')->orderBy('year')->get();

        return self::from(array_values($rows->map(fn (TeamYear $r): array => (array) ($r->cards ?? []))->all()));
    }

    /**
     * The facts from a list of confirmed cards, oldest first.
     *
     * @param  list<array<string, mixed>>  $years
     * @return array<string, bool>
     */
    public static function from(array $years): array
    {
        $last = $years === [] ? [] : $years[count($years) - 1];
        $facts = [
            'told' => (bool) ($last['transparency'] ?? false),
            'shared' => (bool) ($last['share_gains'] ?? false),
            'taught' => $years !== [] && collect($years)->every(fn (array $c): bool => (float) ($c['mentoring'] ?? 0) >= 5),
            'graduates' => $years !== [] && (float) ($years[0]['offers'] ?? Cards::USUAL_OFFERS) >= 200,
        ];
        $facts['kept_teaching'] = $facts['taught'] && $facts['graduates'];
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
}
