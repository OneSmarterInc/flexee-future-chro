<?php

namespace App\Ashby\Game;

/**
 * A team's confirmed cards for one year as short plain lines, for the record at the end (S8). Every word comes from
 * the content pack: the labels from the cards, the sentences from the replay words.
 */
final class Decisions
{
    /**
     * @param  array<string, mixed>  $cards  What the team confirmed.
     * @param  array<string, mixed>  $cardWords  The cards content file.
     * @param  array<string, mixed>  $words  The `decisions` block of the replay words.
     * @param  int  $year  The decision year. Checking spend, where knowledge is kept, the board report and who plans AI
     *                     work arrive in 2029, so earlier years leave them out (item 29).
     * @return list<string>
     */
    public static function lines(array $cards, array $cardWords, array $words, int $year = 2029): array
    {
        $later = $year >= 2029;
        $t = fn (string $key, array $vars = []): string => strtr((string) $words[$key], collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
        $yes = fn (mixed $v): string => (string) $words[$v ? 'yes' : 'no'];
        $pick = function (array $options, mixed $value): string {
            foreach ($options as [$key, $label]) {
                if ((string) $key === (string) $value || (is_numeric($key) && is_numeric($value) && (float) $key === (float) $value)) {
                    return (string) $label;
                }
            }

            return (string) $value;
        };
        $modes = array_count_values(array_map('strval', array_values((array) ($cards['workflows'] ?? []))));
        $lines = [
            $t('alone', ['n' => $modes['alone'] ?? 0, 'of' => count(Cards::WORKFLOWS)]),
            $t('draft_check', ['n' => $modes['draft_check'] ?? 0]),
            $t('oversight', ['value' => mb_strtolower($pick((array) $cardWords['governance']['oversight'], $cards['oversight'] ?? 'light'))]),
            ...($later ? [
                $t('checking', ['value' => $yes($cards['checking'] ?? false)]),
                $t('knowledge', ['value' => mb_strtolower($pick((array) $cardWords['learning']['knowledge'], $cards['knowledge'] ?? 'people'))]),
            ] : []),
            $t('mentoring', ['value' => mb_strtolower($pick((array) $cardWords['learning']['mentoring'], $cards['mentoring'] ?? 0))]),
            $t('tutor', ['n' => (int) round((float) ($cards['tutor'] ?? 0))]),
            // 2027's number is Maya's offers; from 2028 the card is a share of a usual year (item 115).
            $year <= 2027 ? $t('offers', ['n' => (int) round((float) ($cards['offers'] ?? 0))]) : $t('intake', ['n' => (int) round((float) ($cards['delivery_intake'] ?? 100))]),
            $t('ops_intake', ['n' => (int) round((float) ($cards['ops_intake'] ?? 100))]),
            $t('lateral', ['value' => mb_strtolower($pick((array) $cardWords['talent']['lateral'], $cards['lateral'] ?? 0))]),
        ];
        $let = (float) ($cards['lay_delivery'] ?? 0) + (float) ($cards['lay_ops'] ?? 0);
        if ($let > 0) {
            $lines[] = $t('let_go', ['delivery' => (int) round((float) ($cards['lay_delivery'] ?? 0)), 'ops' => (int) round((float) ($cards['lay_ops'] ?? 0))]);
        }
        $lines[] = $t('told', ['value' => $yes($cards['transparency'] ?? false)]);
        $lines[] = $t('gains', ['value' => $yes($cards['share_gains'] ?? false)]);
        if ($later) {
            $lines[] = $t('board', ['value' => $yes($cards['board_report'] ?? false)]);
            $planning = (array) $cardWords['chro']['planning_names'];
            $lines[] = $t('planning', ['who' => (string) ($planning[(string) ($cards['planning'] ?? 'hr')] ?? '')]);
        }
        if ($year >= 2028 && (string) ($cards['sofia'] ?? 'none') !== 'none') {
            $lines[] = $t('sofia', ['value' => (string) (((array) $words['sofia_names'])[(string) $cards['sofia']] ?? '')]);
        }
        if ($year >= 2030 && (string) ($cards['discount'] ?? 'none') !== 'none') {
            $lines[] = $t('discount', ['value' => $yes($cards['discount'] === 'yes')]);
        }
        if ($year >= 2031) {
            $lines[] = $t('promotion', ['value' => mb_strtolower($pick((array) $cardWords['talent']['promotion'], $cards['promotion'] ?? 'judgment'))]);
        }
        if ($year >= 2033) {
            $lines[] = $t('retrain', ['n' => (int) round((float) ($cards['retrain'] ?? 0))]);
        }
        if ($year >= 2034) {
            $lines[] = $t('ai_check', ['value' => $yes($cards['ai_check'] ?? false)]);
        }
        if ($year >= 2032) {
            $lines[] = $t('ruth', ['value' => (string) (((array) $words['ruth_names'])[(string) ($cards['ruth'] ?? 'go')] ?? '')]);
        }

        return $lines;
    }
}
