<?php

namespace App\Ashby\Admin;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Forecast;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\Seats;
use App\Models\Enrolment;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;

/**
 * The class's two spreadsheets: results by team and year, and the gradebook by participant. The gradebook's writing mark is
 * the average, over the paragraphs the instructor has graded, of each score plus its adjustment, added once and kept from 0 to 10.
 */
final class ResultsExport
{
    public function __construct(private readonly PlayState $state, private readonly ContentPack $content) {}

    /** @return list<list<string|int|float>> */
    public function results(Section $section): array
    {
        $rows = [['Team', 'Year', 'Decision year', 'Confirmed by', 'Meeting minutes', 'Plan checks', 'Revenue $M', 'Profit $M', 'People',
            'Trust', 'Strain', 'Errors reaching clients', 'Senior bench', 'Paragraph words', 'Events']];
        $seats = (array) $this->content->file('common')['seats'];
        foreach ($section->teams()->with('members')->orderBy('id')->get() as $team) {
            $years = TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->orderBy('year')->get()->keyBy('year');
            if ($years->isEmpty() || $section->future === null) {
                continue;
            }
            $latest = (int) $years->keys()->max();
            foreach ($this->state->rows($team, $latest === $section->lastYear() ? PlayState::LAST_YEAR : PlayState::shownThrough($section, $latest)) as $r) {
                $y = (int) $r['year'];
                $decision = PlayState::decisionFor($section->years(), $y);
                /** @var TeamYear|null $record */
                $record = $years->get($decision);
                $first = $y === $decision;
                $rows[] = [
                    $team->name, $y, $decision,
                    $first ? $this->seatOf($team, $record?->confirmed_by, $seats) : '',
                    $first ? (int) ($record->minutes_used ?? 0) : '',
                    $first ? count($record->checks ?? []) : '',
                    round((float) $r['revenue'] / 1e6, 2), round((float) $r['profit'] / 1e6, 2), round((float) $r['headcount'], 1),
                    round((float) $r['trust'], 1), round((float) $r['strain'], 1), round((float) $r['incidents'], 2), round((float) $r['expert_bench'], 3),
                    $first ? str_word_count((string) ($record->paragraph ?? '')) : '',
                    implode('; ', array_map(fn ($n): string => (string) $n, (array) $r['notes'])),
                ];
            }
        }

        return $rows;
    }

    /** @return list<list<string|int|float>> */
    public function gradebook(Section $section): array
    {
        $rows = [['Name', 'Email', 'Team', 'Seat', 'Access', 'Paid', 'Years confirmed', 'Paragraphs written', 'Paragraphs graded', 'Writing grade (0 to 10)', 'Overall in this future', 'Judgment (worst of three futures)', 'Largest shortfall (regret)', 'Forecast score (0 best, 2 worst)']];
        // RW-D69: each year's grade too, so the instructor can see the spread.
        foreach ($section->years() as $y) {
            $rows[0][] = "{$y} grade (0 to 10)";
        }
        $seats = (array) $this->content->file('common')['seats'];
        $replays = [];
        foreach ($section->enrolments()->with('user')->get()->sortBy(fn (Enrolment $e) => $e->user->name) as $enrolment) {
            $team = $enrolment->user->teams()->where('teams.section_id', $section->id)->first();
            $confirmed = $team === null ? [] : $this->state->confirmedYears($team);
            $replay = null;
            if ($team !== null && in_array($section->lastYear(), $confirmed, true) && $section->future !== null) {
                $replay = $replays[$team->id] ??= $this->state->replay($team);
            }
            $marks = $team === null ? collect() : TeamYear::query()->where('team_id', $team->id)->whereNotNull('writing_score')->get()->map(fn (TeamYear $y): ?float => $y->writingMark())->filter(fn ($m): bool => $m !== null);
            $held = $team === null ? [] : Seats::held($team->members()->where('users.id', $enrolment->user_id)->first()?->pivot);
            $rows[] = [
                $enrolment->user->name, $enrolment->user->email, $team->name ?? '', $held === [] ? '' : Seats::label($held, $seats, 'All four seats', ''), $enrolment->status,
                $enrolment->paid_at === null ? 'no' : 'yes', count($confirmed),
                $team === null ? 0 : TeamYear::query()->where('team_id', $team->id)->whereNotNull('paragraph')->where('paragraph', '!=', '')->count(),
                $marks->count(), $marks->isEmpty() ? '' : round((float) $marks->avg(), 1),
                $replay === null ? '' : round($replay['futures'][(string) $section->future]['overall'], 1),
                $replay === null ? '' : round($replay['judgment'], 1),
                $replay === null ? '' : round($replay['regret'], 1),
                $replay === null || $team === null ? '' : round((float) Forecast::score(TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->pluck('forecast', 'year')->all(), (string) $section->future)['score'], 2),
            ];
            $byYear = $team === null ? collect() : TeamYear::query()->where('team_id', $team->id)->get()->keyBy('year');
            foreach ($section->years() as $y) {
                $mark = $byYear->get($y)?->writingMark();
                $rows[count($rows) - 1][] = $mark ?? '';
            }
        }

        return $rows;
    }

    /**
     * Rows as CSV text. A cell that a spreadsheet would run as a formula is made plain text.
     *
     * @param  list<list<string|int|float>>  $rows
     */
    public static function csv(array $rows): string
    {
        $out = fopen('php://temp', 'r+');
        if ($out === false) {
            return '';
        }
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($cell) => is_string($cell) && $cell !== '' && in_array($cell[0], ['=', '+', '-', '@'], true) ? "'".$cell : $cell, $row), ',', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** @param  array<mixed>  $seats */
    private function seatOf(Team $team, ?int $userId, array $seats): string
    {
        $member = $team->members->firstWhere('id', $userId);
        if ($member === null) {
            return 'Closed by the instructor';
        }

        return Seats::confirmer(Seats::held($member->pivot), $seats, 'All four seats', 'No seat');
    }
}
