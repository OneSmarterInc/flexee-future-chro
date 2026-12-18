<?php

namespace App\Http\Controllers\Ashby;

use App\Ashby\Admin\Calendar;
use App\Ashby\Ai\Replies;
use App\Ashby\Ai\Writer;
use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\ModelData;
use App\Ashby\Faculty\Board;
use App\Ashby\Faculty\BoardView;
use App\Ashby\Faculty\Rehearsal;
use App\Ashby\Faculty\SampleClass;
use App\Ashby\Faculty\Segments;
use App\Ashby\Game\PlayState;
use App\Ashby\Game\Readings;
use App\Ashby\Help\Manual;
use App\Ashby\Portal\AdminDashboard;
use App\Ashby\Portal\ClassStrip;
use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\SectionYear;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * The instructor's board: classes, the future, opening and closing years, team rows, threads and the replay.
 */
class FacultyController extends Controller
{
    /** The AI features an instructor can switch off for a class (AI2). */
    public const AI_FEATURES = ['table', 'paragraph', 'marking', 'reading', 'debrief', 'ask'];

    public function __construct(
        private readonly Board $board,
        private readonly BoardView $view,
        private readonly ContentPack $content,
        private readonly Calendar $calendar,
        private readonly Writer $writer,
        private readonly Replies $replies,
        private readonly Manual $manual,
        private readonly Readings $readings,
        private readonly Segments $segments,
        private readonly PlayState $state,
    ) {}

    /** The instructor's dashboard (Vikram, 16 Dec 2026): their classes at a glance, then each class as a card. */
    public function dashboard(Request $request, AdminDashboard $dashboard, ClassStrip $strip): View|RedirectResponse
    {
        $user = $this->staffUser($request);
        if ($user->isAdmin()) {
            return to_route('admin.dashboard');
        }
        $sections = $user->sections()->current()->withCount(['teams', 'enrolments'])->orderByDesc('sections.id')->get();

        return view('ashby.faculty.dashboard', [
            'dashboard' => $dashboard->figures($user),
            'sections' => $sections->map(fn (Section $s): array => ['id' => $s->id, 'name' => $s->name, 'teams' => (int) $s->getAttribute('teams_count'), 'people' => (int) $s->getAttribute('enrolments_count'), 'strip' => $strip->for($s)])->values()->all(),
            'words' => $this->words(),
        ]);
    }

    public function home(Request $request, ClassStrip $strip): View|RedirectResponse
    {
        $user = $this->staffUser($request);
        // RW-D35: an administrator's list of classes is the admin Classes page.
        if ($user->isAdmin()) {
            return to_route('admin');
        }
        $sections = $user->sections()->current()->withCount(['teams', 'enrolments'])->orderByDesc('sections.id')->get();

        return view('ashby.faculty.home', [
            'sections' => $sections->map(fn (Section $s): array => ['id' => $s->id, 'name' => $s->name, 'teams' => (int) $s->getAttribute('teams_count'), 'people' => (int) $s->getAttribute('enrolments_count'), 'strip' => $strip->for($s)])->values()->all(),
            'futures' => ModelData::FUTURES,
            'words' => $this->words(),
        ]);
    }

    public function sample(Request $request, SampleClass $sample): RedirectResponse
    {
        $user = $this->staffUser($request);
        $data = $request->validate(['future' => ['required', 'in:'.implode(',', ModelData::FUTURES)]]);
        $section = $sample->make($user, (string) $data['future']);

        return to_route('faculty.board', ['section' => $section->id, 'year' => $section->lastYear()]);
    }

    /** Start here: the checklist and what needs the instructor now. */
    public function start(Request $request, Section $section): View
    {
        return $this->render($request, $section, 'start', null);
    }

    /** Set up: the future, the calendar and the AI switches. */
    public function setup(Request $request, Section $section): View
    {
        return $this->render($request, $section, 'setup', null);
    }

    /** Run the year: the year strip, open and close, and the live team rows. */
    public function show(Request $request, Section $section, ?int $year = null): View
    {
        return $this->render($request, $section, 'run', $year);
    }

    /**
     * RW-D62: the Next step card for pages this controller does not draw (People and teams).
     *
     * @return array{key: string, vars: array<string, int|string>, href: string}
     */
    public function nextStep(Section $section): array
    {
        $states = array_map(fn (int $y): array => ['year' => $y, 'state' => $this->board->state($section, $y)], $section->years());

        return $this->startData($section, $states, $this->calendar->localTimes($section))['now'];
    }

    /** RW-D62: Teach this now, on its own page. */
    public function teach(Request $request, Section $section): View
    {
        return $this->render($request, $section, 'teach', null);
    }

    /** After the year: across the class, the class reading and the threads. */
    public function after(Request $request, Section $section, ?int $year = null): View
    {
        return $this->render($request, $section, 'after', $year ?? ($section->closed_through >= 2027 ? $section->closed_through : $section->currentYear()));
    }

    /** Replay: each team in all three futures, and the debrief note. */
    public function replay(Request $request, Section $section): View
    {
        return $this->render($request, $section, 'replay', $section->lastYear());
    }

    /** @param  array<string, mixed>  $extra */
    private function render(Request $request, Section $section, string $page, ?int $year, array $extra = []): View
    {
        $this->staff($request, $section);
        $year ??= $section->currentYear();
        if (! in_array($year, $section->years(), true)) {
            abort(404);
        }
        $teams = $this->view->teams($section, $year);
        $user = $this->staffUser($request);
        $classes = $user->isAdmin() ? Section::query()->current()->orderByDesc('id')->get(['id', 'name']) : $user->sections()->current()->orderByDesc('sections.id')->get(['sections.id', 'sections.name']);

        $states = array_map(fn (int $y): array => ['year' => $y, 'state' => $this->board->state($section, $y)], $section->years());
        $calendar = $this->calendar->localTimes($section);

        return view('ashby.faculty.board', [
            'page' => $page,
            'start' => $page === 'start' ? $this->startData($section, $states, $calendar) : null,
            // RW-D62: the one thing that needs the instructor now, on every class page.
            'nextStep' => $page === 'start' ? null : $this->startData($section, $states, $calendar)['now'],
            'section' => [
                'id' => $section->id, 'name' => $section->name, 'future' => $section->future, 'future_drawn' => $section->future_drawn,
                'future_locked' => $this->board->anyConfirmed($section), 'format' => $section->format, 'timezone' => $section->timezone,
                'auto_run' => $section->auto_run,
                'guided' => $section->guided,
                // Walk 11 Dec item 2: a drawn future stays hidden from faculty too, unless an instructor asks to see it.
                'future_seen' => $section->future_seen_at?->setTimezone($section->timezone)->format('j M Y, g:i a'),
                'show_future' => ! $section->future_drawn || (bool) session('show_future'),
            ],
            'readings' => $page === 'setup' ? $this->readings->forClass($section) : null,
            // RW-D67: Run the year carries the teaching plan too, in a pop-up.
            'teach' => in_array($page, ['teach', 'run'], true) ? $this->segments->panel($section, is_string($request->query('teach')) ? $request->query('teach') : null) : null,
            'teachLink' => $page === 'run' ? (string) ($this->segments->panel($section)['segment']['title'] ?? '') : '',
            'calendar' => $calendar,
            'ai' => [
                'available' => $this->writer->available(),
                'features' => array_map(fn (string $f): array => ['id' => $f, 'on' => $section->aiOn($f)], self::AI_FEATURES),
                'reading' => SectionYear::query()->where('section_id', $section->id)->where('year', $year)->first(['reading', 'reading_note'])?->only(['reading', 'reading_note']),
                'debrief' => ['text' => $section->debrief, 'note' => $section->debrief_note],
            ],
            'isAdmin' => $user->isAdmin(),
            'classes' => $classes->map(fn (Section $s): array => ['id' => $s->id, 'name' => $s->name])->values()->all(),
            'year' => $year,
            'years' => $states,
            'teams' => $teams,
            'panel' => $this->view->panel($teams, $year),
            'replay' => $year === $section->lastYear() || $page === 'replay' ? $this->view->replay($section) : null,
            'lastYear' => $section->lastYear(),
            // PA-8: the assumptions sheet reveals how the model works, so it shows only on Replay, once the replay is open.
            'assumptions' => $page === 'replay' ? json_decode((string) file_get_contents(base_path('economics/fixtures/assumptions.json')), true) : null,
            'tour' => $user->needsTour('instructor') ? $this->manual->tour('instructor') : null,
            'tourWords' => $this->manual->words(),
            'futures' => ModelData::FUTURES,
            'words' => $this->words(),
        ] + $extra);
    }

    public function future(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        $data = $request->validate(['future' => ['required', 'in:draw,'.implode(',', ModelData::FUTURES)]]);

        return $this->attempt(fn () => $this->board->setFuture($section, (string) $data['future']), notice: 'future_set');
    }

    /** Walk 11 Dec item 2: show a future that was drawn at random, once, and note that an instructor looked. */
    public function showFuture(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        if ($section->future_drawn) {
            $section->forceFill(['future_seen_at' => now()])->save();
        }

        return back()->with('show_future', true);
    }

    /** RW-D56: an instructor's change to this class's readings. */
    public function readings(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        $data = $request->validate([
            'action' => ['required', 'in:hide,show,up,down,remove,add'],
            'id' => ['nullable', 'string', 'max:40'],
            'title' => ['required_if:action,add', 'nullable', 'string', 'max:200'],
            'source' => ['required_if:action,add', 'nullable', 'string', 'max:120'],
            'when' => ['nullable', 'string', 'max:40'],
            'why' => ['required_if:action,add', 'nullable', 'string', 'max:300'],
            'url' => ['required_if:action,add', 'nullable', 'url:https', 'max:500'],
            'list' => ['required_if:action,add', 'nullable', 'in:'.implode(',', Readings::ADDABLE)],
        ]);

        return $this->attempt(fn () => $this->readings->change($section, (string) $data['action'], isset($data['id']) ? (string) $data['id'] : null, $data), notice: 'readings_saved');
    }

    /** RW-D57: a teaching segment as a one-page handout, with the class's figures for the instructor's copy. */
    public function teachPrint(Request $request, Section $section, string $point): View
    {
        $this->staff($request, $section);
        abort_unless(in_array($point, Segments::reached($section), true), 404);

        return view('ashby.faculty.teach-print', [
            'teach' => $this->segments->panel($section, $point),
            'withFigures' => $request->boolean('figures'),
            'length' => in_array($request->query('length'), ['15', '30', '45'], true) ? (string) $request->query('length') : '30',
            'section' => ['id' => $section->id, 'name' => $section->name],
            'words' => $this->words(),
        ]);
    }

    /** PA-7: the guided first year, for MBA classes. It can change until a team confirms 2027. */
    public function guided(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        $data = $request->validate(['guided' => ['required', 'boolean']]);
        if ($this->board->anyConfirmed($section)) {
            return back()->withErrors(['board' => (string) $this->content->file('faculty')['guided']['locked']]);
        }
        $section->update(['guided' => (bool) $data['guided']]);

        return back()->with('notice', 'guided_saved');
    }

    /** Opens the instructor's own rehearsal team and goes to the play page (RW-D26). */
    public function rehearse(Request $request, Section $section, Rehearsal $rehearsal): RedirectResponse
    {
        $this->staff($request, $section);
        $user = $this->staffUser($request);
        try {
            $team = $rehearsal->start($section, $user);
        } catch (RuntimeException $e) {
            return $this->failed($e);
        }
        $request->session()->put('rehearsal_team', $team->id);

        return to_route('play');
    }

    /** Throws the rehearsal away and starts a new one. */
    public function rehearseAgain(Request $request, Section $section, Rehearsal $rehearsal): RedirectResponse
    {
        $this->staff($request, $section);
        try {
            $team = $rehearsal->again($section, $this->staffUser($request));
        } catch (RuntimeException $e) {
            return $this->failed($e);
        }
        $request->session()->put('rehearsal_team', $team->id);

        return to_route('play');
    }

    public function open(Request $request, Section $section, int $year): RedirectResponse
    {
        $this->staff($request, $section);

        return $this->attempt(fn () => $this->board->open($section, $year), $section, $year, 'year_opened');
    }

    public function close(Request $request, Section $section, int $year): RedirectResponse
    {
        $this->staff($request, $section);
        $user = $this->staffUser($request);

        return $this->attempt(fn () => $this->board->close($section, $year, $user), $section, $year, 'year_closed');
    }

    public function reopen(Request $request, Section $section, Team $team, int $year): RedirectResponse
    {
        $this->staff($request, $section);
        abort_unless($team->section_id === $section->id, 404);

        return $this->attempt(fn () => $this->board->reopen($team, $year), $section, $year, 'year_reopened');
    }

    public function saveCalendar(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        $data = $request->validate([
            'years' => ['array'],
            'years.*.opens_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'years.*.closes_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'auto_run' => ['required', 'boolean'],
        ]);
        /** @var array<int|string, array{opens_at?: string|null, closes_at?: string|null}> $years */
        $years = (array) ($data['years'] ?? []);

        return $this->attempt(fn () => $this->calendar->save($section, $years, (bool) $data['auto_run']), notice: 'calendar_saved');
    }

    public function fillCalendar(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        $data = $request->validate(['first' => ['required', 'date_format:Y-m-d\TH:i']]);

        return $this->attempt(fn () => $this->calendar->fill($section, (string) $data['first']), notice: 'calendar_saved');
    }

    /** Turns one AI feature on or off for this class. */
    public function switchAi(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);
        $data = $request->validate(['feature' => ['required', 'in:'.implode(',', self::AI_FEATURES)], 'on' => ['required', 'boolean']]);
        $off = array_values(array_diff($section->ai_off ?? [], [(string) $data['feature']]));
        if (! (bool) $data['on']) {
            $off[] = (string) $data['feature'];
        }
        $section->update(['ai_off' => $off]);

        return back()->with('notice', 'ai_saved');
    }

    /** The instructor's mark for a team's paragraph (F10). It sits beside the result and never feeds it. */
    public function mark(Request $request, Section $section, Team $team, int $year): RedirectResponse
    {
        $this->staff($request, $section);
        $row = $this->paragraphRow($section, $team, $year);
        $data = $request->validate([
            'score' => ['nullable', 'integer', 'between:0,10'],
            'adjustment' => ['nullable', 'integer', 'between:-10,10'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['score' => 'score', 'adjustment' => 'adjustment', 'note' => 'note']);
        $note = trim((string) ($data['note'] ?? ''));
        $row->update([
            'writing_score' => ($data['score'] ?? null) === null ? null : (int) $data['score'],
            'writing_adjustment' => (int) ($data['adjustment'] ?? 0),
            'writing_note' => $note === '' ? null : $note,
        ]);

        return to_route('faculty.after', ['section' => $section->id, 'year' => $year])->with('notice', 'mark_saved')->with('tab', 'marks');
    }

    /** Asks for a draft mark. The instructor still decides. */
    public function markDraft(Request $request, Section $section, Team $team, int $year): RedirectResponse|JsonResponse
    {
        $this->staff($request, $section);
        $row = $this->paragraphRow($section, $team, $year);
        try {
            $this->replies->markDraft($team, $row);
        } catch (RuntimeException $e) {
            $errors = (array) $this->content->file('faculty')['errors'];
            $message = (string) ($errors[$e->getMessage()] ?? $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['drafted' => false, 'error' => $message], 422);
            }

            return back()->with('tab', 'marks')->withErrors(['board' => $message]);
        }
        if ($request->wantsJson()) {
            return response()->json(['drafted' => $row->writing_draft !== null]);
        }

        return back()->with('notice', 'draft_made')->with('tab', 'marks');
    }

    /** RW-D69: the grade page, as in DigitalCo: the team's work on the left, the four parts on the right. */
    public function grade(Request $request, Section $section, Team $team, int $year): View
    {
        $this->staff($request, $section);
        $row = $this->paragraphRow($section, $team, $year);
        $shown = $this->state->shownRow($team, $year);

        return $this->render($request, $section, 'grade', $year, ['grade' => [
            'team' => ['id' => $team->id, 'name' => $team->name],
            'paragraph' => (string) $row->paragraph,
            'reply' => $row->feedback,
            'figures' => $shown,
            'draft' => $row->writing_draft,
            'draft_note' => $row->writing_draft_note,
            'parts' => $row->grade_parts,
            'total' => $row->grade_total === null ? null : (float) $row->grade_total,
            'note' => $row->writing_note,
            'feedback' => $row->grade_feedback,
            'graded' => $row->writingMark() !== null,
        ]]);
    }

    /** RW-D69: saves the four parts (AI score plus adjustment, each kept from 0 to 2.5), the total, the note and the feedback. */
    public function saveGrade(Request $request, Section $section, Team $team, int $year): RedirectResponse
    {
        $this->staff($request, $section);
        $row = $this->paragraphRow($section, $team, $year);
        $data = $request->validate([
            'adjust' => ['required', 'array', 'size:4'],
            'adjust.*' => ['required', 'numeric', 'between:-2.5,2.5'],
            'note' => ['nullable', 'string', 'max:1000'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);
        /** @var array<string, mixed> $stored */
        $stored = (array) $row->writing_draft;
        /** @var list<array<string, mixed>> $draft */
        $draft = array_values((array) ($stored['parts'] ?? []));
        $parts = [];
        foreach (array_values((array) $data['adjust']) as $i => $adjust) {
            $one = (array) ($draft[$i] ?? []);
            $ai = array_key_exists('score', $one) ? (float) $one['score'] : null;
            $parts[] = ['ai' => $ai, 'adjustment' => (float) $adjust, 'reason' => (string) ($one['reason'] ?? ''), 'final' => max(0.0, min(2.5, (float) $ai + (float) $adjust))];
        }
        $total = array_sum(array_column($parts, 'final'));
        $note = trim((string) ($data['note'] ?? ''));
        $feedback = trim((string) ($data['feedback'] ?? ''));
        $row->update([
            'grade_parts' => $parts,
            'grade_total' => $total,
            // The whole-number score stays filled, so older readers of the grade keep working.
            'writing_score' => (int) round($total),
            'writing_adjustment' => 0,
            'writing_note' => $note === '' ? null : $note,
            'grade_feedback' => $feedback === '' ? null : $feedback,
            'grade_feedback_at' => $feedback === '' ? null : now(),
        ]);

        return to_route('faculty.after', ['section' => $section->id, 'year' => $year])->with('notice', 'grade_saved')->with('tab', 'marks');
    }

    /**
     * The teaching note shown beside a page when you open it as a team (F14): what the step is for, then the year's
     * question to ask, what to watch for and the time it takes, which is our expectation and not yet measured (H5).
     *
     * @return array{step: string, lines: list<string>, time: string|null, back: string, words: array<string, mixed>}
     */
    private function teachingNote(Section $section, int $year, int $step): array
    {
        $words = (array) $this->content->file('faculty')['teaching'];
        $key = Manual::STEPS[$step] ?? Manual::STEPS[0];
        $lines = [];
        $time = null;
        foreach ($this->manual->sections('instructor') as $note) {
            if ($note['id'] !== 'teach-'.$year) {
                continue;
            }
            foreach ($note['body'] as $item) {
                if (! is_string($item)) {
                    continue;
                }
                if (str_starts_with($item, 'Time:')) {
                    $time = $item;
                } elseif (str_starts_with($item, 'Ask:') || str_starts_with($item, 'Watch for:')) {
                    $lines[] = $item;
                }
            }
        }

        return ['step' => (string) ((array) $words['steps'])[$key], 'lines' => $lines, 'time' => $time, 'back' => '/faculty/'.$section->id.'/'.$year, 'words' => $words];
    }

    private function paragraphRow(Section $section, Team $team, int $year): TeamYear
    {
        abort_unless($team->section_id === $section->id, 404);
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', $year)->first();
        abort_if($row === null || trim((string) $row->paragraph) === '', 404);

        return $row;
    }

    public function reading(Request $request, Section $section, int $year): RedirectResponse
    {
        $this->staff($request, $section);

        return $this->attempt(fn () => $this->replies->reading($section, $year), notice: 'reading_made');
    }

    public function debrief(Request $request, Section $section): RedirectResponse
    {
        $this->staff($request, $section);

        return $this->attempt(fn () => $this->replies->debrief($section), notice: 'debrief_made');
    }

    /** The participant's screen for one team and year, view only. */
    public function asTeam(Request $request, Section $section, Team $team, int $year, PlayController $play): View
    {
        $this->staff($request, $section);
        abort_unless($team->section_id === $section->id, 404);
        $row = TeamYear::query()->where('team_id', $team->id)->where('year', $year)->first();
        abort_if($row === null, 404);
        $props = $play->playProps($team, $row, $year, [], viewOnly: true);

        $step = PlayController::step($request, (bool) $props['confirmed']);

        return view('ashby.play', $props + ['step' => $step, 'teamId' => $team->id, 'tour' => null, 'tourWords' => [], 'teaching' => $this->teachingNote($section, $year, $step)]);
    }

    private function attempt(callable $action, ?Section $section = null, ?int $year = null, ?string $notice = null): RedirectResponse
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            $errors = (array) $this->content->file('faculty')['errors'];

            return back()->withErrors(['board' => (string) ($errors[$e->getMessage()] ?? $e->getMessage())]);
        }

        $back = $section !== null && $year !== null ? to_route('faculty.board', ['section' => $section->id, 'year' => $year]) : back();

        return $notice === null ? $back : $back->with('notice', $notice);
    }

    /**
     * The checklist and the one thing that needs the instructor now.
     *
     * @param  list<array{year: int, state: string}>  $states
     * @param  array<int, array{opens_at: string|null, closes_at: string|null}>  $calendar
     * @return array{steps: list<array{key: string, done: bool, href: string}>, now: array{key: string, vars: array<string, int|string>, href: string}, next: int|false, started: bool, see: array{team: string, href: string}|null}
     */
    private function startData(Section $section, array $states, array $calendar): array
    {
        $base = '/faculty/'.$section->id;
        $first = $section->years()[0];
        $teamCount = $section->teams()->count();
        $current = $section->currentYear();
        $state = collect($states)->firstWhere('year', $current)['state'] ?? 'not_open';
        $people = $section->enrolments()->count();
        $placed = DB::table('team_members')->whereIn('team_id', $section->teams()->select('id'))->distinct()->count('user_id');
        $unplaced = max(0, $people - $placed);
        // RW-D35: five steps, in the order an instructor takes them.
        $steps = [
            ['key' => 'future', 'done' => $section->future !== null, 'href' => $base.'/setup'],
            ['key' => 'people', 'done' => $people > 0, 'href' => $base.'/roster'],
            ['key' => 'teams', 'done' => $teamCount > 0 && $people > 0 && $unplaced === 0, 'href' => $base.'/roster'],
            // Done when the dates are set, or when the instructor opens years by hand (walk of 9 Dec, item 28).
            ['key' => 'calendar', 'done' => ! $section->auto_run || collect($calendar)->contains(fn ($c): bool => ! empty($c['opens_at'])), 'href' => $base.'/setup'],
            ['key' => 'open', 'done' => $section->open_through >= $first, 'href' => $base.'/'.$first],
        ];
        $run = $base.'/'.$current;
        if ($section->future === null) {
            $now = ['key' => 'no_future', 'vars' => [], 'href' => $base.'/setup'];
        } elseif ($people === 0) {
            $now = ['key' => 'no_people', 'vars' => [], 'href' => $base.'/roster'];
        } elseif ($teamCount === 0) {
            $now = ['key' => 'no_teams', 'vars' => [], 'href' => $base.'/roster'];
        } elseif ($unplaced > 0 && $section->open_through < $first) {
            $now = $unplaced === 1 ? ['key' => 'unplaced_one', 'vars' => [], 'href' => $base.'/roster'] : ['key' => 'unplaced', 'vars' => ['count' => $unplaced], 'href' => $base.'/roster'];
        } elseif ($section->closed_through >= $section->lastYear()) {
            $now = ['key' => 'finished', 'vars' => [], 'href' => $base.'/replay'];
        } elseif ($state === 'open') {
            $rows = $this->view->teams($section, $current);
            $done = count(array_filter($rows, fn (array $r): bool => $r['status'] === 'confirmed'));
            $now = $done === count($rows)
                ? ['key' => 'all_confirmed', 'vars' => ['year' => $current], 'href' => $run]
                : ['key' => count($rows) === 1 ? 'waiting_one' : 'waiting', 'vars' => ['year' => $current, 'done' => $done, 'total' => count($rows)], 'href' => $run];
        } elseif (in_array($section->closed_through, [2029, 2031], true)) {
            // RW-D62: a class segment is ready for the results just closed.
            $segment = $this->segments->panel($section)['segment'];
            $now = ['key' => 'segment', 'vars' => ['year' => $section->closed_through, 'title' => (string) ($segment['title'] ?? '')], 'href' => $base.'/teach'];
        } elseif ($section->closed_through >= $first) {
            $now = ['key' => 'between_mark', 'vars' => ['year' => $section->closed_through, 'next' => $current], 'href' => $base.'/after'];
        } elseif (! $steps[3]['done']) {
            $now = ['key' => 'no_calendar', 'vars' => [], 'href' => $base.'/setup'];
        } else {
            $now = ['key' => 'ready', 'vars' => ['year' => $current], 'href' => $run];
        }

        // The first team with a row this year, to see the participant page as it is (RW-D35).
        $see = null;
        $row = TeamYear::query()->whereIn('team_id', $section->teams()->select('id'))->where('year', $current)->orderBy('team_id')->first();
        if ($row !== null) {
            $team = Team::query()->find($row->team_id);
            $see = $team === null ? null : ['team' => $team->name, 'href' => $base.'/teams/'.$team->id.'/years/'.$current];
        }

        return ['steps' => $steps, 'now' => $now, 'next' => collect($steps)->search(fn (array $st): bool => ! $st['done']), 'started' => $section->open_through >= $first, 'see' => $see];
    }

    private function staffUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isFaculty() || $user->isAdmin()), 403);

        return $user;
    }

    private function failed(RuntimeException $e): RedirectResponse
    {
        $errors = (array) $this->content->file('faculty')['errors'];

        return back()->withErrors(['board' => (string) ($errors[$e->getMessage()] ?? $e->getMessage())]);
    }

    private function staff(Request $request, Section $section): void
    {
        abort_unless($section->isStaff($this->staffUser($request)), 403);
    }

    /** @return array<string, mixed> */
    private function words(): array
    {
        return ['faculty' => $this->content->file('faculty'), 'common' => $this->content->file('common'), 'replay' => $this->content->file('replay'),
            'readings' => $this->content->file('readings'), 'teaching' => $this->content->file('teaching')];
    }
}
