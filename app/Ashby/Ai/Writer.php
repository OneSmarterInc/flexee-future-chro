<?php

namespace App\Ashby\Ai;

use App\Ashby\Content\ContentPack;
use App\Ashby\Game\Dials;
use App\Models\Section;
use Throwable;

/**
 * One AI-written text, checked before anyone sees it. A text that fails is dropped, never retried;
 * the reason, in plain words, is for the instructor only.
 */
final class Writer
{
    public function __construct(private readonly LlmClient $llm, private readonly ContentPack $content) {}

    /** Whether the AI features can run on this server: on in config, and a real key on production. */
    public function available(): bool
    {
        return (bool) config('ashby.ai.enabled') && ((string) config('ashby.ai.anthropic_key') !== '' || ! app()->isProduction());
    }

    public function on(Section $section, string $feature): bool
    {
        return $this->available() && $section->aiOn($feature);
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<string>  $sources  every text the writer was given
     * @param  list<string>  $teamText  the team's own words, exempt from the banned list
     * @param  list<string>|null  $banned  null for the participant list
     * @param  callable(string): ?string|null  $extra  one more check on the text
     * @return array{text: string|null, note: string|null, draft: string, input_tokens: int, output_tokens: int, model: string|null}
     */
    public function write(string $system, array $messages, int $maxTokens, array $sources, array $teamText, int $minWords, int $maxWords, ?array $banned = null, bool $noAdvice = true, ?callable $extra = null): array
    {
        $reply = new LlmReply('');
        try {
            if ($banned === null) {
                // Walk 11 Dec item 30: say the banned phrases up front, so a reply doesn't fall back for one.
                $system .= "\n\n".self::NEVER_SAY;
            }
            $reply = $this->llm->complete($system, $messages, $maxTokens);
            $text = trim($reply->text);
            $reason = $reply->cutOff ? 'The reply was cut off before it finished.' : null;
            $reason ??= ReplyCheck::failure($text, [$system, ...$sources, ...$teamText], $teamText, $minWords, $maxWords, $banned);
            if ($noAdvice) {
                $reason ??= ReplyCheck::advice($text, array_values(array_map('strval', (array) $this->content->file('ai')['advice_phrases'])));
            }
            if ($extra !== null) {
                $reason ??= $extra($text);
            }
        } catch (Throwable $e) {
            $text = '';
            $reason = 'The AI service did not answer: '.mb_substr($e->getMessage(), 0, 150);
        }

        return [
            'text' => $reason === null ? $text : null,
            'note' => $reason === null ? null : mb_substr(ReplyCheck::plain($reason), 0, 250),
            'draft' => $text,
            'input_tokens' => $reply->inputTokens,
            'output_tokens' => $reply->outputTokens,
            'model' => $reply->model === '' ? null : $reply->model,
        ];
    }

    /** Appended to every team-facing instruction (walk 11 Dec item 30). */
    public const NEVER_SAY = 'Never write "the AI" (write "AI" or "the firm\'s AI"), "the model" or "the engine". Never mention a course, a class, a student, a score, a rank, a round, or this week or next week.';

    /** @param  array<string, string|int|float>  $vars */
    public static function fill(string $text, array $vars): string
    {
        return (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $text);
    }

    public static function money(float $dollars): string
    {
        return ($dollars < 0 ? '-$' : '$').number_format(abs($dollars) / 1e6, 1).' million';
    }

    /** Strain and trust as the dials show them: one decimal near a colour change (item 32). */
    public static function dial(string $key, float $v): string
    {
        return Dials::near($key, $v) ? number_format($v, 1) : (string) round($v);
    }

    /**
     * An engine row as plain sentences the writer may quote.
     *
     * @param  array<string, mixed>  $row
     */
    public static function figures(array $row): string
    {
        $y = (int) $row['year'];
        $inc = (float) $row['incidents'];
        // Rounded and named exactly as the participant's screens show them (items 75, 91, 92, 114).
        $errors = $inc < 0.05 ? 'none' : ($inc < 1 ? 'under 1' : number_format(round($inc)));
        $lv = fn (string $key): array => array_map(fn ($n): string => number_format(round((float) $n)), array_values((array) ($row[$key] ?? [])));
        $d = $lv('delivery_levels');
        $o = $lv('operations_levels');
        $stalled = round((float) ($row['stalled'] ?? 0));
        $notes = array_map(fn ($n): string => strtr((string) preg_replace(
            ['/^Outage cost (\d+) units of work$/', '/^Retrained (\d+) operations people$/'],
            ["The outage cost about $1 people's worth of work", '$1 operations people moved into client work'],
            (string) $n,
        ), [
            'Sofia agree' => 'Sofia Lindqvist moved to four days and stayed',
            'Sofia no' => 'Sofia Lindqvist left for another firm',
            'Sofia redesign' => 'Sofia Lindqvist moved from reviewing to advisory work and stayed',
            'Partner followed Ruth' => 'A second senior partner followed Ruth Adeyemi out of the firm',
        ]), (array) ($row['notes'] ?? []));

        return "In {$y}: profit ".self::money((float) $row['profit']).', fees '.self::money((float) $row['revenue'])
            .', '.number_format((float) $row['headcount']).' people, trust '.self::dial('trust', (float) $row['trust']).' out of 100, strain '.self::dial('strain', (float) $row['strain']).' out of 100, '
            .(isset($row['wall_ratio']) ? 'checking load '.round(100 * (float) $row['wall_ratio']).'% (the share of senior time set aside for checking AI work that it took), ' : '')
            ."AI errors that reached a client: {$errors}"
            .(isset($row['expert_bench']) ? ', future managers coming up '.number_format((float) $row['expert_bench'], 2).' (1.00 was the start of 2027)' : '')
            .($stalled >= 1 ? ", {$stalled} people left because no promotion opened" : '').'.'
            .(count($d) === 4 && count($o) === 4 ? " People at each level at the end of {$y}: in client work {$d[0]} analysts, {$d[1]} senior associates, {$d[2]} managers and {$d[3]} partners; in operations {$o[0]} associates, {$o[1]} specialists, {$o[2]} team leads and {$o[3]} heads of function (at the start of 2027: 520 analysts, 360 senior associates, 210 managers and 90 partners; 364 associates, 252 specialists, 147 team leads and 63 heads of function)." : '')
            .($notes === [] ? '' : ' '.implode('. ', $notes).'.');
    }
}
