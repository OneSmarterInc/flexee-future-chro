<?php

namespace App\Livewire\Ashby;

use App\Ashby\Game\PlayState;
use App\Http\Controllers\Ashby\PlayController;
use App\Models\Team;
use App\Models\TeamYear;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The table on the play page: questions to the people in the meeting and checks on the AI-written plan.
 * It refreshes on its own so teammates see each other's questions (LW-D4). Staff see it view only.
 */
class Table extends Component
{
    #[Locked]
    public int $teamId;

    #[Locked]
    public int $year;

    #[Locked]
    public bool $viewOnly = false;

    public string $person = '';

    public string $question = '';

    public function mount(int $teamId, int $year, bool $viewOnly = false, string $person = ''): void
    {
        // Only the team itself, or staff of its class looking on, may open its table.
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $team = Team::query()->with('section')->findOrFail($teamId);
        $allowed = $viewOnly ? $team->section->isStaff($user) : $team->members()->where('users.id', $user->id)->exists();
        abort_unless($allowed, 403);
        $this->teamId = $teamId;
        $this->year = $year;
        $this->viewOnly = $viewOnly;
        $this->person = $person;
    }

    public function ask(PlayController $play, ?string $text = null): void
    {
        $text = trim($text ?? $this->question);
        if ($text === '' || mb_strlen($text) > 500) {
            return;
        }
        [$team, $row] = $this->mine($play);
        abort_unless($play->seated($this->year, $this->person), 404);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $error = $play->askAtTable($team, $row, $user, $this->person, $text);
        if ($error !== null) {
            $this->addError('question', $error);

            return;
        }
        $this->question = '';
        $this->resetErrorBag();
    }

    public function check(PlayController $play, string $id): void
    {
        [, $row] = $this->mine($play);
        $error = $play->applyCheck($row, $this->year, $id);
        abort_if($error === false, 404);
        if (is_string($error)) {
            $this->addError('check', $error);
        }
    }

    public function render(PlayController $play, PlayState $state): View
    {
        $team = Team::query()->with('section')->findOrFail($this->teamId);
        $row = $this->viewOnly
            ? TeamYear::query()->where('team_id', $team->id)->where('year', $this->year)->firstOrFail()
            : $state->yearFor($team, $this->year);
        $props = $play->playProps($team, $row, $this->year, [], $this->viewOnly);
        $people = is_array($props['people']) ? $props['people'] : [];
        $keys = [];
        foreach ($people as $p) {
            if (is_array($p) && isset($p['key'])) {
                $keys[] = (string) $p['key'];
            }
        }
        if (! in_array($this->person, $keys, true)) {
            $this->person = $keys[0] ?? '';
        }
        $current = null;
        foreach ($people as $p) {
            if (is_array($p) && ($p['key'] ?? null) === $this->person) {
                $current = $p;
            }
        }
        // The clock in the page header follows the table.
        $this->dispatch('minutes-left', minutes: $props['minutesLeft']);

        return view('livewire.ashby.table', $props + ['current' => $current]);
    }

    /**
     * The signed-in participant's own team and open year; staff and other teams can't act here.
     *
     * @return array{0: Team, 1: TeamYear}
     */
    private function mine(PlayController $play): array
    {
        abort_if($this->viewOnly, 403);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        [$team, $row] = $play->playableFor($user, $this->year, open: true);
        abort_unless($team->id === $this->teamId, 403);

        return [$team, $row];
    }
}
