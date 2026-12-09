<?php

namespace App\Ashby\Ai;

use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\Board as BoardState;
use App\Ashby\Faculty\BoardView;
use App\Ashby\Game\PlayState;
use App\Models\FacultyQuestion;
use App\Models\Section;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Ask Claude on the instructor pages (feature standard F13), built the way the marketing strategy sim builds it.
 *
 * An instructor types a question about their class. Claude may look things up through a short list of read-only
 * lookups, and nothing else: it never changes anything. Nobody is named: a team is its name and a person is a seat.
 * Every dollar figure and percentage in the answer must appear in what a lookup returned; an answer with a figure
 * that does not, or with a word the checks refuse, is dropped and the reason is kept. A switch on the class turns it
 * off, a monthly site ceiling stops the spending, and a burst limit stops a runaway.
 */
final class Ask
{
    public const FEATURE = 'ask';

    public const MAX_QUESTION = 500;

    public const BURST = 10;

    public const BURST_SECONDS = 600;

    public const SHOWN = 'shown';

    public const NOTHING = 'nothing';

    public const OFF = 'off';

    public const SLOW = 'slow';

    public const CEILING = 'ceiling';

    public const MONTH = 'month';

    public const REFUSED = 'refused';

    private const MAX_TOKENS = 700;

    /** What the instructor has open, so "this team" and "this page" mean something. */
    private const PAGES = [
        'start' => 'the Get this class ready page, where the class is set going',
        'setup' => 'the Set up page: the future, the calendar and the switches',
        'run' => 'the Run the year page, where each team is followed through the open year',
        'after' => 'the After the year page: the class reading, the marks and the threads coming back',
        'replay' => 'the Replay page, where every team is held to 2035 under all three futures',
        'team' => 'one team\'s page, as the team sees it',
    ];

    public function __construct(
        private readonly LlmClient $llm,
        private readonly Writer $writer,
        private readonly BoardView $view,
        private readonly BoardState $board,
        private readonly PlayState $state,
        private readonly ContentPack $content,
    ) {}

    public function on(Section $section): bool
    {
        return $this->writer->on($section, self::FEATURE);
    }

    /** @return string one of the outcome constants */
    public function ask(User $user, Section $section, string $page, string $question, ?string $teamName = null): string
    {
        $question = trim((string) preg_replace('/\s+/u', ' ', $question));
        if ($question === '' || mb_strlen($question) > self::MAX_QUESTION) {
            return self::REFUSED;
        }
        if (! $this->on($section)) {
            return self::OFF;
        }
        if ($this->spentThisMonth() >= (float) config('ashby.ask.site_ceiling_usd')) {
            return self::CEILING;
        }
        $cap = (int) config('ashby.ask.per_class_month');
        if ($cap > 0 && FacultyQuestion::query()->where('section_id', $section->id)->where('created_at', '>=', now()->startOfMonth())->count() >= $cap) {
            return self::MONTH;
        }
        $key = 'ask:'.$section->id;
        if (RateLimiter::tooManyAttempts($key, self::BURST)) {
            return self::SLOW;
        }
        RateLimiter::hit($key, self::BURST_SECONDS);

        $row = new FacultyQuestion(['section_id' => $section->id, 'user_id' => $user->id, 'page' => mb_substr($page, 0, 16), 'question' => $question, 'status' => FacultyQuestion::PENDING]);
        $messages = [['role' => 'user', 'content' => $question]];
        $returned = [];
        $lookups = [];
        $in = 0;
        $out = 0;
        $model = null;
        $text = '';
        $limit = (int) config('ashby.ask.lookups');
        try {
            for ($turn = 0; $turn <= $limit; $turn++) {
                $last = $turn === $limit;
                $reply = $this->llm->complete($this->system($section, $page, $teamName), $messages, self::MAX_TOKENS, $last ? [] : self::tools());
                $in += $reply->inputTokens;
                $out += $reply->outputTokens;
                $model = $reply->model !== '' ? $reply->model : $model;
                if ($reply->toolCalls === [] || $last) {
                    $text = trim($reply->text);
                    if ($reply->cutOff) {
                        return $this->finish($row, null, 'The answer was cut off.', $lookups, $in, $out, $model);
                    }
                    break;
                }
                $messages[] = ['role' => 'assistant', 'content' => $reply->blocks];
                $results = [];
                foreach ($reply->toolCalls as $call) {
                    $body = $this->lookup($section, $call['name'], $call['input']);
                    $returned[] = $body;
                    $lookups[] = ['label' => $this->label($call['name'], $call['input']), 'returned' => mb_substr($body, 0, 4000)];
                    $results[] = ['type' => 'tool_result', 'tool_use_id' => $call['id'], 'content' => $body];
                }
                $messages[] = ['role' => 'user', 'content' => $results];
            }
        } catch (Throwable $e) {
            return $this->finish($row, null, 'The AI service did not answer: '.mb_substr($e->getMessage(), 0, 160), $lookups, $in, $out, $model);
        }

        $failure = $this->failure($text, $returned);
        $row->figures_checked = $this->figures($text);

        return $this->finish($row, $failure === null ? $text : null, $failure, $lookups, $in, $out, $model);
    }

    /**
     * Why an answer cannot be shown: empty, the wrong length, markup, a word the checks refuse, or a figure no lookup returned.
     *
     * @param  list<string>  $returned
     */
    public function failure(string $text, array $returned): ?string
    {
        if (trim($text) === '') {
            return 'No answer.';
        }
        $reason = ReplyCheck::failure($text, $returned, [], 1, 180, ReplyCheck::STAFF_NEVER) ?? RankCheck::failure($text, $returned);

        return $reason === null ? null : ReplyCheck::plain($reason);
    }

    /** How many dollar figures, percentages, scores and places the answer carries, each checked against the lookups. */
    public function figures(string $text): int
    {
        return count(ReplyCheck::dollarFigures($text)) + count(ReplyCheck::percentFigures($text)) + count(RankCheck::scores($text)) + RankCheck::placeCount($text);
    }

    public function spentThisMonth(): float
    {
        return (float) FacultyQuestion::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost_usd');
    }

    /**
     * @param  list<array{label: string, returned: string}>  $lookups
     */
    private function finish(FacultyQuestion $row, ?string $answer, ?string $why, array $lookups, int $in, int $out, ?string $model): string
    {
        $row->lookups = $lookups;
        $row->input_tokens = $in;
        $row->output_tokens = $out;
        $row->model = $model;
        $row->cost_usd = (string) round(($in * (float) config('ashby.ai.usd_per_million_input') + $out * (float) config('ashby.ai.usd_per_million_output')) / 1_000_000, 4);
        if ($answer !== null) {
            $row->answer = $answer;
            $row->status = FacultyQuestion::SHOWN;
            $row->save();

            return self::SHOWN;
        }
        $row->status = FacultyQuestion::DROPPED;
        $row->dropped = [$why ?? 'Dropped.'];
        $row->save();

        return self::NOTHING;
    }

    private function system(Section $section, string $page, ?string $teamName): string
    {
        $where = 'The instructor is looking at '.(self::PAGES[$page] ?? self::PAGES['start']).($teamName !== null ? ", for the team called {$teamName}" : '').'. When they say "this team" or "this page", they mean that.';

        return implode("\n\n", [
            $where,
            "You help the instructor of a class called {$section->name}, which plays Ashby Calder, an executive simulation of HR leadership from 2027 to 2035. You answer questions about that class and nothing else.",
            'Use the lookups to find out. You may look things up; you cannot change anything. People are never named: a team goes by its name and a person by the seat they hold. Never say which future the class was given unless a lookup says so. Name each future as a lookup does ("AI moved fast", "AI helped people" or "AI was held back"), never by a code word. Quote a team\'s place in a future exactly as the lookup writes it.',
            'Use only figures a lookup returned, and write dollar figures exactly as the lookup writes them. If the lookups do not hold what is asked, say so in one sentence. Answer in plain sentences, under 150 words, with no headings, lists or bold.',
        ]);
    }

    /** @return list<array{name: string, description: string, input_schema: array<string, mixed>}> */
    public static function tools(): array
    {
        $none = ['type' => 'object', 'properties' => new \stdClass];
        $year = ['type' => 'integer', 'description' => 'A decision year such as 2027'];

        return [
            ['name' => 'class_overview', 'description' => 'The class: its format and length, how many teams and people, and for each year whether it is not yet open, open or closed and how many teams have confirmed it.', 'input_schema' => $none],
            ['name' => 'year_spread', 'description' => 'One year across the class: each team\'s status, minutes used and choices checked, then the spread of choices among teams that have confirmed it.', 'input_schema' => ['type' => 'object', 'properties' => ['year' => $year], 'required' => ['year']]],
            ['name' => 'team_year', 'description' => 'One team in one year: its status, the cards it chose, what the record shows once it confirmed, its paragraph and the mark the instructor gave.', 'input_schema' => ['type' => 'object', 'properties' => ['team' => ['type' => 'string'], 'year' => $year], 'required' => ['team', 'year']]],
            ['name' => 'replay', 'description' => 'Once every team has confirmed the last year: each team\'s overall result under the three futures and its judgment, beside the four reference teams.', 'input_schema' => $none],
        ];
    }

    /** @param  array<string, mixed>  $input */
    public function lookup(Section $section, string $name, array $input): string
    {
        return match ($name) {
            'class_overview' => $this->overview($section),
            'year_spread' => $this->spread($section, (int) ($input['year'] ?? 0)),
            'team_year' => $this->teamYear($section, (string) ($input['team'] ?? ''), (int) ($input['year'] ?? 0)),
            'replay' => $this->replay($section),
            default => 'No such lookup.',
        };
    }

    /** @param  array<string, mixed>  $input */
    private function label(string $name, array $input): string
    {
        return match ($name) {
            'year_spread' => 'Year spread: '.($input['year'] ?? '?'),
            'team_year' => 'Team and year: '.($input['team'] ?? '?').', '.($input['year'] ?? '?'),
            default => ucfirst(str_replace('_', ' ', $name)),
        };
    }

    private function overview(Section $section): string
    {
        $lines = ['Class: '.$section->name, 'Format: '.$section->format.', '.$section->length.'. Teams: '.$section->teams()->count().'; people: '.$section->enrolments()->count().'.'];
        foreach ($section->years() as $year) {
            $confirmed = TeamYear::query()->whereIn('team_id', $section->teams()->pluck('id'))->where('year', $year)->whereNotNull('confirmed_at')->count();
            $lines[] = "{$year}: ".$this->board->state($section, $year).", {$confirmed} team(s) have confirmed";
        }

        return implode("\n", $lines);
    }

    private function spread(Section $section, int $year): string
    {
        if (! in_array($year, $section->years(), true)) {
            return 'This class does not play that year.';
        }
        $teams = $this->view->teams($section, $year);
        if ($teams === []) {
            return 'The class has no teams yet.';
        }
        $lines = ["Year {$year}: ".$this->board->state($section, $year).'.'];
        foreach ($teams as $t) {
            $line = $t['name'].': '.str_replace('_', ' ', (string) $t['status']).', '.$t['minutes'].' minutes used, '.$t['checks'].' check(s)';
            if (is_array($t['figures'])) {
                $line .= '; after '.$t['figures']['year'].' profit '.Writer::money((float) $t['figures']['profit']).', trust '.round((float) $t['figures']['trust']).' out of 100, strain '.round((float) $t['figures']['strain']).' out of 100';
            }
            $lines[] = $line;
        }
        $p = $this->view->panel($teams, $year);
        $lines[] = "{$p['confirmed']} team(s) confirmed. Teams with some work left to AI alone: {$p['alone']}. Teams that checked AI work: {$p['checked']}.";
        $lines[] = 'How the workflow cards were set, counted across confirmed teams: '.implode(', ', array_map(fn (string $k, int $n): string => str_replace('_', ' ', $k).' '.$n, array_keys($p['modes']), $p['modes'])).'.';
        if ($p['intake'] !== []) {
            $lines[] = 'Graduate intake in client work, as a share of the usual, lowest to highest: '.implode(', ', array_map(fn (array $x): string => $x['name'].' '.$x['value'].'%', $p['intake'])).'.';
        }

        return implode("\n", $lines);
    }

    private function teamYear(Section $section, string $teamName, int $year): string
    {
        $team = Team::query()->where('section_id', $section->id)->where('rehearsal', false)->where('name', $teamName)->first();
        if ($team === null) {
            return 'No team with that name.';
        }
        if (! in_array($year, $section->years(), true)) {
            return 'This class does not play that year.';
        }
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', $year)->first();
        if ($row === null) {
            return "Team {$team->name} has not started {$year}.";
        }
        $lines = ["Team {$team->name}, {$year}: ".($row->confirmed_at === null ? 'still at the strategy meeting' : 'confirmed').", {$row->minutes_used} minutes used, ".count($row->checks ?? []).' check(s).'];
        if (is_array($row->cards)) {
            $lines[] = 'Cards: '.$this->flat($row->cards);
        }
        if ($row->confirmed_at !== null) {
            $rows = $this->state->rows($team, $year);
            $lines[] = Writer::figures($rows[count($rows) - 1]);
        }
        $lines[] = 'Paragraph: '.($row->paragraph === null || trim($row->paragraph) === '' ? 'none written' : trim($row->paragraph));
        $mark = $row->writingMark();
        $lines[] = 'Instructor\'s mark: '.($mark === null ? 'not marked' : $mark.' out of 10');

        return implode("\n", $lines);
    }

    private function replay(Section $section): string
    {
        $replay = $this->view->replay($section);
        if ($replay === null) {
            return 'The replay opens once every team has confirmed the last year.';
        }
        $names = (array) ($this->content->file('replay')['futures'] ?? []);
        $teams = $replay['teams'];
        $places = [];
        foreach (array_keys((array) ($teams[0]['futures'] ?? [])) as $future) {
            $scores = array_map(fn (array $t): float => round((float) $t['futures'][$future], 1), $teams);
            foreach ($teams as $i => $t) {
                $places[$i][$future] = 1 + count(array_filter($scores, fn (float $other): bool => $other > $scores[$i]));
            }
        }
        $lines = ['Overall result under each future, with the place each team took in that future (1 is best), then judgment (the worst of the three). Quote places exactly as written; do not count them yourself.'];
        $swing = [];
        foreach ($teams as $i => $t) {
            $parts = [];
            $first = [];
            $last = [];
            foreach ($t['futures'] as $future => $overall) {
                $name = (string) ($names[$future] ?? $future);
                $parts[] = $name.' '.number_format((float) $overall, 1).' (ranked '.RankCheck::word($places[$i][$future]).' of '.count($teams).')';
                if ($places[$i][$future] === 1) {
                    $first[] = $name;
                }
                if ($places[$i][$future] === count($teams) && count($teams) > 1) {
                    $last[] = $name;
                }
            }
            $lines[] = $t['name'].': '.implode(', ', $parts).'; judgment '.number_format((float) $t['judgment'], 1).'; largest shortfall '.number_format((float) $t['regret'], 1).($t['forecast'] === null ? '' : '; forecast score '.number_format((float) $t['forecast'], 2));
            if ($first !== [] && $last !== []) {
                $swing[] = $t['name'].' (first when '.implode(' and ', $first).', last when '.implode(' and ', $last).')';
            }
        }
        $lines[] = $swing === [] ? 'No team was first in one future and last in another.' : 'Teams that were first in one future and last in another: '.implode('; ', $swing).'.';
        $lines[] = 'Reference teams, judgment: '.implode(', ', array_map(fn (string $k, float $v): string => $k.' '.number_format($v, 1), array_keys($replay['reference']), $replay['reference'])).'.';

        return implode("\n", $lines);
    }

    /** @param  array<int|string, mixed>  $value */
    private function flat(array $value): string
    {
        $parts = [];
        foreach ($value as $k => $v) {
            $parts[] = str_replace('_', ' ', (string) $k).' '.(is_array($v) ? '('.$this->flat($v).')' : (is_bool($v) ? ($v ? 'yes' : 'no') : (string) $v));
        }

        return implode(', ', $parts);
    }
}
