<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Readings;
use PHPUnit\Framework\TestCase;

/**
 * RW-D56 and RW-D57: the starter readings and the teaching segments. A segment may never use a reading before the point
 * it is safe from, so no reading hints at a class's future before the replay.
 */
class ReadingsContentTest extends TestCase
{
    private function pack(): ContentPack
    {
        return new ContentPack(dirname(__DIR__, 3).'/resources/content/ashby');
    }

    public function test_every_reading_is_whole_and_links_with_https(): void
    {
        $ids = [];
        foreach ((array) $this->pack()->file('readings')['items'] as $r) {
            $this->assertStringStartsWith('https://', (string) $r['url'], (string) $r['id']);
            $this->assertContains($r['list'], Readings::LISTS, (string) $r['id']);
            $this->assertContains($r['safe_from'], Readings::POINTS, (string) $r['id']);
            foreach (['title', 'source', 'why'] as $field) {
                $this->assertNotSame('', trim((string) $r[$field]), "{$r['id']} has no {$field}.");
            }
            $this->assertNotContains($r['id'], $ids, 'Two readings share an id.');
            $ids[] = $r['id'];
            if ($r['list'] === 'before') {
                $this->assertSame('start', $r['safe_from'], "{$r['id']} is shown before 2027, so it must be safe from the start.");
            }
            if ($r['list'] === 'debrief') {
                $this->assertSame('debrief', $r['safe_from'], "{$r['id']} is a debrief reading.");
            }
        }
    }

    public function test_no_segment_uses_a_reading_before_it_is_safe(): void
    {
        $items = [];
        foreach ((array) $this->pack()->file('readings')['items'] as $r) {
            $items[$r['id']] = $r;
        }
        $points = [];
        foreach ((array) $this->pack()->file('teaching')['segments'] as $s) {
            $points[] = $s['point'];
            $this->assertCount(3, $s['questions'], "The {$s['point']} segment needs three questions, one for each length.");
            foreach ($s['readings'] as $id) {
                $this->assertArrayHasKey($id, $items, "The {$s['point']} segment names a reading that isn't on the list.");
                $this->assertTrue(Readings::safeAt((string) $items[$id]['safe_from'], (string) $s['point']), "The {$s['point']} segment uses {$id} before it is safe.");
            }
            foreach ($s['figures'] as $key) {
                $this->assertArrayHasKey($key, (array) $this->pack()->file('teaching')['figures'], "The {$s['point']} segment shows a figure with no label.");
            }
        }
        $this->assertSame(Readings::POINTS, $points);
    }

    public function test_safe_from_runs_in_course_order(): void
    {
        $this->assertTrue(Readings::safeAt('start', 'debrief'));
        $this->assertTrue(Readings::safeAt('2029', '2029'));
        $this->assertFalse(Readings::safeAt('2029', 'start'));
        $this->assertFalse(Readings::safeAt('debrief', '2031'));
        $this->assertFalse(Readings::safeAt('later', 'debrief'));
    }
}
