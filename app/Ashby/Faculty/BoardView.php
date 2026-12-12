<?php

namespace App\Ashby\Faculty;

use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\AshbyEngine;
use App\Ashby\Engine\ModelData;
use App\Ashby\Game\Decisions;
use App\Ashby\Game\Forecast;
use App\Ashby\Game\Plans;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\Record;
use App\Ashby\Game\ReferenceTeams;
use App\Ashby\Game\Seats;
use App\Models\Section;
use App\Models\TableMessage;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;

/**
 * What the board shows for one class and decision year: each team's row, the class-wide spread,
 * the threads coming back, and the replay once every team has confirmed its last year.
 */
final class BoardView
{
    public function __construct(
        private readonly PlayState $state,
        private readonly AshbyEngine $engine,
        private readonly ContentPack $content,
    ) {}

    /** @return list<array<string, mixed>> */
    public function teams(Section $section, int $year): array
    {
        $common = $this->content->file('common');
        $seats = (array) $common['seats'];
        $years = $this->content->file('years');
        $out = [];
        foreach ($section->teams()->with('members')->orderBy('id')->get() as $team) {
            /** @var TeamYear|null $row */
            $row = TeamYear::query()->where('team_id', $team->id)->where('year', $year)->first();
            $confirmedBy = null;
            $closedByStaff = false;
            if ($row?->confirmed_at !== null) {
                $member = $team->members->firstWhere('id', $row->confirmed_by);
                $closedByStaff = ! $member instanceof User;
                $confirmedBy = $member instanceof User ? Seats::confirmer(Seats::held($member->pivot), $seats, (string) $common['seats_all'], (string) $common['seats_none']) : null;
            }
            $figures = null;
            if ($row?->confirmed_at !== null) {
                $last = $this->state->shownRow($team, $year);
                $figures = ['profit' => $last['profit'], 'trust' => $last['trust'], 'strain' => $last['strain'], 'year' => $last['year']];
            }
            $out[] = [
                'id' => $team->id,
                'name' => $team->name,
                'members' => $team->members->map(fn (User $u): array => ['name' => $u->name, 'seat' => Seats::label(Seats::held($u->pivot), $seats, (string) $common['seats_all'], (string) $common['seats_none'])])->values()->all(),
                'status' => $row === null ? 'not_started' : ($row->confirmed_at === null ? 'at_table' : 'confirmed'),
                'confirmed_by' => $confirmedBy,
                'closed_by_staff' => $closedByStaff,
                'can_reopen' => $row?->confirmed_at !== null && (int) TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->max('year') === $year,
                'minutes' => $row->minutes_used ?? 0,
                'checks' => count($row->checks ?? []),
                'cards' => $row?->cards,
                'forecast' => $row?->forecast,
                'moment' => $row?->moment,
                'paragraph' => $row?->paragraph,
                'feedback' => $row?->feedback,
                'feedback_note' => $row?->feedback_note,
                'writing' => [
                    'score' => $row?->writing_score, 'adjustment' => $row->writing_adjustment ?? 0, 'note' => $row?->writing_note,
                    'mark' => $row?->writingMark(), 'draft' => $row?->writing_draft, 'draft_note' => $row?->writing_draft_note,
                    'saved_at' => $row?->updated_at?->setTimezone($section->timezone)->format('j M'),
                ],
                'ai_notes' => TableMessage::query()->where('team_id', $team->id)->where('year', $year)->whereNotNull('dropped_reason')->orderBy('id')->get()
                    ->map(fn (TableMessage $m): array => ['person' => $m->person, 'question' => $m->question, 'note' => (string) $m->dropped_reason])->values()->all(),
                'figures' => $figures,
                'threads' => $this->threads($team, $year),
                'found' => $this->found($team, $row, $year, $years),
            ];
        }

        return $out;
    }

    /**
     * What a team drew out of the year (RW-D38): the held-back facts it got colleagues to tell, the checks it ran on
     * the AI-written document and whether one of them found the flaw, and whether it answered the colleague's request.
     *
     * @param  array<string, mixed>  $years
     * @return array{choice: string|null, facts: list<array{person: string, says: string}>, facts_total: int, checks: list<string>, checks_total: int, flaw: string, answered: bool, who: string}|null
     */
    private function found(Team $team, ?TeamYear $row, int $year, array $years): ?array
    {
        if ($row === null || ! isset($years['talk'][(string) $year])) {
            return null;
        }
        $resolved = Record::tokens((array) Record::resolve($years, Record::facts($team, $year)), $team, $year);
        $revealed = (array) ($row->revealed ?? []);
        $facts = [];
        $total = 0;
        foreach ((array) $resolved['talk'][(string) $year] as $key => $person) {
            foreach ((array) ($person['holds_back'] ?? []) as $held) {
                $total++;
                if (in_array($held['id'], $revealed, true)) {
                    $facts[] = ['person' => (string) $resolved['people'][$key]['name'], 'says' => (string) $held['says']];
                }
            }
        }
        $plan = isset($resolved['plans'][(string) $year]) ? Plans::for($team, $year, $resolved) : [];
        $run = (array) ($row->checks ?? []);
        $checks = [];
        $flaw = 'sound';
        if ($plan !== []) {
            $found = false;
            foreach ((array) $plan['checks'] as $c) {
                if (in_array($c['id'], $run, true)) {
                    $checks[] = (string) $c['label'];
                    $found = $found || ! empty($c['reveals']);
                }
            }
            // Item 45: drawing out the matching fact finds the flaw too.
            $found = $found || array_intersect(array_map('strval', (array) ($plan['flaw_facts'] ?? [])), $revealed) !== [];
            $flaw = ! empty($plan['sound']) ? 'sound' : ($found ? 'found' : 'missed');
        }
        $moment = (array) ($resolved['moments'][(string) $year] ?? []);
        // Walk 11 Dec item 13: a team that set the number or the choice but wrote nothing has still answered.
        $cards = (array) ($row->cards ?? []);
        $choice = null;
        if (isset($moment['sets']) && isset($cards[(string) $moment['sets']])) {
            foreach ((array) ($moment['choices'] ?? []) as [$value, $label]) {
                if ($value === $cards[(string) $moment['sets']]) {
                    $choice = (string) $label;
                }
            }
        } elseif ($year === $team->section->years()[0] && isset($cards['offers']) && trim((string) $row->moment) === '' && $row->confirmed_at !== null) {
            $choice = (string) round((float) $cards['offers']);
        }

        return [
            // Item 44: the choice shows whether or not the team wrote a message.
            'choice' => $choice,
            'facts' => $facts, 'facts_total' => $total, 'checks' => $checks, 'checks_total' => count((array) ($plan['checks'] ?? [])),
            'flaw' => $flaw, 'answered' => trim((string) $row->moment) !== '', 'who' => (string) preg_replace('/,.*$/', '', (string) ($moment['who'] ?? '')),
        ];
    }

    /**
     * The spread of choices among teams that have confirmed the year.
     *
     * @param  list<array<string, mixed>>  $teams
     * @return array{confirmed: int, intake: list<array{name: string, value: int}>, modes: array<string, int>, alone: int, checked: int, ruth: array<string, int>}
     */
    public function panel(array $teams, int $year): array
    {
        $intake = [];
        $modes = ['people' => 0, 'assist' => 0, 'draft_check' => 0, 'alone' => 0];
        $alone = 0;
        $checked = 0;
        $confirmed = 0;
        $ruth = [];
        $odds = array_fill_keys(ModelData::FUTURES, 0.0);
        foreach ($teams as $team) {
            if ($team['status'] !== 'confirmed' || ! is_array($team['cards'])) {
                continue;
            }
            $confirmed++;
            foreach (ModelData::FUTURES as $f) {
                $odds[$f] += is_array($team['forecast'] ?? null) ? (float) $team['forecast'][$f] : 100 / 3;
            }
            $cards = $team['cards'];
            $intake[] = ['name' => (string) $team['name'], 'value' => (int) round($year === 2027 ? (float) $cards['offers'] / 2.3 : (float) $cards['delivery_intake'])];
            $any = false;
            foreach ((array) $cards['workflows'] as $mode) {
                $modes[(string) $mode] = ($modes[(string) $mode] ?? 0) + 1;
                $any = $any || $mode === 'alone';
            }
            $alone += $any ? 1 : 0;
            $checked += $team['checks'] > 0 ? 1 : 0;
            if ($year === 2032) {
                $terms = (string) ($cards['ruth'] ?? 'go');
                $ruth[$terms] = ($ruth[$terms] ?? 0) + 1;
            }
        }
        usort($intake, fn (array $a, array $b): int => [$a['value'], $a['name']] <=> [$b['value'], $b['name']]);

        return ['confirmed' => $confirmed, 'intake' => $intake, 'modes' => $modes, 'alone' => $alone, 'checked' => $checked, 'ruth' => $ruth,
            'odds' => $confirmed === 0 ? [] : array_map(fn (float $v): int => (int) round($v / $confirmed), $odds)];
    }

    /**
     * The threads that have started by this year, with the team's choice and, once the engine has run it, what came back.
     *
     * @return list<array{id: string, from: int, returns: int, value: string, seen: string|null}>
     */
    public function threads(Team $team, int $year): array
    {
        $words = $this->content->file('faculty')['threads'];
        $v = $words['values'];
        $cards = [];
        foreach (TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->get() as $row) {
            $cards[$row->year] = $row->cards ?? [];
        }
        if ($cards === []) {
            return [];
        }
        $latest = max(array_keys($cards));
        $through = $latest === $team->section->lastYear() ? PlayState::LAST_YEAR : PlayState::shownThrough($team->section, $latest);
        $rows = [];
        foreach ($this->state->rows($team, $through) as $r) {
            $rows[(int) $r['year']] = $r;
        }
        $checks2027 = count(TeamYear::query()->where('team_id', $team->id)->where('year', 2027)->value('checks') ?? []);
        $held = fn (int $upTo): array => $cards[max(array_filter(array_keys($cards), fn (int $y): bool => $y <= $upTo) ?: [2027])] ?? [];
        $fill = fn (string $text, array $vars): string => (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => (string) ($vars[$m[1]] ?? $m[0]), $text);
        $note = function (int $y, string $starts) use ($rows): ?int {
            foreach ((array) ($rows[$y]['notes'] ?? []) as $n) {
                if (str_starts_with((string) $n, $starts) && preg_match('/(\d+)/', (string) $n, $m) === 1) {
                    return (int) $m[1];
                }
            }

            return null;
        };

        $out = [];
        foreach ($words['list'] as $thread) {
            $from = (int) $thread['from'];
            if ($from > $year || ! isset($cards[$from])) {
                continue;
            }
            $c = $held($from);
            $returns = (int) $thread['returns'];
            $r = $rows[$returns] ?? null;
            [$value, $seen] = match ($thread['id']) {
                'offers' => [$fill($v['offers'], ['offers' => (int) round((float) ($cards[2027]['offers'] ?? 230))]),
                    $r ? $fill($v['offers_seen'], ['seniors' => (int) round((float) $r['delivery_levels'][1])]) : null],
                'plan' => [$checks2027 > 0 ? $fill($v['plan_checked'], ['count' => $checks2027]) : $v['plan_taken'],
                    $r ? $fill($v['plan_seen'], ['strain' => (int) round((float) $r['strain'])]) : null],
                'outage' => [$fill($v['outage'], ['oversight' => $v['oversight'][(string) $c['oversight']] ?? '', 'alone' => count(array_filter((array) $c['workflows'], fn ($m) => $m === 'alone'))]),
                    $r ? $fill($v['outage_seen'], ['amount' => $note($returns, 'Outage') ?? 0]) : null],
                'trust' => [$c['transparency'] ? $v['trust_yes'] : $v['trust_no'],
                    $r ? $fill($v['trust_seen'], ['trust' => (int) round((float) $r['trust'])]) : null],
                'knowledge' => [$fill($v['knowledge'], ['where' => $v['where'][(string) $c['knowledge']] ?? '']),
                    $r ? (($n = $note($returns, 'Vendor')) !== null ? $fill($v['knowledge_seen'], ['amount' => $n]) : $v['knowledge_none']) : null],
                'wall' => [$fill($v['wall'], ['drafts' => count(array_filter((array) $c['workflows'], fn ($m) => $m === 'draft_check')), 'checking' => $c['checking'] ? $v['yes'] : $v['no']]),
                    $r ? $fill($v['wall_seen'], ['pct' => (int) round(100 * (float) $r['wall_ratio'])]) : null],
                default => ['', null],
            };
            $out[] = ['id' => (string) $thread['id'], 'from' => $from, 'returns' => $returns, 'value' => $value, 'seen' => $seen];
        }

        return $out;
    }

    /**
     * Every team's replay once all have confirmed the last year, with the reference teams for comparison.
     *
     * @return array{teams: list<array<string, mixed>>, reference: array<string, float>}|null
     */
    public function replay(Section $section): ?array
    {
        $teams = $section->teams()->orderBy('id')->get();
        if ($teams->isEmpty()) {
            return null;
        }
        $out = [];
        foreach ($teams as $team) {
            if (! in_array($section->lastYear(), $this->state->confirmedYears($team), true)) {
                return null;
            }
            $replay = $this->state->replay($team);
            $decisions = [];
            $odds = [];
            foreach (TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->orderBy('year')->get() as $row) {
                $decisions[$row->year] = Decisions::lines((array) $row->cards, $this->content->file('cards'), (array) $this->content->file('replay')['decisions'], $row->year);
                $odds[$row->year] = $row->forecast;
            }
            $forecast = Forecast::score($odds, (string) $section->future)['score'];
            $out[] = ['id' => $team->id, 'name' => $team->name, 'futures' => array_map(fn (array $f): float => $f['overall'], $replay['futures']), 'judgment' => $replay['judgment'], 'regret' => $replay['regret'], 'forecast' => $forecast, 'decisions' => $decisions];
        }
        $reference = [];
        foreach (ReferenceTeams::NAMES as $name) {
            $reference[$name] = $this->engine->judgment(ReferenceTeams::decisions($name))['judgment'];
        }

        return ['teams' => $out, 'reference' => $reference];
    }
}
