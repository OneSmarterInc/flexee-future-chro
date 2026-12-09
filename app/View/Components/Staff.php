<?php

namespace App\View\Components;

use App\Ashby\Content\ContentPack;
use App\Models\Section;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The instructor's left menu and class switcher (F2, F3). It wraps the page's content, so every staff page shows the
 * same menu. Without a class it shows the pages that don't belong to one.
 */
class Staff extends Component
{
    public function __construct(public ?int $sectionId = null, public string $here = '') {}

    public function render(): View
    {
        $user = auth()->user();
        $isAdmin = $user instanceof User && $user->isAdmin();
        $classes = [];
        if ($user instanceof User) {
            $found = $isAdmin ? Section::query()->current()->orderByDesc('id')->get(['id', 'name']) : $user->sections()->current()->orderByDesc('sections.id')->get(['sections.id', 'sections.name']);
            $classes = $found->map(fn (Section $s): array => ['id' => $s->id, 'name' => $s->name])->values()->all();
        }
        $section = $this->sectionId === null ? null : Section::query()->find($this->sectionId);

        return view('components.staff', [
            'N' => (array) app(ContentPack::class)->file('faculty')['nav'],
            'notices' => (array) app(ContentPack::class)->file('faculty')['notice'],
            'pageHelp' => (array) app(ContentPack::class)->file('faculty')['page_help'],
            'isAdmin' => $isAdmin,
            'classes' => $classes,
            'runYear' => $section?->currentYear(),
        ]);
    }
}
