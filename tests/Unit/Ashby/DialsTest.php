<?php

namespace Tests\Unit\Ashby;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Dials;
use App\Ashby\Game\Ending;
use PHPUnit\Framework\TestCase;

/** RW-D42: six half dials, coloured by the marks stated on screen, with the number and a trend arrow. */
class DialsTest extends TestCase
{
    /** @return array<string, float> */
    private function year(float $profit, float $trust, float $strain, float $bench, float $wall, float $incidents): array
    {
        return ['profit' => $profit, 'trust' => $trust, 'strain' => $strain, 'bench' => $bench, 'checking' => $wall, 'incidents' => $incidents];
    }

    public function test_the_lights_follow_the_stated_marks(): void
    {
        $by = fn (array $dials): array => array_column($dials, 'light', 'key');
        $calm = $by(Dials::all($this->year(99e6, 65, 35, 1.02, 0.4, 0.3), $this->year(95e6, 64, 34, 1.0, 0.3, 0.2)));
        $this->assertSame(['profit' => 'green', 'strain' => 'green', 'trust' => 'green', 'bench' => 'green', 'checking' => 'green', 'incidents' => 'green'], $calm);
        $worn = $by(Dials::all($this->year(70e6, 45, 50, 0.7, 1.2, 4), $this->year(90e6, 55, 44, 0.85, 0.9, 2)));
        $this->assertSame(['profit' => 'red', 'strain' => 'red', 'trust' => 'red', 'bench' => 'red', 'checking' => 'red', 'incidents' => 'red'], $worn);
        $mid = $by(Dials::all($this->year(85e6, 55, 42, 0.9, 0.8, 1.5), $this->year(90e6, 55, 42, 0.9, 0.8, 1.5)));
        $this->assertSame(['profit' => 'amber', 'strain' => 'amber', 'trust' => 'amber', 'bench' => 'amber', 'checking' => 'amber', 'incidents' => 'amber'], $mid);
        // The marks match the replay's eight-year view, so a team never sees two colours for one figure.
        foreach ([['trust', 55.0], ['strain', 42.0], ['bench', 0.9], ['incidents', 2.0], ['trust', 45.0], ['bench', 1.0]] as [$k, $v]) {
            $this->assertSame(Ending::light($k, $v), Dials::light($k, $v), $k);
        }
    }

    public function test_the_arrows_and_the_start_of_2027(): void
    {
        $dials = array_column(Dials::all($this->year(80e6, 58, 44, 0.9, 0.5, 1), $this->year(90e6, 62, 40, 1.0, 0.5, 1)), null, 'key');
        $this->assertSame('down', $dials['profit']['trend']);
        $this->assertSame(-10.0, round($dials['profit']['value'], 1));
        $this->assertSame('up', $dials['strain']['trend']);
        $this->assertSame('flat', $dials['checking']['trend']);
        $start = array_column(Dials::all(null, null), null, 'key');
        $this->assertFalse($start['profit']['known']);
        $this->assertSame('none', $start['profit']['light']);
        $this->assertNull($start['trust']['trend']);
        $this->assertSame(90.0, Dials::angle('trust', 60.0));
    }

    public function test_every_dial_has_its_words(): void
    {
        $D = (array) (new ContentPack(dirname(__DIR__, 3).'/resources/content/ashby'))->file('results')['dials'];
        foreach (array_keys(Dials::SPEC) as $k) {
            $this->assertNotEmpty($D[$k]['label']);
            $this->assertNotEmpty($D[$k]['marks']);
        }
    }
}
