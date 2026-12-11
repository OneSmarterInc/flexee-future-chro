<?php

namespace App\Ashby\Game;

/**
 * The people at the table, with fixed replies. A held-back fact comes out only when a question
 * meets its trigger; otherwise the person says the next thing they say freely.
 * PR 5 adds AI voices under the same rules.
 */
final class TableTalk
{
    public const MINUTES = 15;

    public const CHECKING_MINUTES = 10;

    /**
     * Table time for a year: minutes in all, and how many of them may go on checking (FF-D3).
     *
     * @param  array<string, mixed>  $years  years.json
     * @return array{0: int, 1: int}
     */
    public static function time(array $years, int $year): array
    {
        $t = (array) ($years['table_time'][(string) $year] ?? [self::MINUTES, self::CHECKING_MINUTES]);

        return [(int) ($t[0] ?? self::MINUTES), (int) ($t[1] ?? self::CHECKING_MINUTES)];
    }

    public const QUESTIONS_PER_PERSON = 8;

    /** The most held-back facts one question can draw out (item 43). */
    public const FACTS_PER_QUESTION = 2;

    /**
     * Whether a question touches a trigger. A one-word trigger matches its word forms (item 76): worry, worries and
     * worried; check, checks and checking. A phrase must appear as written.
     */
    public static function touches(string $question, string $trigger): bool
    {
        $low = mb_strtolower($question);
        $trigger = mb_strtolower(trim($trigger));
        if ($trigger === '') {
            return false;
        }
        if (str_contains($low, $trigger)) {
            return true;
        }
        if (str_contains($trigger, ' ')) {
            return false;
        }
        $stem = self::stem($trigger);
        if (mb_strlen($stem) < 4) {
            return false;
        }
        foreach (preg_split('/[^\p{L}]+/u', $low) ?: [] as $word) {
            if ($word !== '' && self::stem($word) === $stem) {
                return true;
            }
        }

        return false;
    }

    private static function same(string $a, string $b): bool
    {
        $norm = fn (string $x): string => trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($x)));

        return $norm($a) === $norm($b);
    }

    private static function stem(string $word): string
    {
        return (string) preg_replace('/(ies|ied|ying|ing|ed|es|s|y|e)$/u', '', $word);
    }

    /**
     * @param  array<string, mixed>  $person  The person's entry for this year in years.json.
     * @param  list<string>  $revealed  Facts this team has already been told.
     * @param  int  $answered  How many questions this person has answered this year.
     * @return array{answer: string, revealed: list<string>}
     */
    public static function answer(array $person, string $question, array $revealed, int $answered): array
    {
        $held = is_array($person['holds_back'] ?? null) ? $person['holds_back'] : [];
        $found = [];
        $says = [];
        foreach ($held as $fact) {
            if (! is_array($fact) || in_array($fact['id'], $revealed, true) || count($found) >= self::FACTS_PER_QUESTION) {
                continue;
            }
            foreach ((array) $fact['when_asked_about'] as $trigger) {
                if (self::touches($question, (string) $trigger)) {
                    $found[] = (string) $fact['id'];
                    $says[] = (string) $fact['says'];
                    break;
                }
            }
        }
        if ($found !== []) {
            return ['answer' => implode(' ', $says), 'revealed' => $found];
        }
        // Items 100 and 112: a suggested question with no fact behind it gets a written reply that answers it.
        foreach ((array) ($person['answers'] ?? []) as $asked => $reply) {
            if (self::same((string) $asked, $question)) {
                return ['answer' => (string) $reply, 'revealed' => []];
            }
        }
        $lines = is_array($person['says'] ?? null) ? array_values($person['says']) : [''];

        return ['answer' => (string) $lines[$answered % max(1, count($lines))], 'revealed' => []];
    }
}
