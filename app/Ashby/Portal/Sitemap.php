<?php

namespace App\Ashby\Portal;

use App\Ashby\Content\ContentPack;
use App\Models\Section;
use App\Models\User;

/**
 * Every page a person can reach, in groups, with one line on each: the All pages screen reads from here, as in the
 * Marketing Strategy portal. Pages only: no answers, no figures and no future.
 */
final class Sitemap
{
    public function __construct(private readonly ContentPack $content) {}

    /**
     * @return list<array{title: string, about: string, links: list<array{label: string, about: string, href: string}>}>
     */
    public function staff(User $user): array
    {
        $f = $this->content->file('faculty');
        $nav = (array) $f['nav'];
        $g = (array) $f['portal']['sitemap'];
        $name = fn (string $key): string => (string) preg_replace('/^\d+\.\s*/', '', (string) $nav[$key]);
        $general = $user->isAdmin()
            ? [
                $this->link($nav['dashboard'], (string) $f['portal']['dashboard']['lead'], '/admin/dashboard'),
                $this->link($nav['admin'], (string) $f['admin']['lead'], '/admin'),
                $this->link($nav['archived'], (string) $f['admin']['archived_page']['lead'], '/admin/archived'),
                $this->link($nav['instructors'], (string) $f['admin']['instructors']['lead'], '/admin/instructors'),
            ]
            : [
                $this->link($nav['dashboard'], (string) $f['portal']['dashboard']['lead_faculty'], '/faculty/dashboard'),
                $this->link($nav['classes'], (string) $f['lead'], '/faculty'),
            ];
        $groups = [['title' => (string) $g['general'][0], 'about' => (string) $g['general'][1], 'links' => $general]];
        $sections = $user->isAdmin() ? Section::query()->current()->orderByDesc('id')->get() : $user->sections()->current()->orderByDesc('sections.id')->get();
        foreach ($sections as $section) {
            $id = $section->id;
            $about = fn (string $key): string => (string) ($f['pages'][$key]['lead'] ?? '');
            $groups[] = ['title' => $section->name, 'about' => (string) $g['class'][1], 'links' => [
                $this->link($name('start'), (string) $f['start']['lead'], '/faculty/'.$id),
                $this->link($name('setup'), $about('setup'), '/faculty/'.$id.'/setup'),
                $this->link($name('roster'), (string) $f['roster']['lead'], '/faculty/'.$id.'/roster'),
                $this->link($name('run'), $about('run'), '/faculty/'.$id.'/'.$section->currentYear()),
                $this->link($name('teach'), $about('teach'), '/faculty/'.$id.'/teach'),
                $this->link($name('after'), $about('after'), '/faculty/'.$id.'/after'),
                $this->link($name('replay'), $about('replay'), '/faculty/'.$id.'/replay'),
            ]];
        }
        $groups[] = ['title' => (string) $g['help'][0], 'about' => (string) $g['help'][1], 'links' => [
            $this->link($nav['help'], (string) $g['help_manual'], '/faculty/help'),
            $this->link((string) $f['portal']['pages'], (string) $g['help_pages'], '/faculty/pages'),
        ]];

        return $groups;
    }

    /** @return array{label: string, about: string, href: string} */
    private function link(mixed $label, string $about, string $href): array
    {
        return ['label' => (string) $label, 'about' => $about, 'href' => $href];
    }
}
