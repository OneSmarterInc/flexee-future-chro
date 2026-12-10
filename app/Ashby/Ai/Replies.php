<?php

namespace App\Ashby\Ai;

use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\BoardView;
use App\Ashby\Game\PlayState;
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
        if ($row->year === $team->section->lastYear() && $team->section->length === 'full') {
            $spec['system'] = (string) $this->content->file('ai')['paragraph_2034'];
            $spec['words_max'] = 150;
        }
        $rows = array_values(array_filter($this->state->rows($team, PlayState::shownThrough($team->section, $row->year)), fn (array $r): bool => $r['year'] >= $row->year));
        $system = Writer::fill((string) $spec['system'], [
            'year' => $row->year,
            'decisions' => $this->decisions($row),
            'figures' => implode("\n", array_map(fn (array $r): string => Writer::figures($r), $rows)),
        ]);
        try {
            $result = $this->writer->write($system, [['role' => 'user', 'content' => $paragraph]], (int) $spec['max_tokens'], [], [$paragraph], (int) $spec['words_min'], (int) $spec['words_max']);
        } catch (Throwable $e) {
            $row->update(['feedback_note' => 'The reply could not be written: '.mb_substr($e->getMessage(), 0, 150)]);
            throw $e;
        }
        $row->update(['feedback' => $result['text'], 'feedback_note' => $result['note']]);

        return $row;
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
        $rows = array_values(array_filter($this->state->rows($team, PlayState::shownThrough($team->section, $row->year)), fn (array $r): bool => $r['year'] >= $row->year));
        $system = Writer::fill((string) $spec['system'], [
            'year' => $row->year,
            'decisions' => $this->decisions($row),
            'figures' => implode("\n", array_map(fn (array $r): string => Writer::figures($r), $rows)),
        ]);
        $result = $this->writer->write(
            $system, [['role' => 'user', 'content' => $paragraph]], (int) $spec['max_tokens'], [], [$paragraph],
            (int) $spec['words_min'], (int) $spec['words_max'], ReplyCheck::STAFF_NEVER, noAdvice: false,
            extra: fn (string $text): ?string => self::draftScore($text) === null ? 'The draft did not start with a score from 0 to 10.' : null,
        );
        $draft = null;
        if ($result['text'] !== null) {
            $score = (int) self::draftScore($result['text']);
            $draft = ['score' => $score, 'reason' => trim((string) preg_replace('/^\s*Score:\s*\d+\s*/i', '', $result['text']))];
        }
        $row->update(['writing_draft' => $draft, 'writing_draft_note' => $result['note']]);

        return $row;
    }

    /** The whole number after "Score:" on the draft's first line, when it is from 0 to 10. */
    public static function draftScore(string $text): ?int
    {
        if (preg_match('/^\s*Score:\s*(\d{1,2})\b/i', $text, $m) !== 1) {
            return null;
        }

        return (int) $m[1] <= 10 ? (int) $m[1] : null;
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
    private function decisions(TeamYear $row): string
    {
        $c = $row->cards ?? [];
        $modes = (array) $this->content->file('faculty')['panel']['mode_names'];
        $counts = array_count_values(array_map('strval', (array) ($c['workflows'] ?? [])));
        $ways = implode(', ', array_map(fn ($m, $n) => ($modes[$m] ?? $m).": {$n} of 8 workflows", array_keys($counts), $counts));
        $intake = $row->year === 2027 ? round((float) ($c['offers'] ?? 230)).' graduate offers in client work (the usual is 230)' : round((float) ($c['delivery_intake'] ?? 100)).'% of the usual graduate intake in client work';

        return "{$ways}. {$intake}, ".round((float) ($c['ops_intake'] ?? 100)).'% in operations. AI tutoring for '.round((float) ($c['tutor'] ?? 0)).'% of analysts. '
            .(($c['transparency'] ?? false) ? 'Told people early about changes. ' : 'Did not tell people early. ')
            .(($c['share_gains'] ?? false) ? 'Shared gains with staff.' : 'Did not share gains with staff.');
    }
}
