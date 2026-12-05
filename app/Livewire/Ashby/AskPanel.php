<?php

namespace App\Livewire\Ashby;

use App\Ashby\Ai\Ask;
use App\Ashby\Content\ContentPack;
use App\Models\FacultyQuestion;
use App\Models\Section;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ask Claude, on every instructor page that belongs to a class (feature standard F13). Livewire calls do not pass
 * through route middleware, so the component works out again, on every call, whether the person may run this class.
 */
class AskPanel extends Component
{
    #[Locked]
    public int $sectionId = 0;

    #[Locked]
    public string $page = 'start';

    /** The team in view, on a team's page. */
    #[Locked]
    public ?int $teamId = null;

    public string $question = '';

    public ?string $notice = null;

    public function mount(int $sectionId, string $page = 'start', ?int $teamId = null): void
    {
        $this->sectionId = $sectionId;
        $this->page = $page;
        $section = $this->section();
        $this->teamId = $teamId !== null && $section->teams()->whereKey($teamId)->exists() ? $teamId : null;
    }

    private function section(): Section
    {
        $user = auth()->user();
        $section = Section::query()->find($this->sectionId);
        abort_unless($user instanceof User && $section instanceof Section && $section->isStaff($user), 404);

        return $section;
    }

    public function ask(Ask $ask, ContentPack $content): void
    {
        $section = $this->section();
        $user = auth()->user();
        abort_unless($user instanceof User, 404);
        $team = $this->teamId === null ? null : $section->teams()->whereKey($this->teamId)->value('name');
        $outcome = $ask->ask($user, $section, $this->page, $this->question, is_string($team) ? $team : null);
        $this->notice = ((array) $content->file('faculty')['ask']['notices'])[$outcome] ?? null;
        if ($outcome === Ask::SHOWN) {
            $this->question = '';
        }
    }

    /** Ask one of this page's starters. */
    public function starter(int $index, Ask $ask, ContentPack $content): void
    {
        $starters = (array) ((array) $content->file('faculty')['ask']['starters'])[$this->page];
        $this->question = (string) ($starters[$index] ?? '');
        $this->ask($ask, $content);
    }

    public function render(Ask $ask, ContentPack $content): View
    {
        $section = $this->section();
        $user = auth()->user();
        $words = (array) $content->file('faculty')['ask'];
        $recent = FacultyQuestion::query()->where('section_id', $section->id)->where('user_id', $user?->id)
            ->where('created_at', '>=', now()->subDays((int) config('ashby.ask.keep_days')))->orderByDesc('id')->limit(3)->get();

        return view('livewire.ashby.ask-panel', [
            'on' => $ask->on($section),
            'recent' => $recent,
            'starters' => (array) (((array) $words['starters'])[$this->page] ?? []),
            'W' => $words,
        ]);
    }
}
