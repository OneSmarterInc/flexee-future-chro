<?php

namespace App\Ashby\Game;

/**
 * Which results story a team reads (item 96, RW-D41). It is chosen by what moved, not by how large the profit
 * is: profit up or down against the year before the decision, and whether work slipped, strain rose or trust
 * fell. So a team whose profit rose never reads that it had a hard year, and every story is true of its reader.
 */
final class Story
{
    /** The firm as it stood before the first decision: profit, trust and strain at the start of 2027. */
    public const START = ['profit' => 98_000_000.0, 'trust' => 60.0, 'strain' => 30.0];

    /** Strain or trust moves by more than this before the story names it. */
    public const MOVE = 2.0;

    /**
     * @param  array<string, mixed>  $last  The figures for the last year the decision ran.
     * @param  array<string, mixed>|null  $before  The figures for the year before the decision, or null in 2027.
     */
    public static function pick(array $last, ?array $before): string
    {
        $before ??= self::START;
        $up = (float) $last['profit'] >= (float) $before['profit'];
        $slipped = (float) ($last['incidents'] ?? 0) >= 1;
        $strained = (float) $last['strain'] > (float) $before['strain'] + self::MOVE;
        $trustFell = (float) $last['trust'] < (float) $before['trust'] - self::MOVE;
        $people = $strained || $trustFell;

        $what = match (true) {
            $slipped && $people => 'mixed',
            $slipped => 'slipped',
            $strained => 'strain',
            $trustFell => 'trust',
            default => 'steady',
        };

        return ($up ? 'up_' : 'down_').$what;
    }
}
