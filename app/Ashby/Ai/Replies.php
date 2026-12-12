<?php

namespace App\Ashby\Ai;

use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\ModelData;
use App\Ashby\Faculty\BoardView;
use App\Ashby\Game\Decisions;
use App\Ashby\Game\Ending;
use App\Ashby\Game\Forecast;
use App\Ashby\Game\Plans;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\ProfitWhy;
use App\Ashby\Game\Record;
use App\Models\Section;
use App\Models\SectionYear;
use App\Models\Team;
use App\Models\TeamYear;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * The AI texts besides the table: Daniel's reply to a team's paragraph (AI3), a draft mark for it (F10), the class reading for a
 * closed year (AI4), and the debrief note after the replay (AI5). Each is checked by Writer before it is kept.
 */
final class Replies
{
    public function __construct(
        private readonly Writer $writer,
        private readonly ContentPack $content,
        private readonly PlayState $state,
        private readonly BoardView $board,
    ) {}

    public const WRITING = 'Writing';

    /** Whether a reply is being written now. A claim older than three minutes, or one with no time, is stale. */
    public static function writing(?string $note): bool
    {
        if ($note === null || ! str_starts_with($note, self::WRITING)) {
            return false;
        }
        $at = trim(substr($note, strlen(self::WRITING)));
        if ($at === '') {
            return false;
        }
        try {
            return Carbon::parse($at)->gt(now()->subMinutes(3));
        } catch (Throwable) {
            return false;
        }
    }

    /** Daniel's reply to the paragraph. One kept reply per team per year; a dropped or stale one can be asked again. */
    public function paragraph(Team $team, TeamYear $row): TeamYear
    {
        if (! $this->writer->on($team->section, 'paragraph')) {
            throw new RuntimeException('ai_off');
        }
        $paragraph = trim((string) $row->paragraph);
        if ($paragraph === '' || $row->confirmed_at === null) {
            throw new RuntimeException('no_paragraph');
        }
        $claimed = DB::transaction(function () use ($row): bool {
            $locked = TeamYear::query()->lockForUpdate()->findOrFail($row->id);
            // A reply that was dropped doesn't use up the team's turn (walk of 9-10 Dec, item 70); one being written does.
            // A claim left behind by a request that died mid-write goes stale after a few minutes (item 72).
            if ($locked->feedback !== null || self::writing($locked->feedback_note)) {
                return false;
            }
            $locked->update(['feedback_note' => self::WRITING.' '.now()->toIso8601String()]);

            return true;
        });
        if (! $claimed) {
            throw new RuntimeException('already');
        }
        $spec = (array) $this->content->file('ai')['paragraph'];
        $handover = $row->year === $team->section->lastYear() && $team->section->length === 'full';
        if ($handover) {
            $spec['system'] = (string) $this->content->file('ai')['paragraph_2034'];
            $spec['words_max'] = 150;
        }
        // Last year's row too, so Daniel can confirm what rose or fell (item 98).
        $rows = array_values(array_filter($this->state->rows($team, PlayState::shownThrough($team->section, $row->year)), fn (array $r): bool => $r['year'] >= $row->year - 1));
        $system = Writer::fill((string) $spec['system'], [
            'year' => $row->year,
            'decisions' => $this->decisions($row),
            'figures' => implode("\n", array_map(fn (array $r): string => Writer::figures($r), $rows)),
            'seen' => $this->seen($team, $row->year, $rows),
            'learned' => str_contains((string) $spec['system'], '{learned}') ? $this->learned($team) : '',
        ]);
        try {
            $result = $this->writer->write($system, [['role' => 'user', 'content' => $paragraph]], (int) $spec['max_tokens'], [], [$paragraph], (int) $spec['words_min'], (int) $spec['words_max'],
                extra: $handover ? fn (string $text): ?string => self::doubtsTheTeam($text) : null);
        } catch (Throwable $e) {
            $row->update(['feedback_note' => 'The reply could not be written: '.mb_substr($e->getMessage(), 0, 150)]);
            throw $e;
        }
        $row->update(['feedback' => $result['text'], 'feedback_note' => $result['note']]);

        return $row;
    }

    /**
     * Walk 12 Dec item 61: Daniel's handover reply may not say "the record" or treat what the team heard and found as
     * unsupported, because those facts are given to him as real. Returns the reason to drop the reply, or null.
     */
    public static function doubtsTheTeam(string $text): ?string
    {
        if (preg_match('/\bthe record\b/i', $text)) {
            return 'The reply said "the record".';
        }
        if (preg_match("/\b(unsupported|not supported|isn't supported|no evidence|not in (?:my|the) notes|isn't in (?:my|the) notes|nothing in (?:my|the) notes|can't confirm|cannot confirm|can't verify|cannot verify)\b/i", $text)) {
            return 'The reply doubted something the team drew out or found.';
        }

        return null;
    }

    /**
     * A draft mark for a team's paragraph (F10). It is a draft: the instructor sees it beside the form and decides.
     * Written for the instructor alone, so it may say class and team; a draft that fails is dropped with its reason.
     */
    public function markDraft(Team $team, TeamYear $row): TeamYear
    {
        if (! $this->writer->on($team->section, 'marking')) {
            throw new RuntimeException('ai_off');
        }
        $paragraph = trim((string) $row->paragraph);
        if ($paragraph === '' || $row->confirmed_at === null) {
            throw new RuntimeException('no_paragraph');
        }
        $spec = (array) $this->content->file('ai')['marking'];
        // Last year's row too, so Daniel can confirm what rose or fell (item 98).
        $rows = array_values(array_filter($this->state->rows($team, PlayState::shownThrough($team->section, $row->year)), fn (array $r): bool => $r['year'] >= $row->year - 1));
        $system = Writer::fill((string) $spec['system'], [
            'year' => $row->year,
            'decisions' => $this->decisions($row),
            'figures' => implode("\n", array_map(fn (array $r): string => Writer::figures($r), $rows)),
            'seen' => $this->seen($team, $row->year, $rows),
        ]);
        // RW-D69: four parts with a reason each, and feedback the team reads, so the whole text passes the participant word list.
        $result = $this->writer->write(
            $system, [['role' => 'user', 'content' => $paragraph]], (int) $spec['max_tokens'], [], [$paragraph],
            (int) $spec['words_min'], (int) $spec['words_max'], null, noAdvice: false,
            extra: fn (string $text): ?string => self::gradeDraft($text) === null ? 'The draft did not give the four parts and the feedback in the expected form.' : null,
        );
        $row->update(['writing_draft' => $result['text'] === null ? null : self::gradeDraft($result['text']), 'writing_draft_note' => $result['note']]);

        return $row;
    }

    /** The four rubric parts, in order, as the draft labels them. */
    public const GRADE_PARTS = ['Evidence', 'Trade-off', 'Belief', 'Change of mind'];

    /**
     * The draft's four part scores (0 to 2.5 in steps of 0.5) with a reason each, their total and the feedback, or null
     * when the text isn't in that form.
     *
     * @return array{parts: list<array{score: float, reason: string}>, total: float, feedback: string}|null
     */
    public static function gradeDraft(string $text): ?array
    {
        $parts = [];
        foreach (self::GRADE_PARTS as $label) {
            if (preg_match('/^\s*'.preg_quote($label, '/').'\s*:\s*(\d(?:\.\d)?)\s*\|\s*(.+)$/mi', $text, $m) !== 1) {
                return null;
            }
            $score = (float) $m[1];
            if ($score < 0 || $score > 2.5 || fmod($score * 2, 1.0) !== 0.0) {
                return null;
            }
            $parts[] = ['score' => $score, 'reason' => trim($m[2])];
        }
        if (preg_match('/^\s*Feedback\s*:\s*(.+)\z/msi', $text, $f) !== 1 || trim($f[1]) === '') {
            return null;
        }

        return ['parts' => $parts, 'total' => array_sum(array_column($parts, 'score')), 'feedback' => trim($f[1])];
    }

    /** The class reading for a year every team has confirmed. The instructor can ask again. */
    public function reading(Section $section, int $year): SectionYear
    {
        if (! $this->writer->on($section, 'reading')) {
            throw new RuntimeException('ai_off');
        }
        $teams = $this->board->teams($section, $year);
        if ($teams === [] || array_filter($teams, fn (array $t): bool => $t['status'] !== 'confirmed') !== []) {
            throw new RuntimeException('not_all_confirmed');
        }
        $spec = (array) $this->content->file('ai')['reading'];
        $panel = $this->board->panel($teams, $year);
        $lines = [];
        foreach ($teams as $t) {
            $team = Team::query()->whereKey($t['id'])->firstOrFail();
            $row = TeamYear::query()->where('team_id', $team->id)->where('year', $year)->firstOrFail();
            $lines[] = $t['name'].': '.$this->decisions($row).' '.Writer::figures($this->state->shownRow($team, $year));
        }
        $modeNames = (array) $this->content->file('faculty')['panel']['mode_names'];
        $system = Writer::fill((string) $spec['system'], [
            'year' => $year,
            'panel' => 'Workflows by way of working, counted across every team: '
                .implode(', ', array_map(fn ($k, $v) => ($modeNames[$k] ?? $k)." {$v}", array_keys($panel['modes']), $panel['modes'])).'. Teams with a workflow on AI alone: '.$panel['alone'].' of '.$panel['confirmed'].'.',
            'teams' => implode("\n", $lines),
        ]);
        $result = $this->writer->write($system, [['role' => 'user', 'content' => "Write the reading for {$year}."]], (int) $spec['max_tokens'], [], [], (int) $spec['words_min'], (int) $spec['words_max'], ReplyCheck::STAFF_NEVER, noAdvice: false);

        return SectionYear::query()->updateOrCreate(['section_id' => $section->id, 'year' => $year], ['reading' => $result['text'], 'reading_note' => $result['note']]);
    }

    /** The debrief note, once the replay is ready. The instructor can ask again. */
    public function debrief(Section $section): Section
    {
        if (! $this->writer->on($section, 'debrief')) {
            throw new RuntimeException('ai_off');
        }
        $replay = $this->board->replay($section);
        if ($replay === null || $section->future === null) {
            throw new RuntimeException('not_all_confirmed');
        }
        $spec = (array) $this->content->file('ai')['debrief'];
        $names = (array) $this->content->file('faculty')['reference_names'];
        $futureNames = (array) $this->content->file('faculty')['future']['names'];
        $system = Writer::fill((string) $spec['system'], [
            'future' => (string) ($futureNames[$section->future] ?? $section->future),
            'teams' => implode("\n", array_map(fn (array $t): string => $t['name'].': '.implode(', ', array_map(fn ($f, $v) => ($futureNames[$f] ?? $f).' '.number_format((float) $v, 1), array_keys($t['futures']), $t['futures'])).'; judgment '.number_format((float) $t['judgment'], 1).'; largest shortfall '.number_format((float) $t['regret'], 1), $replay['teams'])),
            'reference' => implode(', ', array_map(fn ($k, $v) => ($names[$k] ?? $k).' '.number_format((float) $v, 1), array_keys($replay['reference']), $replay['reference'])),
        ]);
        $result = $this->writer->write($system, [['role' => 'user', 'content' => 'Write the debrief note.']], (int) $spec['max_tokens'], [], [], (int) $spec['words_min'], (int) $spec['words_max'], ReplyCheck::STAFF_NEVER, noAdvice: false);
        $section->update(['debrief' => $result['text'], 'debrief_note' => $result['note']]);

        return $section;
    }

    /** A team's cards for a year as plain sentences. */
    /**
     * Every card the team confirmed, in the words its screens use, marked where it changed from the year before, with
     * the moment's choice and the odds (item 61). "Every piece of client work" is the checking card, kept apart from
     * how each kind of work is done.
     */
    /**
     * Walk 11 Dec item 26: what the team saw on its results, so Daniel never says it isn't there.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function seen(Team $team, int $year, array $rows): string
    {
        $lines = [];
        $last = $rows === [] ? null : $rows[count($rows) - 1];
        $future = (string) $team->section->future;
        if ($last !== null && $future !== '') {
            $e = Ending::evidence(app(ModelData::class), $future, (int) $last['year']);
            $lines[] = "In {$last['year']} AI could do {$e['entry']}% of entry-level work and {$e['mid']}% of mid-level work, and fees for the same work were {$e['fees']}% of 2027's.";
        }
        $years = (array) $this->content->file('years');
        // The same signals the team was shown, never the ones for the other futures.
        foreach (Ending::signals(array_values((array) ($years['signals'][(string) $year] ?? [])), array_values((array) ($years['signal_futures'][(string) $year] ?? [])), $team->section->future, $year) as $signal) {
            $lines[] = 'Signal this year: '.$signal;
        }
        if ($last !== null && count($rows) > 1) {
            $m = ProfitWhy::money($last, $rows[count($rows) - 2]);
            $lines[] = 'Where the money moved against the year before: fees '.Writer::money($m['fees']).', people '.Writer::money($m['people']).', AI tools '.Writer::money($m['ai'])
                .', errors and rules on AI '.Writer::money($m['errors']).', other programmes '.Writer::money($m['other']).'.';
        }

        return implode("\n", $lines);
    }

    /**
     * Walk 12 Dec item 61: what the team learned over the eight years, for Daniel's reply to the handover: each fact it
     * drew out in a meeting, each check it ran with its finding, and whether each year's document was sound.
     */
    private function learned(Team $team): string
    {
        $lines = [];
        foreach (TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->orderBy('year')->get() as $y) {
            $years = Record::tokens((array) Record::resolve($this->content->file('years'), Record::facts($team, $y->year)), $team, $y->year);
            $revealed = array_map('strval', (array) ($y->revealed ?? []));
            foreach ((array) ($years['talk'][(string) $y->year] ?? []) as $person => $talk) {
                foreach ((array) ($talk['holds_back'] ?? []) as $held) {
                    if (in_array((string) $held['id'], $revealed, true)) {
                        $name = (string) ($years['people'][$person]['name'] ?? $person);
                        $lines[] = "{$y->year}, {$name} told them: ".(string) $held['says'];
                    }
                }
            }
            $plan = isset($years['plans'][(string) $y->year]) ? Plans::for($team, $y->year, $years) : [];
            if ($plan !== []) {
                $lines[] = "{$y->year}, the AI-written document (".(string) ($plan['title'] ?? '').') was '.(empty($plan['sound']) ? 'flawed' : 'sound').'.';
                foreach ((array) ($plan['checks'] ?? []) as $c) {
                    if (in_array((string) $c['id'], (array) ($y->checks ?? []), true)) {
                        $lines[] = "{$y->year}, their check \"".(string) $c['label'].'" found: '.(string) $c['found'];
                    }
                }
            }
        }

        return $lines === [] ? 'Nothing beyond the figures.' : implode("\n", $lines);
    }

    private function decisions(TeamYear $row): string
    {
        $c = (array) ($row->cards ?? []);
        $prev = TeamYear::query()->where('team_id', $row->team_id)->where('year', '<', $row->year)->whereNotNull('confirmed_at')->orderByDesc('year')->first();
        $p = $prev === null ? null : (array) ($prev->cards ?? []);
        $words = $this->content->file('cards');
        $modeNames = collect((array) $words['governance']['modes'])->mapWithKeys(fn (array $m): array => [(string) $m[0] => (string) $m[1]])->all();
        $mark = fn (bool $changed): string => $changed ? ' (changed this year)' : '';
        $work = [];
        foreach ((array) $words['governance']['workflows'] as $w) {
            $key = (string) $w[0];
            $mode = (string) (((array) ($c['workflows'] ?? []))[$key] ?? 'people');
            $was = $p === null ? $mode : (string) (((array) ($p['workflows'] ?? []))[$key] ?? 'people');
            $work[] = "{$w[1]} ({$w[2]}): ".($modeNames[$mode] ?? $mode).$mark($p !== null && $was !== $mode);
        }
        $replay = (array) $this->content->file('replay')['decisions'];
        $now = Decisions::lines($c, $words, $replay, $row->year);
        $before = $p === null ? [] : Decisions::lines($p, $words, $replay, $row->year);
        $lines = array_map(fn (string $l): string => $l.$mark($p !== null && ! in_array($l, $before, true)), $now);
        $odds = (array) ($row->forecast ?? Forecast::START);
        $futures = (array) $this->content->file('replay')['futures'];
        $oddsLine = 'Their odds on the three futures: '.implode(', ', array_map(fn (string $f): string => ((int) ($odds[$f] ?? 0)).'% '.((string) ($futures[$f] ?? $f)), array_keys($futures))).'.';

        return 'How each kind of work is done: '.implode('; ', $work).".\n"
            .implode(".\n", $lines).".\n"
            .$oddsLine;
    }
}
