<?php

namespace App\Ashby\Game;

/**
 * What the analyst, the manager and the partner say on the results page, chosen from the team's own record
 * (item 20 of the walk of 8 Dec; item 89 of the walk of 9 Dec) rather than from the profit band, so a line never contradicts the figures.
 */
final class Voices
{
    /** The firm's fees the year before the first decision, as the 2027 brief gives them. */
    public const START_FEES = 389_400_000.0;

    /**
     * @param  array<string, mixed>  $cards  The team's cards for the year.
     * @param  array<string, mixed>  $figures  The year's figures (incidents, strain, stalled, revenue).
     * @param  bool|null  $saved  Whether the team has made savings so far (walk 11 Dec item 22); null reads this year's cards only.
     * @return array{analyst: string, manager: string, partner: string}
     */
    public static function pick(array $cards, array $figures, ?bool $saved = null): array
    {
        $startFees = self::START_FEES;
        $modes = array_values((array) ($cards['workflows'] ?? []));
        $usesAi = collect($modes)->contains(fn ($m): bool => $m !== 'people');
        $drafts = collect($modes)->contains(fn ($m): bool => in_array($m, ['draft_check', 'alone'], true));
        // Item 57: analysts do client work, so their line looks at client work only.
        $clientDrafts = collect(Record::CLIENT)->contains(fn (string $w): bool => in_array((string) ($cards['workflows'][$w] ?? 'people'), ['draft_check', 'alone'], true));
        $clientAi = collect(Record::CLIENT)->contains(fn (string $w): bool => (string) ($cards['workflows'][$w] ?? 'people') !== 'people');
        $laidOff = (float) ($cards['lay_delivery'] ?? 0) > 0 || (float) ($cards['lay_delivery_experienced'] ?? 0) > 0;
        $teaches = (float) ($cards['mentoring'] ?? 0) >= 5;
        $checkingStaffed = (bool) ($cards['checking'] ?? false);
        $strain = (float) ($figures['strain'] ?? 0);
        $incidents = (float) ($figures['incidents'] ?? 0);
        $stalled = (float) ($figures['stalled'] ?? 0);
        $fees = (float) ($figures['revenue'] ?? $startFees);
        // Walk 11 Dec item 22: a line about checking or savings shows only when the figures back it.
        $checksALot = (float) ($figures['wall_ratio'] ?? 0) >= Record::CHECKS_A_LOT;
        $saved ??= $laidOff || (float) ($cards['lay_ops'] ?? 0) > 0 || (float) ($cards['delivery_intake'] ?? 100) < 90 || (float) ($cards['ops_intake'] ?? 100) < 90;

        $analyst = match (true) {
            $laidOff => 'laid_off',
            $stalled >= 1 => 'no_seat',
            $clientDrafts && (int) ($cards['tutor'] ?? 0) >= 50 => 'coached',
            $teaches => 'taught',
            $clientDrafts => 'reviewing',
            $clientAi => 'assisted',
            default => 'old_way',
        };
        $manager = match (true) {
            $strain >= 55 && $drafts => 'evenings',
            $strain >= 55 => 'stretched',
            $drafts && $checkingStaffed => 'planned',
            $drafts && $checksALot => 'checking_load',
            $drafts => 'light_checking',
            $teaches => 'teaching',
            default => 'right_busy',
        };
        $partner = match (true) {
            $incidents >= 1 => 'errors',
            $fees < 0.95 * $startFees => 'fees_falling',
            $fees > 1.05 * $startFees => 'fees_rising',
            $usesAi && $saved => 'savings',
            $usesAi => 'no_savings',
            default => 'clients_see',
        };

        return ['analyst' => $analyst, 'manager' => $manager, 'partner' => $partner];
    }

    /** The year from which a line's later version shows, where it has one (walk 12 Dec item 57). */
    public const LATER_FROM = 2032;

    /**
     * The key to show: a line's later version from 2032, where the pack has one.
     *
     * @param  array<string, string>  $lines
     */
    public static function later(array $lines, string $key, int $year): string
    {
        return $year >= self::LATER_FROM && isset($lines[$key.'_late']) ? $key.'_late' : $key;
    }
}
