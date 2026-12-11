<?php

namespace App\Ashby\Game;

use App\Models\Team;

/** The year's AI-written document, in the version this team's record makes true (item 21, RW-D41). */
final class Plans
{
    /**
     * The year's plan, in its version for a team that kept the work with people when the flaw needs AI drafts.
     *
     * @param  array<string, mixed>  $years
     * @return array<string, mixed>
     */
    public static function for(Team $team, int $year, array $years): array
    {
        $plan = (array) $years['plans'][(string) $year];
        $when = (array) ($years['no_ai']['when']['plans'] ?? []);
        if (isset($when[(string) $year]) && (Record::facts($team, $year)['kept:'.(string) $when[(string) $year]] ?? false)) {
            $v = (array) $years['no_ai']['plans'][(string) $year];
            foreach (['sound', 'title', 'claim', 'figure'] as $k) {
                if (array_key_exists($k, $v)) {
                    $plan[$k] = $v[$k];
                }
            }
            $plan['checks'] = array_map(function (array $c) use ($v): array {
                if (isset($v['checks'][$c['id']])) {
                    $c['found'] = $v['checks'][$c['id']];
                    unset($c['reveals']);
                }

                return $c;
            }, (array) $plan['checks']);
        }

        return $plan;
    }
}
