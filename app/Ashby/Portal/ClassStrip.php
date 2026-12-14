<?php

namespace App\Ashby\Portal;

use App\Ashby\Content\ContentPack;
use App\Models\Section;
use App\Models\SectionYear;
use Carbon\CarbonImmutable;
use DateTimeZone;

/**
 * The slim band under the top bar of every class page, as in the Marketing Strategy portal: which class, its format,
 * its time zone, where it stands, and which year is on now with when it opens or closes.
 */
final class ClassStrip
{
    public function __construct(private readonly ContentPack $content) {}

    /**
     * @return array{name: string, format: string, zone: string, zoneName: string, stage: string, stageLabel: string, year: int, note: string}
     */
    public function for(Section $section): array
    {
        $f = $this->content->file('faculty');
        $s = $f['portal']['strip'];
        $year = $section->currentYear();
        $stage = match (true) {
            $section->open_through < $section->years()[0] => 'not_started',
            $section->closed_through >= $section->lastYear() => 'done',
            default => 'running',
        };
        $label = match ($stage) {
            'not_started' => (string) $f['admin']['classes']['not_started'],
            'done' => (string) $s['done'],
            default => str_replace('{year}', (string) $section->open_through, (string) $f['admin']['classes']['started']),
        };
        /** @var SectionYear|null $row */
        $row = $section->calendar()->where('year', $year)->first();
        $when = fn (?\DateTimeInterface $at): string => $at === null ? '' : CarbonImmutable::instance($at)->setTimezone($section->timezone)->format('D j M, g:i a');
        $note = match (true) {
            $stage === 'done' => '',
            $year > $section->open_through => $row?->opens_at !== null ? str_replace('{when}', $when($row->opens_at), (string) $s['opens']) : (string) $s['by_hand'],
            default => $row?->closes_at !== null ? str_replace('{when}', $when($row->closes_at), (string) $s['closes']) : (string) $s['open_now'],
        };
        $zone = new DateTimeZone($section->timezone);

        return [
            'name' => $section->name,
            'format' => $f['calendar']['format'][$section->format].' · '.$f['length']['short_'.$section->length],
            'zone' => (new \DateTimeImmutable('now', $zone))->format('T'),
            'zoneName' => str_replace('_', ' ', $section->timezone),
            'stage' => $stage,
            'stageLabel' => $label,
            'year' => $year,
            'note' => $note,
        ];
    }
}
