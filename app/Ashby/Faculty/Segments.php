<?php

namespace App\Ashby\Faculty;

use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\Readings;
use App\Ashby\Game\ReferenceTeams;
use App\Ashby\Game\Seats;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;

/**
 * RW-D57: ready-made class time at four points of the course, with the class's own figures from the engine's record.
 * Nothing here is written by AI. Faculty-only: a participant page never reads it.
 */
final class Segments
{
    public function __construct(
        private readonly ContentPack $content,
        private readonly PlayState $state,
        private readonly AshbyEngine $engine,
        private readonly Readings $readings,
    ) {}

    /** The point the class has reached: the last results it has closed, or the debrief once the last year is closed. */
    public static function current(Section $section): string
    {
        $closed = $section->closed_through;

        return match (true) {
            $closed >= $section->lastYear() => 'debrief',
            $closed >= 2031 => '2031',
            $closed >= 2029 => '2029',
            default => 'start',
        };
    }

    /**
     * The points an instructor may open: the current one and those before it.
     *
     * @return list<string>
     */
    public static function reached(Section $section): array
    {
        $now = array_search(self::current($section), Readings::POINTS, true);

        return array_slice(Readings::POINTS, 0, (int) $now + 1);
    }

    /**
     * The segment at a point, with its readings and the class's figures.
     *
     * @return array<string, mixed>
     */
    public function panel(Section $section, ?string $point = null): array
    {
        $reached = self::reached($section);
        $point = $point !== null && in_array($point, $reached, true) ? $point : self::current($section);
        $segment = [];
        foreach ((array) $this->content->file('teaching')['segments'] as $s) {
            if ($s['point'] === $point) {
                $segment = (array) $s;
            }
        }
        $ids = array_values(array_map('strval', (array) $segment['readings']));
        $usable = $this->readings->forSegment($section, $ids, $point);
        $keys = array_values(array_map('strval', (array) $segment['figures']));

        return [
            'point' => $point,
            'next' => $this->next($section, $point),
            'reached' => $reached,
            'segment' => $segment,
            'readings' => $usable,
            'held_back' => count($usable) < count($ids),
            'keys' => $keys,
            'figures' => $this->figures($section, $point, $keys),
        ];
    }

    /**
     * Walk 11 Dec item 14: between segments, the panel names the next one and when it opens.
     *
     * @return array{title: string, year: int}|null
     */
    private function next(Section $section, string $point): ?array
    {
        if ($point !== self::current($section)) {
            return null;
        }
        $after = ['start' => ['2029', 2029], '2029' => ['2031', 2031], '2031' => ['debrief', $section->lastYear()]][$point] ?? null;
        $since = $point === 'start' ? $section->years()[0] : (int) $point;
        if ($after === null || $section->closed_through < $since || $section->closed_through === 0) {
            return null;
        }
        if ($point !== 'start' && $section->closed_through <= (int) $point) {
            return null;
        }
        foreach ((array) $this->content->file('teaching')['segments'] as $s) {
            if ($s['point'] === $after[0]) {
                return ['title' => (string) $s['title'], 'year' => (int) $after[1]];
            }
        }

        return null;
    }

    /**
     * One row per team, plus the class's middle value and the reference teams' range, for the segment's figures.
     *
     * @param  list<string>  $keys
     * @return array{teams: list<array{name: string, values: array<string, float|null>}>, middle: array<string, float|null>, reference: array<string, array{0: float, 1: float}|null>}
     */
    public function figures(Section $section, string $point, array $keys): array
    {
        $teams = [];
        foreach ($section->teams()->where('rehearsal', false)->with('members')->orderBy('id')->get() as $team) {
            $values = $this->teamValues($team, $section, $point, $keys);
            if ($values !== null) {
                $teams[] = ['name' => $team->name, 'values' => $values];
            }
        }
        $middle = [];
        foreach ($keys as $k) {
            $col = array_values(array_filter(array_map(fn (array $t): ?float => $t['values'][$k], $teams), fn (?float $v): bool => $v !== null));
            sort($col);
            $n = count($col);
            $middle[$k] = $n === 0 ? null : ($n % 2 === 1 ? $col[intdiv($n, 2)] : ($col[$n / 2 - 1] + $col[$n / 2]) / 2);
        }

        return ['teams' => $teams, 'middle' => $middle, 'reference' => $this->reference($section, $point, $keys)];
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, float|null>|null
     */
    private function teamValues(Team $team, Section $section, string $point, array $keys): ?array
    {
        if ($point === 'start') {
            $seats = [];
            foreach ($team->members as $m) {
                $seats = [...$seats, ...Seats::held($m->pivot)];
            }
            $opened = TeamYear::query()->where('team_id', $team->id)->where('year', $section->years()[0])->exists();

            return ['seats' => (float) count(array_unique($seats)), 'opened' => $opened ? 1.0 : 0.0];
        }
        $year = $point === 'debrief' ? $section->lastYear() : (int) $point;
        if (! in_array($year, $this->state->confirmedYears($team), true)) {
            return null;
        }
        $row = $point === 'debrief' ? $this->state->rows($team, 2035)[count($this->state->rows($team, 2035)) - 1] : $this->state->shownRow($team, $year);
        $cards = [];
        foreach ($this->state->cardsByYear($team) as $y => $c) {
            if ($y <= $year) {
                $cards = $c;
            }
        }
        $judgment = in_array('judgment', $keys, true) ? $this->state->replay($team)['judgment'] : null;

        return $this->values($keys, $row, $cards, $judgment);
    }

    /**
     * @param  list<string>  $keys
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $cards
     * @return array<string, float|null>
     */
    private function values(array $keys, array $row, array $cards, ?float $judgment): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = match ($k) {
                'checking' => 100 * (float) $row['wall_ratio'],
                'incidents' => (float) $row['incidents'],
                'strain' => (float) $row['strain'],
                'alone' => (float) count(array_filter((array) ($cards['workflows'] ?? []), fn (mixed $w): bool => $w === 'alone')),
                'intake' => isset($cards['delivery_intake']) ? (float) $cards['delivery_intake'] : null,
                'stalled' => (float) $row['stalled'],
                'bench' => (float) $row['expert_bench'],
                'headcount' => (float) $row['headcount'],
                'profit' => (float) $row['profit'],
                'trust' => (float) $row['trust'],
                'judgment' => $judgment,
                default => null,
            };
        }

        return $out;
    }

    /**
     * The lowest and highest of the four reference teams in the class's future, for the same year.
     *
     * @param  list<string>  $keys
     * @return array<string, array{0: float, 1: float}|null>
     */
    private function reference(Section $section, string $point, array $keys): array
    {
        $out = array_fill_keys($keys, null);
        if ($point === 'start' || $section->future === null) {
            return $out;
        }
        $year = $point === 'debrief' ? $section->lastYear() : (int) $point;
        $through = $point === 'debrief' ? 2035 : PlayState::shownThrough($section, $year);
        foreach (ReferenceTeams::NAMES as $name) {
            $rows = $this->engine->play(ReferenceTeams::decisions($name), (string) $section->future, $through);
            $cards = ReferenceTeams::cards($name, $section->years())[$year] ?? [];
            $judgment = in_array('judgment', $keys, true) ? (float) $this->engine->judgment(ReferenceTeams::decisions($name))['judgment'] : null;
            foreach ($this->values($keys, $rows[count($rows) - 1], $cards, $judgment) as $k => $v) {
                if ($v === null) {
                    continue;
                }
                $out[$k] = $out[$k] === null ? [$v, $v] : [min($out[$k][0], $v), max($out[$k][1], $v)];
            }
        }

        return $out;
    }
}
