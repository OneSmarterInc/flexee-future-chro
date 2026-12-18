<?php

namespace App\Http\Controllers\Ashby;

use App\Ashby\Admin\Calendar;
use App\Ashby\Admin\Roster;
use App\Ashby\Ai\Replies;
use App\Ashby\Ai\TableVoices;
use App\Ashby\Ai\Writer;
use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\ModelData;
use App\Ashby\Game\Cards;
use App\Ashby\Game\Decisions;
use App\Ashby\Game\Dials;
use App\Ashby\Game\Ending;
use App\Ashby\Game\Forecast;
use App\Ashby\Game\Plans;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\ProfitWhy;
use App\Ashby\Game\Readings;
use App\Ashby\Game\Record;
use App\Ashby\Game\Seats;
use App\Ashby\Game\TableTalk;
use App\Ashby\Help\Manual;
use App\Http\Controllers\Controller;
use App\Models\Enrolment;
use App\Models\TableMessage;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * The participant's loop: brief, table, one moment, the four cards, results, and the replay.
 */
class PlayController extends Controller
{
    public function __construct(
        private readonly PlayState $state,
        private readonly ContentPack $content,
        private readonly TableVoices $voices,
        private readonly Replies $replies,
        private readonly Writer $writer,
        private readonly Manual $manual,
        private readonly Roster $roster,
        private readonly Readings $readings,
    ) {}

    /** Sends a participant to the first year they still have to play, or to the replay. */
    public function home(Request $request): RedirectResponse|View
    {
        $team = $this->team($request);
        if ($team === null) {
            $words = $this->content->file('common');

            return view('ashby.message', ['message' => (string) $words['no_team']]);
        }
        $words = $this->content->file('common');
        if ($this->paused($request, $team)) {
            return view('ashby.message', ['message' => (string) $words['paused']]);
        }
        foreach ($this->state->years($team) as $year) {
            if (! $year['confirmed']) {
                if (! $year['open']) {
                    $at = Calendar::opensLabel($team->section, $year['year']);
                    $text = $at === null ? (string) $words['waiting'] : (string) $words['waiting_at'];

                    return view('ashby.message', ['poll' => true, 'message' => str_replace(['{year}', '{time}'], [(string) $year['year'], (string) $at], $text)]);
                }

                return to_route('play.year', ['year' => $year['year']]);
            }
        }

        return to_route('play.replay');
    }

    /**
     * What the waiting page and the play page ask every 30 seconds (S6, S5): where this team should be now, and whether
     * a teammate has saved this year since the page was opened.
     */
    public function status(Request $request): JsonResponse
    {
        $team = $this->team($request);
        $none = ['go' => null, 'year' => null, 'changed' => false];
        if ($team === null || $this->paused($request, $team)) {
            return response()->json($none);
        }
        $go = null;
        $at = null;
        foreach ($this->state->years($team) as $y) {
            if (! $y['confirmed']) {
                $go = $y['open'] ? '/play/'.$y['year'] : null;
                $at = $y['open'] ? $y['year'] : null;
                break;
            }
            $go = '/play/replay';
        }
        $changed = false;
        $year = $request->integer('year');
        if ($year > 0) {
            $row = TeamYear::query()->where('team_id', $team->id)->where('year', $year)->first();
            $changed = $row !== null && self::saved($row) !== $request->string('seen')->toString();
        }

        return response()->json(['go' => $go, 'year' => $at, 'changed' => $changed]);
    }

    /** A short stamp of what a team has saved for a year (cards, moment, paragraph, confirm). The meeting is left out, since asking changes it for one person. */
    public static function saved(TeamYear $row): string
    {
        // MySQL keeps JSON keys in its own order, so the cards are sorted before they are stamped.
        $sort = function (mixed $value) use (&$sort): mixed {
            if (! is_array($value)) {
                return $value;
            }
            $value = array_map($sort, $value);
            ksort($value);

            return $value;
        };

        return md5((string) json_encode([$sort($row->cards), $row->moment, $row->paragraph, $row->confirmed_at?->getTimestamp()]));
    }

    public function show(Request $request, int $year): View
    {
        // Item 62: a year of the class that isn't open yet gets a plain page, not a missing-page error.
        $user = $request->user();
        $team = $user instanceof User ? $this->teamOf($user) : null;
        if ($team !== null && ! $this->paused($request, $team)) {
            $entry = collect($this->state->years($team))->firstWhere('year', $year);
            if (is_array($entry) && ! $entry['open']) {
                return view('ashby.message', ['message' => strtr((string) $this->content->file('common')['not_open'], ['{year}' => $year]), 'poll' => true]);
            }
        }
        [$team, $row] = $this->playable($request, $year);

        $user = $request->user();
        $props = $this->playProps($team, $row, $year, $this->seats($request, $team));
        $props['tour'] = $user instanceof User && $user->needsTour('participant') ? $this->manual->tour('participant') : null;
        $props['tourWords'] = $this->manual->words();

        return view('ashby.play', $props + ['step' => self::step($request, (bool) $props['confirmed']), 'teamId' => $team->id]);
    }

    /** The step a page opens on: the one asked for, or the results once the year is confirmed. */
    public static function step(Request $request, bool $confirmed): int
    {
        $step = $request->integer('step', $confirmed ? 4 : 0);
        $step = max(0, min(4, $step));

        return $step === 4 && ! $confirmed ? 3 : $step;
    }

    /**
     * The year's opening story. A team that kept all work with people the year before reads a version that says so (item 18).
     *
     * @param  array<string, mixed>  $years
     * @return array<string, mixed>
     */
    private function brief(Team $team, int $year, array $years): array
    {
        $key = (string) $year;
        $before = TeamYear::query()->where('team_id', $team->id)->where('year', '<', $year)->whereNotNull('confirmed_at')->orderByDesc('year')->first();
        $workflows = (array) ((($before !== null ? $before->cards : null) ?? [])['workflows'] ?? []);
        $noAi = $before !== null && $workflows !== [] && collect($workflows)->every(fn ($mode): bool => $mode === 'people');
        if ($noAi && isset($years['briefs_no_ai'][$key])) {
            return $years['briefs_no_ai'][$key];
        }

        return $team->section->length === 'full' && isset($years['briefs_full'][$key]) ? $years['briefs_full'][$key] : $years['briefs'][$key];
    }

    /**
     * Whether a team kept the given work with people in every year it confirmed before this one: 'any' means all
     * eight kinds of work, 'client' the four kinds of client work, otherwise one workflow (item 21).
     */
    private function keptWithPeople(Team $team, int $year, string $which): bool
    {
        return Record::facts($team, $year)['kept:'.$which] ?? false;
    }

    /**
     * The year's plan, in its version for a team that kept the work with people when the flaw needs AI drafts.
     *
     * @param  array<string, mixed>  $years
     * @return array<string, mixed>
     */
    public function planFor(Team $team, int $year, array $years): array
    {
        return Plans::for($team, $year, $years);
    }

    /**
     * The year's moment, in its version for a team that kept the work with people, and Helen's 2031 framing for a
     * team that has at least as many managers as in 2027.
     *
     * @param  array<string, mixed>  $years
     * @return array<string, mixed>
     */
    private function momentFor(Team $team, int $year, array $years): array
    {
        $moment = (array) $years['moments'][(string) $year];
        $when = (array) ($years['no_ai']['when']['moments'] ?? []);
        // Walk 11 Dec item 17: Ruth's no-checking terms also fit a team that doesn't check a lot.
        $lightChecking = $year === 2032 && ! (Record::facts($team, $year)['checks'] ?? false);
        if (isset($when[(string) $year]) && ($lightChecking || $this->keptWithPeople($team, $year, (string) $when[(string) $year]))) {
            $moment = array_merge($moment, (array) $years['no_ai']['moments'][(string) $year]);
        }

        return $moment;
    }

    /**
     * Walk 11 Dec item 24: what teaching gave back this year, from the engine's own teaching level.
     *
     * @param  array<string, mixed>  $last
     * @param  array<string, mixed>  $cards
     * @return array{output: int, faster: int, stayed: int}|null
     */
    private function teachingGave(array $last, array $cards): ?array
    {
        $taught = (float) ($last['taught'] ?? 0);
        if ((float) ($cards['mentoring'] ?? 0) <= 0 || $taught < 0.01) {
            return null;
        }
        $data = app(ModelData::class);
        $early = (float) $last['delivery_levels'][0] + (float) $last['delivery_levels'][1] + (float) $last['operations_levels'][0] + (float) $last['operations_levels'][1];

        $gave = [
            'output' => (int) round(100 * $data->c('mentor_productivity') * $taught),
            'faster' => (int) round(100 * $data->c('mentor_review_cut') * $taught),
            'stayed' => (int) round($early * $data->c('mentor_retention') * $taught),
        ];

        return $gave['output'] >= 1 && $gave['stayed'] >= 1 ? $gave : null;
    }

    /**
     * The odds a team gave the year before, so the box carries them forward like the cards (item 19).
     *
     * @return array<string, int>
     */
    private function lastOdds(Team $team, int $year): array
    {
        $before = TeamYear::query()->where('team_id', $team->id)->where('year', '<', $year)->whereNotNull('forecast')->orderByDesc('year')->first();

        return $before !== null && $before->forecast !== null ? $before->forecast : Forecast::START;
    }

    /**
     * Everything the play screen needs for one team and year. Staff see the same screen with viewOnly set.
     *
     * @param  list<string>  $seats  The seats the viewer holds.
     * @return array<string, mixed>
     */
    public function playProps(Team $team, TeamYear $row, int $year, array $seats, bool $viewOnly = false): array
    {
        // RW-D41: every text about the team's own firm in the version its record makes true.
        $years = Record::tokens((array) Record::resolve($this->content->file('years'), Record::facts($team, $year)), $team, $year);
        $table = TableTalk::time($years, $year);
        $people = [];
        $messages = TableMessage::query()->where('team_id', $team->id)->where('year', $year)->orderBy('id')->get();
        foreach ($this->person($years, $year) as $key => $person) {
            $people[] = [
                'key' => $key,
                'name' => $years['people'][$key]['name'],
                'role' => $years['people'][$key]['role'],
                'opens' => $person['opens'],
                'suggested' => $person['suggested'],
                'messages' => $messages->where('person', $key)->map(fn (TableMessage $m): array => ['question' => $m->question, 'answer' => $m->answer, 'new' => $m->revealed !== null, 'ai' => $m->source === 'ai'])->values()->all(),
            ];
        }
        $plan = $this->planFor($team, $year, $years);
        unset($plan['sound']); // whether the plan is sound is the answer; it never reaches the play page
        $checks = $row->checks ?? [];
        $plan['checks'] = array_map(fn (array $check): array => [
            'id' => $check['id'], 'minutes' => $check['minutes'], 'label' => $check['label'],
            'found' => in_array($check['id'], $checks, true) ? $check['found'] : null,
        ], $plan['checks']);

        $standing = null;
        $standingBefore = null; // the year before $standing, for the dials' arrows (RW-D42)
        if ($year > 2027) {
            $rows = $this->state->rows($team, $year - 1);
            $standing = $this->figures($rows[count($rows) - 1]);
            $standingBefore = count($rows) > 1 ? $this->figures($rows[count($rows) - 2]) : null;
        }
        $results = null;
        if ($row->confirmed_at !== null) {
            $rows = $this->state->rows($team, PlayState::shownThrough($team->section, $year));
            $ran = array_values(array_filter($rows, fn (array $r): bool => $r['year'] >= $year));
            $results = ['years' => array_map(fn (array $r): array => $this->figures($r), $ran)];
            $future = (string) $team->section->future;
            $last = $ran[count($ran) - 1];
            // RW-D45: the firm's own evidence; RW-D46: the board's answer, read from the 2034 figures.
            $results['evidence'] = $future !== '' ? Ending::evidence(app(ModelData::class), $future, (int) $last['year']) + ['year' => (int) $last['year']] : null;
            $y2034 = collect($ran)->firstWhere('year', 2034);
            $results['board'] = $team->section->length === 'full' && is_array($y2034) ? Ending::board($y2034) : null;
            // Items 58 and 90: why profit moved, against the year before the decision (in 2027, the firm as you found it).
            $before = $year > 2027 ? collect($rows)->firstWhere('year', $year - 1) : $this->state->engine()->play([], $future !== '' ? $future : 'complement', 2027)[0];
            if ($future !== '' && is_array($before)) {
                $choices = ProfitWhy::choices($this->state->engine(), $this->state->cardsByYear($team), $future, $year, (int) $last['year'], (float) $before['profit']);
                $labels = (array) $this->content->file('results')['why']['labels'];
                $cardWords = $this->content->file('cards');
                $shown = array_values(array_filter($choices['changes'], fn (array $c): bool => abs($c['effect']) >= ProfitWhy::SHOWN_FROM));
                $results['why'] = [
                    'from' => (float) $before['profit'], 'to' => (float) $last['profit'], 'before_year' => $year > 2027 ? $year - 1 : null,
                    'money' => ProfitWhy::money($last, $before),
                    'changes' => array_map(fn (array $c): array => ['label' => ProfitWhy::label($c, $labels, $cardWords, $years), 'effect' => $c['effect'], 'reason' => ProfitWhy::reason($c, (array) $this->content->file('results')['why']['reasons'])], $shown),
                    'total' => $choices['total'], 'rest' => $choices['rest'],
                    'teaching' => $this->teachingGave($last, (array) ($row->cards ?? [])),
                ];
            }
        }

        return [
            'year' => $year,
            'years' => $this->state->years($team),
            'team' => ['name' => $team->name, 'seats' => $seats, 'rehearsal' => $team->rehearsal ? '/faculty/'.$team->section_id : null, 'staff_real' => ! $viewOnly && ! $team->rehearsal && request()->user() instanceof User && ! request()->user()->isStudent()],
            'seatSet' => $this->seatSet($team, $seats, $viewOnly),
            'viewOnly' => $viewOnly,
            'person' => ['name' => (string) auth()->user()?->name, 'class' => $team->section->name],
            'seen' => self::saved($row),
            'readingsCount' => count($this->readings->forTeam($team->section, false)['before']),
            'yearReading' => $this->readings->forYear($team->section, $year),
            'savedSoFar' => (bool) (Record::facts($team, $year + 1)['saved'] ?? false),
            'words' => [
                'common' => $this->content->file('common'),
                'brief' => $this->brief($team, $year, $years),
                'signals_title' => count($signals = Ending::signals(array_values((array) $years['signals'][(string) $year]), array_values((array) ($years['signal_futures'][(string) $year] ?? [])), $team->section->future, $year)) === 2 ? $years['signals_title_two'] : $years['signals_title'],
                'signals' => $signals,
                'moment' => $this->momentFor($team, $year, $years),
                'cards' => $this->content->file('cards'),
                'results' => $this->content->file('results'),
                'readings' => $this->content->file('readings'),
            ],
            'people' => $people,
            'plan' => $plan,
            'minutesLeft' => $table[0] - $row->minutes_used,
            'tableMinutes' => $table[0],
            'checkingMinutes' => $table[1],
            'questionsPerPerson' => TableTalk::QUESTIONS_PER_PERSON,
            'yearMinutes' => Calendar::FULL_OPEN_MINUTES,
            'checkingUsed' => $row->checking_used,
            'cards' => $row->cards ?? Cards::defaults(),
            'forecast' => $row->forecast ?? $this->lastOdds($team, $year),
            'term' => $team->section->format === 'term',
            'full' => $team->section->length === 'full',
            'guided' => $team->section->guided && $year === PlayState::FIRST_YEAR_GUIDED,
            'primer' => $team->section->guided && $year === PlayState::FIRST_YEAR_GUIDED ? $years['primer'] : null,
            'futureNames' => (array) $this->content->file('replay')['futures'],
            'moment' => $row->moment,
            'paragraph' => $row->paragraph,
            'feedback' => ['on' => $this->writer->on($team->section, 'paragraph'), 'text' => $row->feedback, 'tried' => $row->feedback !== null, 'dropped' => $row->feedback === null && $row->feedback_note !== null && ! Replies::writing($row->feedback_note)],
            'confirmed' => $row->confirmed_at !== null,
            // RW-D69: the feedback the instructor saved with the grade; never the number.
            'instructorNote' => $row->grade_feedback,
            'standing' => $standing,
            'standingBefore' => $standingBefore,
            'results' => $results,
        ];
    }

    public function ask(Request $request, int $year): RedirectResponse
    {
        [$team, $row] = $this->playable($request, $year, open: true);
        $data = $request->validate(['person' => ['required', 'string'], 'question' => ['required', 'string', 'max:500']]);
        $years = $this->content->file('years');
        $people = $this->person($years, $year);
        abort_unless(isset($people[$data['person']]), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $error = $this->askAtTable($team, $row, $user, (string) $data['person'], (string) $data['question']);

        return $error === null ? back() : back()->withErrors(['question' => $error]);
    }

    /** One question at the table. Returns the reason when it can't be asked. */
    public function askAtTable(Team $team, TeamYear $row, User $user, string $person, string $question): ?string
    {
        try {
            $this->voices->ask($team, $row, $user, $person, $question);
        } catch (RuntimeException) {
            return $this->line('common', 'table', 'no_time');
        }

        return null;
    }

    /** Whether a person sits at the table in a year. */
    public function seated(int $year, string $person): bool
    {
        return isset($this->person($this->content->file('years'), $year)[$person]);
    }

    /** Asks Daniel for his reply to the team's paragraph (AI3). */
    public function feedback(Request $request, int $year): RedirectResponse
    {
        [$team] = $this->playable($request, $year);
        $row = $this->state->yearFor($team, $year);
        try {
            $this->replies->paragraph($team, $row);
        } catch (RuntimeException) {
            return back()->withErrors(['feedback' => $this->line('common', 'feedback', 'unavailable')]);
        }

        return back();
    }

    public function check(Request $request, int $year): RedirectResponse
    {
        [, $row] = $this->playable($request, $year, open: true);
        $data = $request->validate(['check' => ['required', 'string']]);
        $error = $this->applyCheck($row, $year, (string) $data['check']);
        abort_if($error === false, 404);

        return is_string($error) ? back()->withErrors(['check' => $error]) : back();
    }

    /**
     * Spends checking minutes on one check of the AI-written plan.
     * Returns null when done (or already done), the reason when there's no time, false for an unknown check.
     */
    public function applyCheck(TeamYear $row, int $year, string $id): string|false|null
    {
        $plan = $this->content->file('years')['plans'][(string) $year];
        $check = null;
        foreach ((array) ($plan['checks'] ?? []) as $candidate) {
            if (is_array($candidate) && ($candidate['id'] ?? null) === $id) {
                $check = $candidate;
            }
        }
        if (! is_array($check)) {
            return false;
        }
        $done = $row->checks ?? [];
        if (in_array($check['id'], $done, true)) {
            return null;
        }
        $minutes = (int) $check['minutes'];
        [$total, $checking] = TableTalk::time($this->content->file('years'), $year);
        if ($row->checking_used + $minutes > $checking || $row->minutes_used + $minutes > $total) {
            return $this->line('common', 'table', 'no_time');
        }
        $row->checks = array_merge($done, [$check['id']]);
        $row->checking_used += $minutes;
        $row->minutes_used += $minutes;
        $row->save();

        return null;
    }

    public function moment(Request $request, int $year): RedirectResponse
    {
        [, $row] = $this->playable($request, $year, open: true);
        // A moment may set one card through its choices: who plans AI work in 2029, Ruth's terms in 2032.
        $moment = (array) $this->content->file('years')['moments'][(string) $year];
        $sets = isset($moment['sets']) ? (string) $moment['sets'] : null;
        $options = array_map(fn ($c): string => (string) $c[0], (array) ($moment['choices'] ?? []));
        $rules = [
            'text' => ['nullable', 'string', 'max:4000'],
            'offers' => [$year === 2027 ? 'required' : 'nullable', 'numeric', 'between:0,'.Cards::USUAL_OFFERS],
        ];
        // Walk 11 Dec item 28: a choice is needed to move on, not to step back to the meeting.
        $forward = ! $request->filled('to_step') || (int) $request->input('to_step') > 2;
        if ($sets !== null) {
            $rules[$sets] = [$forward ? 'required' : 'nullable', 'in:'.implode(',', $options)];
        }
        $data = $request->validate($rules);
        $cards = $row->cards ?? Cards::defaults();
        if ($year === 2027) {
            $cards['offers'] = (float) $data['offers'];
        }
        if ($sets !== null && isset($data[$sets])) {
            $cards[$sets] = (string) $data[$sets];
        }
        $row->cards = $cards;
        // Saved as '' when nothing was written, so the page knows the request has been answered.
        $row->moment = $sets !== null && ! isset($data[$sets]) ? $row->moment : (string) ($data['text'] ?? '');
        $row->save();

        return $this->onwards($request, $year);
    }

    public function cards(Request $request, int $year): RedirectResponse|JsonResponse
    {
        [, $row] = $this->playable($request, $year, open: true);
        /** @var array<string, mixed> $data */
        $data = $request->validate(Cards::rules() + Forecast::rules());
        if (! Forecast::addsUp($data)) {
            return $request->wantsJson()
                ? response()->json(['saved' => false, 'error' => $this->line('cards', 'forecast_total')], 422)
                : back()->withErrors(['forecast' => $this->line('cards', 'forecast_total')])->withInput();
        }
        $row->forecast = Forecast::from($data);
        unset($data['forecast']);
        $row->cards = array_merge(Cards::defaults(), $data);
        $row->save();

        // Item 69: the cards page saves each change as it's made and says so beside the card.
        return $request->wantsJson() ? response()->json(['saved' => true]) : $this->onwards($request, $year);
    }

    /** After a save: the step the participant moved to, or back where they were. */
    private function onwards(Request $request, int $year): RedirectResponse
    {
        if ($request->filled('to_step')) {
            return to_route('play.year', ['year' => $year, 'step' => max(0, min(4, $request->integer('to_step')))]);
        }

        return back();
    }

    public function confirm(Request $request, int $year): RedirectResponse
    {
        [$team, $row] = $this->playable($request, $year, open: true);
        $held = $this->seats($request, $team);
        if (! in_array('chro', $held, true)) {
            $common = $this->content->file('common');

            return back()->withErrors(['confirm' => str_replace('{seat}', Seats::label($held, (array) $common['seats'], (string) $common['seats_all'], (string) $common['seats_none']), $this->line('cards', 'confirm_only_chro'))]);
        }
        /** @var array<string, mixed> $data */
        $data = $request->validate(Cards::rules() + Forecast::rules());
        if (! Forecast::addsUp($data)) {
            return back()->withErrors(['forecast' => $this->line('cards', 'forecast_total')])->withInput();
        }
        $row->forecast = Forecast::from($data);
        unset($data['forecast']);
        $row->cards = array_merge(Cards::defaults(), $data);
        $row->confirmed_at = now();
        $row->confirmed_by = $request->user()?->id;
        $row->save();

        return to_route('play.year', ['year' => $year, 'step' => 4]);
    }

    public function paragraph(Request $request, int $year): RedirectResponse
    {
        [$team, $row] = $this->playable($request, $year);
        $data = $request->validate(['paragraph' => ['nullable', 'string', 'max:4000']]);
        // The handover in the last year of the full format runs to 300 words (FF-D4).
        if ($team->section->length === 'full' && $year === $team->section->lastYear() && str_word_count((string) ($data['paragraph'] ?? '')) > PlayState::HANDOVER_WORDS) {
            return back()->withErrors(['paragraph' => str_replace('{count}', (string) PlayState::HANDOVER_WORDS, $this->line('results', 'words_left'))]);
        }
        $row->paragraph = $data['paragraph'] ?? null;
        $row->save();
        if ($request->filled('to_step')) {
            return $this->onwards($request, $year);
        }

        // The results page saves the paragraph on the way to Daniel's reply or to the next year.
        if ($request->input('after') === 'feedback') {
            try {
                $this->replies->paragraph($team, $row);
            } catch (RuntimeException) {
                return back()->withFragment('looking-ahead')->withErrors(['feedback' => $this->line('common', 'feedback', 'unavailable')]);
            }

            // Back to the paragraph and the reply, not the top of the page (walk of 12 Dec).
            return back()->withFragment('looking-ahead');
        }
        if ($request->input('after') === 'next') {
            $next = collect($this->state->years($team))->first(fn (array $y): bool => $y['year'] > $year);

            if (is_array($next) && ! $next['open']) {
                return to_route('play');
            }

            return is_array($next) ? to_route('play.year', ['year' => $next['year']]) : to_route('play.replay');
        }

        return back()->withFragment('looking-ahead');
    }

    public function replay(Request $request): View|RedirectResponse
    {
        $team = $this->team($request);
        abort_if($team === null || $this->paused($request, $team), 403);
        if (count($this->state->confirmedYears($team)) < count($team->section->years())) {
            return to_route('play');
        }
        $paragraphs = TeamYear::query()->where('team_id', $team->id)->orderBy('year')->pluck('paragraph', 'year')->all();
        $replayWords = $this->content->file('replay');
        $decisions = [];
        $odds = [];
        $plans = (array) $this->content->file('years')['plans'];
        $checking = ['checked' => 0, 'years' => 0, 'sound_years' => 0, 'sound_minutes' => 0, 'flawed_years' => 0, 'found' => 0];
        foreach (TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->orderBy('year')->get() as $row) {
            $decisions[$row->year] = Decisions::lines((array) $row->cards, $this->content->file('cards'), (array) $replayWords['decisions'], $row->year);
            $odds[$row->year] = $row->forecast;
            $plan = isset($plans[(string) $row->year]) ? $this->planFor($team, $row->year, (array) $this->content->file('years')) : [];
            $checks = (array) ($row->checks ?? []);
            $checking['years']++;
            $checking['checked'] += $checks === [] ? 0 : 1;
            if (empty($plan['sound']) && $plan !== []) {
                $checking['flawed_years']++;
                $revealing = array_column(array_filter((array) ($plan['checks'] ?? []), fn (array $c): bool => ! empty($c['reveals'])), 'id');
                // Item 45: a question that drew out the matching fact finds the flaw as surely as a check.
                $facts = array_map('strval', (array) ($plan['flaw_facts'] ?? []));
                $checking['found'] += array_intersect($revealing, $checks) === [] && array_intersect($facts, (array) ($row->revealed ?? [])) === [] ? 0 : 1;
            }
            if (! empty($plan['sound'])) {
                $checking['sound_years']++;
                foreach ((array) ($plan['checks'] ?? []) as $c) {
                    $checking['sound_minutes'] += in_array($c['id'], $checks, true) ? (int) $c['minutes'] : 0;
                }
            }
        }

        return view('ashby.replay', [
            'ending' => $this->ending($team, $checking),
            'forecast' => Forecast::score($odds, (string) $team->section->future),
            'checking' => $checking,
            'decisions' => $decisions,
            'team' => ['name' => $team->name],
            'future' => $team->section->future,
            'replay' => $this->state->replay($team),
            'paragraphs' => $paragraphs,
            'readings' => $this->readings->forTeam($team->section, true)['debrief'],
            'words' => ['common' => $this->content->file('common'), 'replay' => $replayWords, 'results' => $this->content->file('results'), 'readings' => $this->content->file('readings')],
        ]);
    }

    /**
     * Home: the participant's dashboard, as in the Marketing Strategy portal. Where the team stands, what to do next,
     * the years at a glance and the firm's figures after the last confirmed year.
     */
    public function dashboard(Request $request): View|RedirectResponse
    {
        $team = $this->team($request);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if ($team === null || $this->paused($request, $team)) {
            return to_route('play');
        }
        $years = $this->state->years($team);
        $next = ['kind' => 'replay', 'year' => null, 'time' => null];
        foreach ($years as $y) {
            if (! $y['confirmed']) {
                $next = $y['open'] ? ['kind' => 'decide', 'year' => $y['year'], 'time' => null] : ['kind' => 'wait', 'year' => $y['year'], 'time' => Calendar::opensLabel($team->section, $y['year'])];
                break;
            }
        }
        $confirmed = $this->state->confirmedYears($team);
        $latest = null;
        if ($confirmed !== [] && (string) $team->section->future !== '') {
            $last = (int) end($confirmed);
            $rows = $this->state->rows($team, PlayState::shownThrough($team->section, $last));
            $latest = ['now' => $this->figures($rows[count($rows) - 1]), 'before' => count($rows) > 1 ? $this->figures($rows[count($rows) - 2]) : null];
        }
        $common = $this->content->file('common');
        // The dashboard's timeline: every year with when it opens and closes, and the classes this person is in.
        $timeline = array_map(fn (array $y): array => $y + [
            'opens' => Calendar::opensLabel($team->section, $y['year']),
            'closes' => Calendar::closesLabel($team->section, $y['year']),
        ], $years);
        $classes = [];
        foreach ($user->teams()->with('section')->where(fn ($q) => $q->where('rehearsal', false)->orWhere('teams.id', $team->id))->orderBy('teams.id')->get() as $other) {
            $otherYears = $this->state->years($other);
            $done = count(array_filter($otherYears, fn (array $y): bool => $y['confirmed']));
            $now = collect($otherYears)->first(fn (array $y): bool => ! $y['confirmed']);
            $classes[] = [
                'class' => $other->section->name,
                'team' => $other->name,
                'current' => $other->id === $team->id,
                'done' => $done,
                'total' => count($otherYears),
                'state' => (string) $other->section->future === '' ? 'no_future' : ($now === null ? 'done' : ($now['open'] ? 'open' : 'wait')),
                'year' => $now['year'] ?? null,
            ];
        }

        return view('ashby.portal.home', [
            'team' => ['name' => $team->name, 'class' => $team->section->name, 'seats' => $this->seats($request, $team), 'members' => $team->members()->orderBy('name')->pluck('name')->all()],
            'years' => $years,
            'timeline' => $timeline,
            'classes' => $classes,
            'next' => $next,
            'latest' => $latest,
            'words' => ['common' => $common, 'results' => $this->content->file('results')],
        ]);
    }

    /** Your results: the firm's figures after each year the team confirmed, with the dials. */
    public function results(Request $request): View|RedirectResponse
    {
        $team = $this->team($request);
        if ($team === null || $this->paused($request, $team)) {
            return to_route('play');
        }
        $out = [];
        $before = Dials::START;
        if ((string) $team->section->future !== '') {
            foreach ($this->state->confirmedYears($team) as $year) {
                $now = $this->figures($this->state->shownRow($team, $year));
                $out[] = ['year' => $year, 'through' => (int) $now['year'], 'now' => $now, 'before' => $before];
                $before = $now;
            }
        }

        return view('ashby.portal.results', [
            'rows' => $out,
            'replayOpen' => count($this->state->confirmedYears($team)) >= count($team->section->years()),
            'words' => ['common' => $this->content->file('common'), 'results' => $this->content->file('results')],
        ]);
    }

    /** About the simulation, from the opening the team reads in 2027, and All pages. */
    public function about(Request $request, string $page): View|RedirectResponse
    {
        $team = $this->team($request);
        $common = $this->content->file('common');
        $total = $team === null ? count(PlayState::YEARS) : count($team->section->years());

        return view($page === 'pages' ? 'ashby.portal.pages' : 'ashby.portal.about', [
            'total' => (string) ($common['opening']['totals'][(string) $total] ?? $total),
            'replayOpen' => $team !== null && count($this->state->confirmedYears($team)) >= count($team->section->years()),
            'hasTeam' => $team !== null,
            'words' => ['common' => $common],
        ]);
    }

    /** RW-D56: the readings page. The debrief list joins once the team's replay is ready. */
    public function readings(Request $request): View
    {
        $team = $this->team($request);
        abort_if($team === null || $this->paused($request, $team), 403);
        $replayOpen = count($this->state->confirmedYears($team)) >= count($team->section->years());

        $opened = (int) collect($this->state->years($team))->where('open', true)->max('year');

        return view('ashby.readings', [
            'lists' => $this->readings->forTeam($team->section, $replayOpen, $opened),
            'replayOpen' => $replayOpen,
            'words' => ['common' => $this->content->file('common'), 'readings' => $this->content->file('readings')],
        ]);
    }

    /**
     * What the replay's ending reads from the team's own record (RW-D47).
     *
     * @param  array{checked: int, years: int, sound_years: int, sound_minutes: int, flawed_years: int, found: int}  $checking
     * @return array<string, mixed>
     */
    private function ending(Team $team, array $checking): array
    {
        $rows = $this->state->rows($team, 2035);
        $replay = $this->state->replay($team);
        $last = $rows[count($rows) - 1];
        $cards = TeamYear::query()->where('team_id', $team->id)->whereNotNull('confirmed_at')->orderBy('year')->pluck('cards', 'year')->all();
        $told = array_map(fn ($c): bool => (bool) (((array) $c)['transparency'] ?? false) && (bool) (((array) $c)['share_gains'] ?? false), $cards);
        $neither = array_map(fn ($c): bool => ! (((array) $c)['transparency'] ?? false) && ! (((array) $c)['share_gains'] ?? false), $cards);
        $judgments = collect($replay['reference'])->put('you', $replay['judgment'])->sortDesc()->keys()->all();
        $full = $team->section->length === 'full';
        $y2034 = collect($rows)->firstWhere('year', 2034);

        return [
            'full' => $full,
            'years' => array_map(fn (array $r): array => ['year' => (int) $r['year'], 'profit' => (float) $r['profit'], 'trust' => (float) $r['trust'],
                'strain' => (float) $r['strain'], 'bench' => (float) $r['expert_bench'], 'incidents' => (float) $r['incidents']], $rows),
            'standing' => Ending::standing(array_map('floatval', (array) $replay['shortfall'])),
            'weakest_happened' => Ending::weakestHappened($replay['futures'], (string) $team->section->future),
            'found' => $checking['found'], 'flawed' => $checking['flawed_years'],
            'experienced' => (int) round((float) ((array) $last['delivery_levels'])[1]), 'strain' => (int) round((float) $last['strain']),
            'bench' => number_format((float) $last['expert_bench'], 2), 'trust' => (int) round((float) $last['trust']), 'last' => (int) $last['year'],
            'trust_kind' => ! in_array(false, $told, true) ? 'trust_both' : (! in_array(false, $neither, true) ? 'trust_neither' : 'trust_some'),
            'ruth' => $full ? (string) (((array) ($cards[2032] ?? []))['ruth'] ?? 'go') : null,
            'judgment' => number_format((float) $replay['judgment'], 1), 'position' => (int) array_search('you', $judgments, true),
            'board' => $full && is_array($y2034) ? Ending::board($y2034) : null,
        ];
    }

    /**
     * The participant's team and its row for a year they may play. Open means it can still be changed.
     *
     * @return array{0: Team, 1: TeamYear}
     */
    private function playable(Request $request, int $year, bool $open = false): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $this->playableFor($user, $year, $open);
    }

    /**
     * The same check for a signed-in user, for the table on the play page.
     *
     * @return array{0: Team, 1: TeamYear}
     */
    public function playableFor(User $user, int $year, bool $open = false): array
    {
        $team = $this->teamOf($user);
        abort_if($team === null || $this->pausedUser($user, $team), 403);
        $entry = collect($this->state->years($team))->firstWhere('year', $year);
        abort_unless(is_array($entry) && $entry['open'], 404);
        $row = $this->state->yearFor($team, $year);
        abort_if($open && $row->confirmed_at !== null, 409);

        return [$team, $row];
    }

    /** A paused participant sees a plain page; their team plays on. */
    private function paused(Request $request, Team $team): bool
    {
        $user = $request->user();

        return $user instanceof User && $this->pausedUser($user, $team);
    }

    private function pausedUser(User $user, Team $team): bool
    {
        return Enrolment::query()->where('section_id', $team->section_id)->where('user_id', $user->id)->where('status', Enrolment::PAUSED)->exists();
    }

    private function team(Request $request): ?Team
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return null;
        }

        return $this->teamOf($user);
    }

    /**
     * The team a signed-in person plays on. An instructor who has just opened a rehearsal plays that one, even if they
     * have rehearsed in another class; everyone else has one team.
     */
    private function teamOf(User $user): ?Team
    {
        $picked = session('rehearsal_team');
        if (is_int($picked)) {
            $team = $user->teams()->with('section')->where('teams.id', $picked)->first();
            if ($team !== null) {
                return $team;
            }
        }

        // Item 34: a staff login that is on a real team and has a rehearsal plays the rehearsal after signing in again.
        if (! $user->isStudent()) {
            $rehearsal = $user->teams()->with('section')->where('teams.rehearsal', true)->orderByDesc('teams.id')->first();
            if ($rehearsal !== null) {
                return $rehearsal;
            }
        }

        return $user->teams()->with('section')->orderBy('teams.id')->first();
    }

    /**
     * The seats the signed-in member holds on their team.
     *
     * @return list<string>
     */
    private function seats(Request $request, Team $team): array
    {
        return Seats::held($team->members()->where('users.id', $request->user()?->id)->first()?->pivot);
    }

    /**
     * The form a team's CHRO uses to give seats to teammates (RW-D29), or null when it does not apply: not the CHRO,
     * a team of one, a rehearsal, or someone only looking.
     *
     * @param  list<string>  $seats
     * @return array<string, mixed>|null
     */
    private function seatSet(Team $team, array $seats, bool $viewOnly): ?array
    {
        if ($viewOnly || $team->rehearsal || ! in_array('chro', $seats, true)) {
            return null;
        }
        $people = [];
        foreach ($team->members()->orderBy('team_members.id')->get() as $member) {
            $people[] = ['id' => $member->id, 'name' => $member->name, 'seats' => Seats::held($member->pivot)];
        }

        return count($people) < 2 ? null : ['people' => $people];
    }

    /** The team's CHRO gives seats to a teammate. Only the CHRO seat can do this, and it stays held. */
    public function giveSeats(Request $request, int $year): RedirectResponse
    {
        [$team] = $this->playable($request, $year);
        abort_unless(in_array('chro', $this->seats($request, $team), true), 403);
        $data = $request->validate(['person' => ['required', 'integer'], 'seats' => ['nullable', 'array'], 'seats.*' => ['string', Rule::in(Seats::ALL)]]);
        $person = User::query()->whereKey((int) $data['person'])->whereIn('id', $team->members()->select('users.id'))->first();
        abort_if($person === null, 404);
        $words = (array) $this->content->file('common')['seats_set'];
        try {
            $this->roster->setSeats($team->section, $person, array_values((array) ($data['seats'] ?? [])), keepChro: true);
        } catch (RuntimeException) {
            return back()->withErrors(['seats' => (string) $words['keep_chro']]);
        }

        return back()->with('seats_saved', (string) $words['saved']);
    }

    /**
     * The people at the table in a year.
     *
     * @param  array<string, mixed>  $years
     * @return array<string, array<string, mixed>>
     */
    private function person(array $years, int $year): array
    {
        /** @var array<string, array<string, mixed>> $people */
        $people = $years['talk'][(string) $year];

        return $people;
    }

    private function line(string $file, string ...$path): string
    {
        $value = $this->content->file($file);
        foreach ($path as $key) {
            $value = is_array($value) ? ($value[$key] ?? '') : '';
        }

        return (string) $value;
    }

    /**
     * The figures a participant sees for a year.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function figures(array $row): array
    {
        return [
            'year' => $row['year'], 'profit' => $row['profit'], 'revenue' => $row['revenue'], 'headcount' => $row['headcount'],
            'trust' => $row['trust'], 'strain' => $row['strain'], 'incidents' => $row['incidents'], 'bench' => $row['expert_bench'], 'stalled' => $row['stalled'] ?? 0.0, 'checking' => $row['wall_ratio'] ?? 0.0,
            'delivery_levels' => $row['delivery_levels'], 'operations_levels' => $row['operations_levels'], 'notes' => $row['notes'],
        ];
    }
}
