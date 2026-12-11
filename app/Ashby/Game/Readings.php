<?php

namespace App\Ashby\Game;

use App\Ashby\Content\ContentPack;
use App\Models\Section;
use RuntimeException;

/**
 * RW-D56: real readings, shown before 2027 and at the debrief, never inside the years. The starter list lives in the
 * content pack; a class's own changes (hidden, added, order) live on the class.
 *
 * RW-D57: each reading has a "safe from" point. Until the replay, nothing marked for the debrief reaches a team or a
 * teaching segment, so no reading hints at the class's future.
 */
final class Readings
{
    public const LISTS = ['before', 'year', 'debrief', 'class'];

    /** The lists an instructor can add to; the year list is one reading a year from the content pack (RW-D63). */
    public const ADDABLE = ['before', 'debrief', 'class'];

    /** RW-D59: the Internet Archive's latest copy of a page. */
    public const ARCHIVE = 'https://web.archive.org/web/';

    /** The points of the course, in order. */
    public const POINTS = ['start', '2029', '2031', 'debrief'];

    public function __construct(private readonly ContentPack $content) {}

    /**
     * Every reading for the class, in its order, each with `hidden` and `added`.
     *
     * @return list<array{id: string, list: string, year: int|null, safe_from: string, title: string, source: string, when: string, why: string, url: string, summary: string, saved: string, hidden: bool, added: bool}>
     */
    public function forClass(Section $section): array
    {
        $own = self::own($section);
        $items = [];
        foreach ((array) $this->content->file('readings')['items'] as $item) {
            $items[] = self::item((array) $item, false);
        }
        foreach ($own['added'] as $item) {
            $items[] = self::item($item, true);
        }
        $order = $own['order'];
        usort($items, function (array $a, array $b) use ($order): int {
            $ia = array_search($a['id'], $order, true);
            $ib = array_search($b['id'], $order, true);

            return ($ia === false ? PHP_INT_MAX : $ia) <=> ($ib === false ? PHP_INT_MAX : $ib);
        });
        foreach ($items as &$item) {
            $item['hidden'] = in_array($item['id'], $own['hidden'], true);
        }

        return $items;
    }

    /**
     * What a team sees: the "before" list, and the debrief list once the replay is open. Hidden ones are left out.
     *
     * @return array{before: list<array<string, mixed>>, year: list<array<string, mixed>>, debrief: list<array<string, mixed>>}
     */
    public function forTeam(Section $section, bool $replayOpen, int $throughYear = 0): array
    {
        $before = [];
        $year = [];
        $debrief = [];
        foreach ($this->forClass($section) as $item) {
            if ($item['hidden']) {
                continue;
            }
            if ($item['list'] === 'before') {
                $before[] = $item;
            } elseif ($item['list'] === 'year' && (int) $item['year'] <= $throughYear) {
                // Up to the latest year the team has opened, so a slice class also gets the readings for the years it skips.
                $year[] = $item;
            } elseif ($item['list'] === 'debrief' && $replayOpen) {
                $debrief[] = $item;
            }
        }

        return ['before' => $before, 'year' => $year, 'debrief' => $debrief];
    }

    /**
     * RW-D63: the year's own reading, shown in its brief, unless the instructor hid it.
     *
     * @return array<string, mixed>|null
     */
    public function forYear(Section $section, int $year): ?array
    {
        foreach ($this->forClass($section) as $item) {
            if ($item['list'] === 'year' && $item['year'] === $year && ! $item['hidden']) {
                return $item;
            }
        }

        return null;
    }

    /**
     * The readings a teaching segment at $point may use, in the segment's order, leaving out any not yet safe.
     *
     * @param  list<string>  $ids
     * @return list<array<string, mixed>>
     */
    public function forSegment(Section $section, array $ids, string $point): array
    {
        $byId = [];
        foreach ($this->forClass($section) as $item) {
            $byId[$item['id']] = $item;
        }
        $out = [];
        foreach ($ids as $id) {
            if (isset($byId[$id]) && self::safeAt($byId[$id]['safe_from'], $point)) {
                $out[] = $byId[$id];
            }
        }

        return $out;
    }

    /** Whether a reading marked safe from $from may be used at $point. */
    public static function safeAt(string $from, string $point): bool
    {
        $f = array_search($from, self::POINTS, true);
        $p = array_search($point, self::POINTS, true);

        return $f !== false && $p !== false && $f <= $p;
    }

    /**
     * Apply one instructor change to the class's readings.
     *
     * @param  array<string, mixed>  $fields
     */
    public function change(Section $section, string $action, ?string $id, array $fields = []): void
    {
        $own = self::own($section);
        $ids = array_column($this->forClass($section), 'id');
        if ($action !== 'add' && ($id === null || ! in_array($id, $ids, true))) {
            throw new RuntimeException('no_reading');
        }
        switch ($action) {
            case 'hide':
                $own['hidden'] = array_values(array_unique([...$own['hidden'], (string) $id]));
                break;
            case 'show':
                $own['hidden'] = array_values(array_diff($own['hidden'], [(string) $id]));
                break;
            case 'up':
            case 'down':
                $pos = (int) array_search($id, $ids, true);
                $swap = $action === 'up' ? $pos - 1 : $pos + 1;
                if ($swap >= 0 && $swap < count($ids)) {
                    [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
                }
                $own['order'] = $ids;
                break;
            case 'remove':
                $own['added'] = array_values(array_filter($own['added'], fn (array $a): bool => $a['id'] !== $id));
                $own['order'] = array_values(array_diff($own['order'], [(string) $id]));
                $own['hidden'] = array_values(array_diff($own['hidden'], [(string) $id]));
                if (count($own['added']) === count(self::own($section)['added'])) {
                    throw new RuntimeException('no_reading');
                }
                break;
            case 'add':
                $n = 1;
                while (in_array('own-'.$n, $ids, true)) {
                    $n++;
                }
                $own['added'][] = [
                    'id' => 'own-'.$n, 'list' => (string) $fields['list'], 'safe_from' => $fields['list'] === 'debrief' ? 'debrief' : 'start',
                    'title' => (string) $fields['title'], 'source' => (string) $fields['source'], 'when' => (string) ($fields['when'] ?? ''),
                    'why' => (string) $fields['why'], 'url' => (string) $fields['url'],
                ];
                break;
            default:
                throw new RuntimeException('no_reading');
        }
        $section->update(['readings' => $own]);
    }

    /**
     * @return array{hidden: list<string>, added: list<array<string, mixed>>, order: list<string>}
     */
    private static function own(Section $section): array
    {
        $r = (array) ($section->readings ?? []);

        return [
            'hidden' => array_values(array_map('strval', (array) ($r['hidden'] ?? []))),
            'added' => array_values(array_map(fn (mixed $a): array => (array) $a, (array) ($r['added'] ?? []))),
            'order' => array_values(array_map('strval', (array) ($r['order'] ?? []))),
        ];
    }

    /**
     * @param  array<mixed>  $item
     * @return array{id: string, list: string, year: int|null, safe_from: string, title: string, source: string, when: string, why: string, url: string, summary: string, saved: string, hidden: bool, added: bool}
     */
    private static function item(array $item, bool $added): array
    {
        $url = (string) $item['url'];

        return [
            'id' => (string) $item['id'], 'list' => (string) $item['list'], 'year' => isset($item['year']) ? (int) $item['year'] : null, 'safe_from' => (string) ($item['safe_from'] ?? 'start'),
            'title' => (string) $item['title'], 'source' => (string) $item['source'], 'when' => (string) ($item['when'] ?? ''),
            'why' => (string) $item['why'], 'url' => $url, 'summary' => (string) ($item['summary'] ?? ''),
            // RW-D59: the Internet Archive's copy, for when the publisher's page moves.
            'saved' => self::ARCHIVE.$url, 'hidden' => false, 'added' => $added,
        ];
    }
}
