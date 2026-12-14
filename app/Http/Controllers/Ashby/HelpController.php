<?php

namespace App\Http\Controllers\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Help\Manual;
use App\Ashby\Portal\Sitemap;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Help (H1): the participant manual for everyone, the instructor manual for staff, questions and what changed.
 */
class HelpController extends Controller
{
    public const TOURS = ['participant', 'instructor', 'admin'];

    public function __construct(private readonly Manual $manual, private readonly ContentPack $content) {}

    public function participant(Request $request): View
    {
        return $this->page($request, 'participant');
    }

    public function instructor(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isFaculty() || $user->isAdmin()), 403);

        return $this->page($request, 'instructor');
    }

    /** All pages for an instructor or an administrator: every page they can reach, in groups. */
    public function staffPages(Request $request, Sitemap $sitemap): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isFaculty() || $user->isAdmin()), 403);
        $f = $this->content->file('faculty');

        return view('ashby.pages', ['staff' => true, 'title' => (string) $f['portal']['pages'], 'lead' => (string) $f['portal']['pages_lead'], 'groups' => $sitemap->staff($user)]);
    }

    /** Marks a welcome tour done or skipped, so it isn't shown again. */
    public function tourDone(Request $request, string $tour): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && in_array($tour, self::TOURS, true), 404);
        $user->tours_done = array_values(array_unique([...($user->tours_done ?? []), $tour]));
        $user->save();

        return back();
    }

    /**
     * The tours this page can replay (S1, H1): your own tour for the page you are on, the participant tour for staff
     * who want to see what teams see, and the administrator tour for administrators.
     *
     * @return list<array{name: string, label: string, steps: list<array{title: string, text: string, anchor?: string}>}>
     */
    private function tours(mixed $user, string $audience): array
    {
        $names = ['participant'];
        if ($user instanceof User && ($user->isFaculty() || $user->isAdmin())) {
            $names = $audience === 'instructor' ? ['instructor', 'participant'] : ['participant', 'instructor'];
            if ($user->isAdmin()) {
                $names[] = 'admin';
            }
        }
        $labels = (array) ($this->manual->words()['tour_names'] ?? []);

        return array_map(fn (string $n): array => ['name' => $n, 'label' => (string) $labels[$n], 'steps' => $this->manual->tour($n)], $names);
    }

    private function page(Request $request, string $audience): View
    {
        $user = $request->user();

        return view('ashby.help', [
            'audience' => $audience,
            'sections' => $this->manual->sections($audience),
            'questions' => $this->manual->questions($audience),
            'changes' => $this->manual->changes($audience),
            'words' => ['manual' => $this->manual->words(), 'common' => $this->content->file('common')],
            'tours' => $this->tours($user, $audience),
            'isStaff' => $user instanceof User && ($user->isFaculty() || $user->isAdmin()),
        ]);
    }
}
