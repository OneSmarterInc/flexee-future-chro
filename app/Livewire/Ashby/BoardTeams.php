<?php

namespace App\Livewire\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\BoardView;
use App\Models\Section;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The teams table and the class panel on the board. It refreshes on its own so the
 * instructor sees teams move through the year (LW-D4).
 */
class BoardTeams extends Component
{
    #[Locked]
    public int $sectionId;

    #[Locked]
    public int $year;

    #[Locked]
    public string $show = 'teams';

    public function mount(int $sectionId, int $year, string $show = 'teams'): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && Section::query()->findOrFail($sectionId)->isStaff($user), 403);
        $this->sectionId = $sectionId;
        $this->year = $year;
        $this->show = $show === 'panel' ? 'panel' : 'teams';
    }

    public function render(BoardView $view, ContentPack $content): View
    {
        $section = Section::query()->findOrFail($this->sectionId);
        $teams = $view->teams($section, $this->year);

        return view('livewire.ashby.board-teams', [
            'teams' => $teams,
            'panel' => $view->panel($teams, $this->year),
            'show' => $this->show,
            'base' => '/faculty/'.$section->id,
            'words' => ['faculty' => $content->file('faculty'), 'common' => $content->file('common')],
        ]);
    }
}
