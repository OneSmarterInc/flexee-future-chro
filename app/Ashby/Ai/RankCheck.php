<?php

declare(strict_types=1);

namespace App\Ashby\Ai;

/**
 * Checks the places an answer gives (first, third, last) and the scores it quotes against what the lookups returned.
 *
 * A lookup writes a team's place in a future as "Team: AI moved fast 59.8 (ranked third of 4), ...". The place is
 * worked out in code, so a writer never has to count. A sentence that names a team, and a future, and a place must
 * give the place the lookup gave that team in that future.
 */
final class RankCheck
{
    private const ORDINALS = [1 => 'first', 2 => 'second', 3 => 'third', 4 => 'fourth', 5 => 'fifth', 6 => 'sixth', 7 => 'seventh', 8 => 'eighth', 9 => 'ninth', 10 => 'tenth'];

    private const PLACE = '/\b(?:ranked|rank|came|finished|placed)\s+(first|second|third|fourth|fifth|sixth|seventh|eighth|ninth|tenth|last|\d+(?:st|nd|rd|th))\b/iu';

    /** The place as a word: 1 is "first", 11 is "11th". */
    public static function word(int $place): string
    {
        if (isset(self::ORDINALS[$place])) {
            return self::ORDINALS[$place];
        }
        $suffix = in_array($place % 100, [11, 12, 13], true) ? 'th' : [1 => 'st', 2 => 'nd', 3 => 'rd'][$place % 10] ?? 'th';

        return $place.$suffix;
    }

    /**
     * Scores in a text: a number with a decimal point that is neither a dollar figure nor a percentage.
     *
     * @return list<string>
     */
    public static function scores(string $text): array
    {
        $text = (string) preg_replace('/\$\s?\d[\d,]*(?:\.\d+)?\s*(?:billion|million|thousand|bn|[BMK](?![a-z]))?/i', ' ', $text);
        $text = (string) preg_replace('/\d+(?:\.\d+)?\s?(?:%|percent\b|per cent\b)/i', ' ', $text);
        preg_match_all('/(?<![\d.])\d+\.\d+(?![\d.])/', $text, $m);

        return array_values(array_unique($m[0]));
    }

    /**
     * How many places an answer gives.
     */
    public static function placeCount(string $text): int
    {
        return (int) preg_match_all(self::PLACE, $text);
    }

    /**
     * The first score, or place, in the answer that the lookups do not back; null when every one is backed.
     *
     * @param  list<string>  $returned
     */
    public static function failure(string $text, array $returned): ?string
    {
        $source = implode("\n", $returned);
        $allowed = self::scores($source);
        foreach (self::scores($text) as $score) {
            if (! in_array($score, $allowed, true)) {
                return "Score not in its inputs: {$score}.";
            }
        }
        $places = self::places($source);
        if ($places === []) {
            return null;
        }
        foreach ((array) preg_split('/(?<=[.!?])\s+/', $text) as $sentence) {
            $sentence = (string) $sentence;
            if (preg_match_all(self::PLACE, $sentence, $m) < 1) {
                continue;
            }
            $named = array_filter(array_keys($places), fn (string $team): bool => mb_stripos($sentence, $team) !== false);
            if ($named === []) {
                continue;
            }
            $backed = [];
            foreach ($named as $team) {
                $futures = array_filter(array_keys($places[$team]), fn (string $future): bool => mb_stripos($sentence, $future) !== false);
                foreach ($futures === [] ? array_keys($places[$team]) : $futures as $future) {
                    [$place, $of] = $places[$team][$future];
                    $backed[] = self::word($place);
                    if ($place === $of && $of > 1) {
                        $backed[] = 'last';
                    }
                }
            }
            foreach ($m[1] as $word) {
                if (! in_array(mb_strtolower($word), $backed, true)) {
                    return 'Place not in its inputs: '.mb_strtolower($word).'.';
                }
            }
        }

        return null;
    }

    /**
     * Each team's place in each future, from the lookup lines "Team: AI moved fast 59.8 (ranked third of 4), ...".
     *
     * @return array<string, array<string, array{int, int}>>
     */
    private static function places(string $source): array
    {
        $out = [];
        foreach (explode("\n", $source) as $line) {
            if (preg_match('/^([^:]+): (.*)$/u', $line, $m) !== 1 || ! str_contains($m[2], '(ranked ')) {
                continue;
            }
            $count = preg_match_all('/([A-Za-z][A-Za-z ]*?) -?\d+\.\d \(ranked (\w+) of (\d+)\)/u', $m[2], $hits, PREG_SET_ORDER);
            foreach ($count === false ? [] : $hits as $hit) {
                $place = array_search(mb_strtolower($hit[2]), self::ORDINALS, true);
                $number = $place === false ? (int) $hit[2] : (int) $place;
                $out[trim($m[1])][trim($hit[1])] = [$number, (int) $hit[3]];
            }
        }

        return $out;
    }
}
