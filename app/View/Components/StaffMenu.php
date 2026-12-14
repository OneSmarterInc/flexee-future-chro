<?php

namespace App\View\Components;

use App\Ashby\Content\ContentPack;
use App\Ashby\Portal\Frame;
use App\Models\Section;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The instructor's and the administrator's left menu (F2, F3), drawn in the navy column of the frame: the general
 * pages, then a gold-edged block for the class that is open, with its pages in groups and a class switcher.
 */
class StaffMenu extends Component
{
    public function __construct(public ?int $sectionId = null) {}

    public function render(): View
    {
        $user = auth()->user();
        $isAdmin = $user instanceof User && $user->isAdmin();
        $frame = app(Frame::class);
        $id = $frame->sectionId ?? $this->sectionId;
        $classes = [];
        if ($user instanceof User) {
            $found = $isAdmin ? Section::query()->current()->orderByDesc('id')->get(['id', 'name']) : $user->sections()->current()->orderByDesc('sections.id')->get(['sections.id', 'sections.name']);
            $classes = $found->map(fn (Section $s): array => ['id' => $s->id, 'name' => $s->name])->values()->all();
        }
        $section = $id === null ? null : Section::query()->find($id);
        $faculty = app(ContentPack::class)->file('faculty');

        return view('components.staff-menu', [
            'N' => (array) $faculty['nav'],
            'P' => (array) $faculty['portal'],
            'isAdmin' => $isAdmin,
            'classes' => $classes,
            'section' => $section === null ? null : ['id' => $section->id, 'name' => $section->name, 'run' => $section->currentYear()],
            'here' => $frame->here,
        ]);
    }
}
