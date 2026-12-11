<?php

namespace App\Ashby\Faculty;

use App\Ashby\Admin\Calendar;
use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\Board as BoardState;
use App\Ashby\Help\Manual;
use App\Models\Enrolment;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the staff bar shows an instructor: the bell (F8, what needs you across your classes) and the search (F9,
 * pages, classes, people, teams and the manual). Participants never reach either, and a search never finds
 * another participant for anyone but staff.
 */
final class StaffBar
{
    /** The bell looks at this many of your classes, the newest first, so a long list of old classes stays quiet. */
    public const BELL_CLASSES = 5;

    /** The most hits one search returns. */
    public const MAX_HITS = 20;

    /** How far ahead the bell looks for a year about to open. */
    public const OPENS_WITHIN_DAYS = 7;

    /** How far ahead it looks for a year about to close. */
    public const CLOSES_WITHIN_HOURS = 24;

    public function __construct(private readonly ContentPack $content, private readonly BoardState $board, private readonly Manual $manual) {}

    /** @return Collection<int, Section> the classes this person runs, newest first */
    public function classes(User $user, ?int $limit = null): Collection
    {
        $query = Section::query()->current()->orderByDesc('id');
        if (! $user->isAdmin()) {
            $query->whereIn('id', $user->sections()->pluck('sections.id'));
        }
        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Things that need you, newest class first.
     *
     * @return list<array{text: string, href: string}>
     */
    public function bell(User $user, ?CarbonImmutable $now = null): array
    {
        if (! ($user->isFaculty() || $user->isAdmin())) {
            return [];
        }
        $now ??= CarbonImmutable::now();
        $w = (array) $this->content->file('faculty')['bar']['bell'];
        $items = [];
        foreach ($this->classes($user, self::BELL_CLASSES) as $section) {
            $base = '/faculty/'.$section->id;
            $year = $section->currentYear();
            $state = $this->board->state($section, $year);
            $entry = $section->calendar()->where('year', $year)->first();
            $vars = ['class' => $section->name, 'year' => $year];
            if ($state === 'open') {
                $teams = $section->teams()->pluck('id');
                $confirmed = TeamYear::query()->whereIn('team_id', $teams)->where('year', $year)->whereNotNull('confirmed_at')->count();
                $waiting = $teams->count() - $confirmed;
                if ($teams->count() > 0 && $waiting === 0) {
                    $items[] = ['text' => self::fill((string) $w['all_confirmed'], $vars), 'href' => "{$base}/{$year}"];
                } elseif ($waiting > 0) {
                    $items[] = ['text' => self::fill((string) $w['waiting'], $vars + ['n' => $waiting, 'of' => $teams->count()]), 'href' => "{$base}/{$year}"];
                }
                if ($entry?->closes_at !== null && $entry->closes_at > $now && $entry->closes_at <= $now->addHours(self::CLOSES_WITHIN_HOURS)) {
                    $items[] = ['text' => self::fill((string) $w['closes'], $vars + ['when' => $entry->closes_at->setTimezone($section->timezone)->format('D j M, g:i a T')]), 'href' => "{$base}/{$year}"];
                }
            } elseif ($state === 'not_open' && $entry?->opens_at !== null && $entry->opens_at > $now && $entry->opens_at <= $now->addDays(self::OPENS_WITHIN_DAYS)) {
                $items[] = ['text' => self::fill((string) $w['opens'], $vars + ['when' => Calendar::opensLabel($section, $year)]), 'href' => "{$base}/setup"];
            }
            $unmarked = TeamYear::query()->whereIn('team_id', $section->teams()->select('id'))->whereNotNull('confirmed_at')
                ->whereNotNull('paragraph')->where('paragraph', '!=', '')->whereNull('writing_score');
            $count = (clone $unmarked)->count();
            if ($count > 0) {
                $latest = (int) (clone $unmarked)->max('year');
                $items[] = ['text' => self::fill((string) ($count === 1 ? $w['unmarked_one'] : $w['unmarked']), $vars + ['n' => $count]), 'href' => "{$base}/after/{$latest}?tab=marks"];
            }
        }

        return $items;
    }

    /**
     * @return list<array{group: string, label: string, href: string}>
     */
    public function search(User $user, string $query, ?int $sectionId = null): array
    {
        $query = mb_strtolower(trim($query));
        if (mb_strlen($query) < 2 || ! ($user->isFaculty() || $user->isAdmin())) {
            return [];
        }
        $w = (array) $this->content->file('faculty')['bar']['search'];
        $nav = (array) $this->content->file('faculty')['nav'];
        $has = fn (string ...$parts): bool => str_contains(mb_strtolower(implode(' ', $parts)), $query);
        $hits = [];
        $classes = $this->classes($user);
        $current = $sectionId === null ? null : $classes->firstWhere('id', $sectionId);

        if ($current instanceof Section) {
            $pages = [['start', ''], ['setup', '/setup'], ['roster', '/roster'], ['run', '/'.$current->currentYear()], ['teach', '/teach'], ['after', '/after'], ['replay', '/replay']];
            foreach ($pages as [$key, $path]) {
                // RW-D62: the menu numbers its pages; a search result shows the name alone.
                $name = (string) preg_replace('/^\d+\.\s*/', '', (string) $nav[$key]);
                if ($has($name)) {
                    $hits[] = ['group' => (string) $w['pages'], 'label' => $name.' · '.$current->name, 'href' => '/faculty/'.$current->id.$path];
                }
            }
        }
        foreach ([['classes', '/faculty'], ['help', '/faculty/help']] as [$key, $href]) {
            if ($has((string) $nav[$key])) {
                $hits[] = ['group' => (string) $w['pages'], 'label' => (string) $nav[$key], 'href' => $href];
            }
        }
        if ($user->isAdmin() && $has((string) $nav['admin'])) {
            $hits[] = ['group' => (string) $w['pages'], 'label' => (string) $nav['admin'], 'href' => '/admin'];
        }

        foreach ($classes as $section) {
            if ($has($section->name)) {
                $hits[] = ['group' => (string) $w['classes'], 'label' => $section->name, 'href' => '/faculty/'.$section->id];
            }
        }

        // Staff may find people and teams in their own classes. A participant is never offered either.
        $ids = $classes->pluck('id')->all();
        foreach (Enrolment::query()->whereIn('section_id', $ids)->with(['user', 'section'])->get() as $enrolment) {
            if ($has($enrolment->user->name, $enrolment->user->email)) {
                $hits[] = ['group' => (string) $w['people'], 'label' => $enrolment->user->name.' · '.$enrolment->section->name, 'href' => '/faculty/'.$enrolment->section_id.'/roster'];
            }
        }
        foreach (Team::query()->whereIn('section_id', $ids)->where('rehearsal', false)->with('section')->get() as $team) {
            if ($has($team->name)) {
                $hits[] = ['group' => (string) $w['teams'], 'label' => $team->name.' · '.$team->section->name, 'href' => '/faculty/'.$team->section_id.'/roster'];
            }
        }

        if (mb_strlen($query) >= 3) {
            foreach ($this->manual->sections('instructor') as $section) {
                $text = $section['title'].' '.implode(' ', array_map(fn ($b): string => is_array($b) ? $b['title'].' '.implode(' ', $b['list']) : $b, $section['body']));
                if ($has($text)) {
                    $hits[] = ['group' => (string) $w['manual'], 'label' => $section['title'], 'href' => '/faculty/help#'.$section['id']];
                }
            }
            foreach ($this->manual->questions('instructor') as $i => $item) {
                if ($has($item['q'], $item['a'])) {
                    $hits[] = ['group' => (string) $w['manual'], 'label' => $item['q'], 'href' => '/faculty/help#faq-'.($i + 1)];
                }
            }
        }

        return array_slice($hits, 0, self::MAX_HITS);
    }

    /** @param  array<string, string|int>  $vars */
    private static function fill(string $text, array $vars): string
    {
        return (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => (string) ($vars[$m[1]] ?? $m[0]), $text);
    }
}
