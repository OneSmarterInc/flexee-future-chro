<?php

namespace App\Ashby\Portal;

use App\Ashby\Ai\Ask;
use App\Models\Enrolment;
use App\Models\Section;
use App\Models\SectionYear;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * The figures at the top of the administrator's Classes page, as on the Marketing Strategy portal's dashboard:
 * totals, classes by stage, AI spend this month, what needs attention and what is coming in the next two weeks.
 */
final class AdminDashboard
{
    public function __construct(private readonly Ask $ask) {}

    /**
     * With an instructor, only the classes they teach (the instructor's dashboard, 16 Dec 2026).
     *
     * @return array{classes: int, people: int, teams: int, instructors: int, ai: float, stages: array{not_started: int, running: int, done: int}, attention: list<array{id: int, name: string, kind: string}>, coming: list<array{id: int, name: string, year: int, kind: string, at: string}>}
     */
    public function figures(?User $instructor = null): array
    {
        $sections = $instructor === null ? Section::query()->current()->get() : $instructor->sections()->current()->get();
        $stages = ['not_started' => 0, 'running' => 0, 'done' => 0];
        $attention = [];
        foreach ($sections as $s) {
            $stage = match (true) {
                $s->open_through < $s->years()[0] => 'not_started',
                $s->closed_through >= $s->lastYear() => 'done',
                default => 'running',
            };
            $stages[$stage]++;
            if ($s->owner() === null) {
                $attention[] = ['id' => $s->id, 'name' => $s->name, 'kind' => 'no_lead'];
            }
            if ($stage === 'not_started' && $s->future === null && ! $s->future_drawn) {
                $attention[] = ['id' => $s->id, 'name' => $s->name, 'kind' => 'no_future'];
            }
        }
        $now = CarbonImmutable::now();
        $soon = $now->addDays(14);
        $coming = [];
        $rows = SectionYear::query()->whereIn('section_id', $sections->pluck('id'))
            ->where(fn ($q) => $q->whereBetween('opens_at', [$now, $soon])->orWhereBetween('closes_at', [$now, $soon]))->get();
        foreach ($rows as $row) {
            $section = $sections->firstWhere('id', $row->section_id);
            if (! $section instanceof Section) {
                continue;
            }
            foreach (['opens' => $row->opens_at, 'closes' => $row->closes_at] as $kind => $at) {
                if ($at !== null && $at->between($now, $soon)) {
                    $coming[] = ['id' => $section->id, 'name' => $section->name, 'year' => $row->year, 'kind' => $kind, 'at' => $at->setTimezone($section->timezone)->format('D j M, g:i a T'), 'sort' => $at->getTimestamp()];
                }
            }
        }
        usort($coming, fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        return [
            'classes' => $sections->count(),
            'people' => Enrolment::query()->whereIn('section_id', $sections->pluck('id'))->count(),
            'teams' => Team::query()->whereIn('section_id', $sections->pluck('id'))->count(),
            'instructors' => User::query()->whereIn('role', [User::ROLE_FACULTY, User::ROLE_ADMIN])->count(),
            'ai' => round($this->ask->spentThisMonth(), 2),
            'stages' => $stages,
            'attention' => $attention,
            'coming' => array_map(fn (array $c): array => ['id' => $c['id'], 'name' => $c['name'], 'year' => $c['year'], 'kind' => $c['kind'], 'at' => $c['at']], array_slice($coming, 0, 6)),
        ];
    }
}
