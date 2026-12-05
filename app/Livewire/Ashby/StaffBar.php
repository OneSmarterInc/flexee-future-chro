<?php

namespace App\Livewire\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Faculty\StaffBar as Bar;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The bell and the search in the instructor's header (F8, F9). Ctrl+K or / opens the search from anywhere.
 */
class StaffBar extends Component
{
    #[Locked]
    public ?int $sectionId = null;

    public string $query = '';

    public function mount(?int $sectionId = null): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->isFaculty() || $user->isAdmin()), 403);
        $this->sectionId = $sectionId;
    }

    public function render(Bar $bar, ContentPack $content): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->isFaculty() || $user->isAdmin()), 403);
        $words = (array) $content->file('faculty')['bar'];

        return view('livewire.ashby.staff-bar', [
            'items' => $bar->bell($user),
            'hits' => $bar->search($user, $this->query, $this->sectionId),
            'W' => $words,
        ]);
    }
}
