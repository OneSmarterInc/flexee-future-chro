<?php

namespace App\View\Components;

use App\Ashby\Content\ContentPack;
use App\Ashby\Portal\Frame;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The body of a staff page: its notice and its page help. The menu itself is drawn by the frame (<x-site>), which
 * learns here which class is open and which item to light. Blade builds this component before the frame draws.
 */
class Staff extends Component
{
    public function __construct(public ?int $sectionId = null, public string $here = '')
    {
        app(Frame::class)->staff($sectionId, $here);
    }

    public function render(): View
    {
        $faculty = app(ContentPack::class)->file('faculty');

        return view('components.staff', [
            'notices' => (array) $faculty['notice'],
            'pageHelp' => (array) $faculty['page_help'],
        ]);
    }
}
