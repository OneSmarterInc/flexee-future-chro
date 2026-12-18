<?php

namespace App\Http\Controllers\Ashby;

use App\Ashby\Admin\Calendar;
use App\Ashby\Admin\ClassFactory;
use App\Ashby\Content\ContentPack;
use App\Ashby\Engine\ModelData;
use App\Ashby\Game\PlayState;
use App\Ashby\Help\Manual;
use App\Ashby\Portal\AdminDashboard;
use App\Ashby\Portal\ClassStrip;
use App\Ashby\Reporting\ReportingOAuth;
use App\Http\Controllers\Controller;
use App\Models\ReportingConnection;
use App\Models\Section;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/**
 * The administrator's page: instructor logins, classes, and who teaches which class.
 */
class AdminController extends Controller
{
    public function __construct(private readonly ContentPack $content, private readonly ClassFactory $factory, private readonly Manual $manual) {}

    /** Classes: every class on the site, and a new one (RW-D35). */
    /** Walk 11 Dec item 1: archived classes have their own page under Classes. */
    public function archived(Request $request): View
    {
        return $this->index($request, true);
    }

    /** The administrator's dashboard (Vikram, 16 Dec 2026): the site at a glance, then every class as a card. */
    public function dashboard(Request $request, AdminDashboard $dashboard, ClassStrip $strip): View
    {
        $this->admin($request);
        $sections = Section::query()->current()->withCount(['teams', 'enrolments'])->orderByDesc('id')->get();

        return view('ashby.faculty.admin-dashboard', [
            'dashboard' => $dashboard->figures(),
            'sections' => $sections->map(fn (Section $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'teams' => (int) $s->getAttribute('teams_count'),
                'people' => (int) $s->getAttribute('enrolments_count'),
                'lead' => $s->owner()?->name,
                'strip' => $strip->for($s),
            ])->values()->all(),
            'words' => ['faculty' => $this->content->file('faculty'), 'common' => $this->content->file('common')],
        ]);
    }

    public function index(Request $request, bool $showArchived = false): View
    {
        $this->admin($request);
        $words = $this->content->file('faculty');
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $showArchived = $showArchived || $request->boolean('archived');
        $classes = [];
        $query = Section::query()->with('staff')->withCount('enrolments')->orderByDesc('id');
        $showArchived ? $query->whereNotNull('archived_at') : $query->current();
        foreach ($query->get() as $section) {
            $lead = $section->staff->first(fn (User $u): bool => $u->pivot?->getAttribute('role') === 'owner');
            $classes[] = [
                'id' => $section->id,
                'name' => $section->name,
                'format' => $section->format,
                'length' => $section->length,
                'lead' => $lead === null ? null : ['id' => $lead->id, 'name' => $lead->name],
                'co' => $section->staff->filter(fn (User $u): bool => $u->pivot?->getAttribute('role') === 'co')->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->values()->all(),
                'people' => (int) $section->getAttribute('enrolments_count').($section->capacity === null ? '' : ' / '.$section->capacity),
                'open_through' => $section->open_through,
                'can_delete' => $section->open_through < 2027,
                'archived' => $section->archived_at !== null,
                'delete_on' => ClassFactory::deleteOn($section)?->format('j M Y'),
            ];
        }

        return view('ashby.faculty.admin', [
            'classes' => $classes,
            'archivedCount' => Section::query()->whereNotNull('archived_at')->count(),
            'showArchived' => $showArchived,
            'due' => $this->factory->due()->map(fn (Section $s): array => ['id' => $s->id, 'name' => $s->name, 'archived' => $s->archived_at?->format('j M Y')])->values()->all(),
            'keepUntil' => now()->addDays(ClassFactory::KEEP_DAYS)->format('j M Y'),
            'instructors' => $this->instructorList(),
            'me' => $user->id,
            'timezones' => self::timezones(),
            'futures' => ModelData::FUTURES,
            'tour' => $user->needsTour('admin') ? $this->manual->tour('admin') : null,
            'tourWords' => $this->manual->words(),
            'words' => ['faculty' => $words, 'common' => $this->content->file('common')],
        ]);
    }

    /** Instructors: sign-ins for the people who run classes, and the reporting connector (RW-D35). */
    public function instructors(Request $request): View
    {
        $this->admin($request);
        $leads = [];
        foreach (Section::query()->current()->with('staff')->orderBy('name')->get() as $section) {
            foreach ($section->staff as $u) {
                if ($u->pivot?->getAttribute('role') === 'owner') {
                    $leads[$u->id][] = $section->name;
                }
            }
        }

        return view('ashby.faculty.instructors', [
            'instructors' => array_map(fn (array $i): array => $i + ['leads' => $leads[$i['id']] ?? []], $this->instructorList()),
            'passwords' => $request->session()->get('one_time_passwords'),
            'reporting' => $this->reporting(),
            'words' => ['faculty' => $this->content->file('faculty'), 'common' => $this->content->file('common')],
        ]);
    }

    /** @return list<array{id: int, name: string, email: string, role: string}> */
    private function instructorList(): array
    {
        return array_values(User::query()->whereIn('role', [User::ROLE_FACULTY, User::ROLE_ADMIN])->orderBy('name')->get()
            ->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role])->all());
    }

    /**
     * Time zones by place, with the region after it: "New York (America)".
     *
     * @return array<string, string>
     */
    public static function timezones(): array
    {
        $out = [];
        foreach (DateTimeZone::listIdentifiers() as $zone) {
            $parts = explode('/', $zone);
            $place = str_replace('_', ' ', (string) end($parts));
            $out[$zone] = count($parts) > 1 ? $place.' ('.str_replace('_', ' ', $parts[0]).')' : $place;
        }

        return $out;
    }

    /**
     * The reporting connector: its address and who has connected.
     *
     * @return array<string, mixed>
     */
    private function reporting(): array
    {
        $connections = [];
        foreach (ReportingConnection::query()->with(['client', 'user'])->latest()->limit(20)->get() as $c) {
            $connections[] = [
                'id' => $c->id,
                'client' => $c->client->label(),
                'by' => $c->user->name ?? '',
                'last_used' => $c->last_used_at?->diffForHumans(),
                'active' => $c->isActive(),
            ];
        }

        return ['enabled' => (bool) config('ashby.reporting.enabled'), 'url' => ReportingOAuth::resource(), 'connections' => $connections];
    }

    public function revokeReporting(Request $request, string $connection): RedirectResponse
    {
        $this->admin($request);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        app(ReportingOAuth::class)->revoke(ReportingConnection::query()->findOrFail($connection), $user);

        return back();
    }

    /** Make a class, step 1 of 4: its details. */
    public function newClass(Request $request): View
    {
        $this->admin($request);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('ashby.faculty.admin-steps', [
            'step' => 'details',
            'section' => null,
            'instructors' => $this->instructorList(),
            'me' => $user->id,
            'timezones' => self::timezones(),
            'words' => ['faculty' => $this->content->file('faculty'), 'common' => $this->content->file('common')],
        ]);
    }

    /** Make a class, steps 2 to 4: the calendar, the instructors, and a last look before it opens. */
    public function steps(Request $request, Section $section, string $step, Calendar $calendar, ClassStrip $strip): View
    {
        $this->admin($request);
        $section->load('staff');
        $lead = $section->owner();
        $times = $calendar->localTimes($section);

        return view('ashby.faculty.admin-steps', [
            'step' => $step,
            'section' => [
                'id' => $section->id,
                'name' => $section->name,
                'format' => $section->format,
                'timezone' => $section->timezone,
                'years' => $section->years(),
                'auto_run' => $section->auto_run,
                'lead' => $lead === null ? null : ['id' => $lead->id, 'name' => $lead->name],
                'co' => $section->staff->filter(fn (User $u): bool => $u->pivot?->getAttribute('role') === 'co')->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->values()->all(),
                'strip' => $strip->for($section),
                'timed' => count(array_filter($times, fn (array $t): bool => $t['opens_at'] !== null)),
            ],
            'calendar' => $times,
            'instructors' => $this->instructorList(),
            'me' => $request->user()?->id,
            'timezones' => [],
            'words' => ['faculty' => $this->content->file('faculty'), 'common' => $this->content->file('common')],
        ]);
    }

    public function storeLogin(Request $request): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email:rfc', 'max:190']]);
        $made = $this->attempt(fn () => $this->factory->login((string) $data['name'], (string) $data['email'], User::ROLE_FACULTY));

        return to_route('admin.instructors')->with('one_time_passwords', [['email' => $made['user']->email, 'name' => $made['user']->name, 'password' => $made['password'], 'note' => 'new']])->with('notice', 'login_made');
    }

    /** A new password for an instructor login, shown once. Administrators change their own from their profile. */
    public function resetLogin(Request $request, User $user): RedirectResponse
    {
        $this->admin($request);
        abort_unless($user->role === User::ROLE_FACULTY, 404);
        $password = Str::password(12, symbols: false);
        $user->forceFill(['password' => Hash::make($password)])->save();

        return back()->with('one_time_passwords', [['email' => $user->email, 'name' => $user->name, 'password' => $password, 'note' => 'reset']]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'format' => ['required', Rule::in(ClassFactory::FORMATS)],
            'length' => ['nullable', Rule::in(PlayState::LENGTHS)],
            'instructor_id' => ['required', 'integer'],
            'teams' => ['nullable', 'integer', 'between:0,40'],
            'capacity' => ['nullable', 'integer', 'between:1,2000'],
            'timezone' => ['nullable', 'timezone:all'],
        ]);
        $section = $this->attempt(fn () => $this->factory->create(
            (string) $data['name'], (string) $data['format'], $this->instructor((int) $data['instructor_id']),
            (int) ($data['teams'] ?? 0), isset($data['capacity']) ? (int) $data['capacity'] : null, (string) ($data['timezone'] ?? 'America/New_York'), (string) ($data['length'] ?? 'slice'),
        ));

        // Made from the four steps (Marketing portal pattern): the calendar comes next.
        if ($request->boolean('steps')) {
            return to_route('admin.steps', ['section' => $section->id, 'step' => 'calendar']);
        }

        return to_route('faculty.start', ['section' => $section->id])->with('notice', 'class_made');
    }

    public function assign(Request $request, Section $section): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate(['instructor_id' => ['required', 'integer']]);
        $this->factory->setLead($section, $this->instructor((int) $data['instructor_id']));

        return back();
    }

    public function addCo(Request $request, Section $section): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate(['instructor_id' => ['required', 'integer']]);
        $this->factory->addCo($section, $this->instructor((int) $data['instructor_id']));

        return back();
    }

    public function removeCo(Request $request, Section $section, User $user): RedirectResponse
    {
        $this->admin($request);
        $this->factory->removeCo($section, $user);

        return back();
    }

    public function archive(Request $request, Section $section): RedirectResponse
    {
        $this->admin($request);
        $this->attempt(fn () => $this->factory->archive($section, ! $request->boolean('restore')));

        return back();
    }

    public function destroy(Request $request, Section $section): RedirectResponse
    {
        $this->admin($request);
        $this->attempt(fn () => $this->factory->delete($section));

        return back();
    }

    /** RW-D58: delete an archived class for good, once its name is typed in the pop-up. */
    public function purge(Request $request, Section $section): RedirectResponse
    {
        $this->admin($request);
        $typed = trim((string) $request->input('name'));
        if ($typed !== trim($section->name)) {
            $this->attempt(fn () => throw new RuntimeException('name_mismatch'));
        }
        $this->attempt(fn () => $this->factory->purge($section));

        return back()->with('notice', 'class_deleted');
    }

    /** RW-D58: the three-month pop-up. Delete the due classes ticked, or keep them three more months. */
    public function due(Request $request): RedirectResponse
    {
        $this->admin($request);
        $data = $request->validate(['ids' => ['array'], 'ids.*' => ['integer'], 'action' => ['required', Rule::in(['delete', 'keep'])]]);
        $ids = array_map('intval', (array) ($data['ids'] ?? []));
        foreach ($this->factory->due() as $section) {
            if (! in_array($section->id, $ids, true)) {
                continue;
            }
            $data['action'] === 'delete' ? $this->factory->purge($section) : $this->factory->keep($section);
        }

        return back()->with('notice', $data['action'] === 'delete' ? 'class_deleted' : 'class_kept');
    }

    /**
     * @template T
     *
     * @param  callable(): T  $change
     * @return T
     */
    private function attempt(callable $change): mixed
    {
        try {
            return $change();
        } catch (RuntimeException $e) {
            $errors = (array) $this->content->file('faculty')['errors'];
            throw ValidationException::withMessages(['admin' => (string) ($errors[$e->getMessage()] ?? $e->getMessage())]);
        }
    }

    private function instructor(int $id): User
    {
        return User::query()->whereIn('role', [User::ROLE_FACULTY, User::ROLE_ADMIN])->findOrFail($id);
    }

    private function admin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }
}
