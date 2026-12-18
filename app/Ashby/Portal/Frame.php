<?php

namespace App\Ashby\Portal;

/**
 * What the page frame needs to know about the page inside it: which class is open and which menu item to light.
 * A staff page sets it through <x-staff> before the frame draws, because Blade renders a component's slot first.
 */
final class Frame
{
    public ?int $sectionId = null;

    public string $here = '';

    public function staff(?int $sectionId, string $here): void
    {
        $this->sectionId = $sectionId;
        $this->here = $here;
    }
}
