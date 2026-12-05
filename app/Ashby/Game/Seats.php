<?php

namespace App\Ashby\Game;

/**
 * The seats a team member holds (RW-D29). A member can hold several, a seat can be empty, and a team of one holds
 * all four. The pivot keeps the list in `seats` and the first seat held in `seat`.
 */
final class Seats
{
    /** Seats in the order they are given out. */
    public const ALL = ['chro', 'talent', 'learning', 'governance'];

    /**
     * The seats a team member holds, in seat order.
     *
     * @return list<string>
     */
    public static function held(?object $pivot): array
    {
        if ($pivot === null || ! method_exists($pivot, 'getAttribute')) {
            return [];
        }
        $raw = $pivot->getAttribute('seats');
        if (is_string($raw)) {
            $list = json_decode($raw, true);
            if (is_array($list)) {
                return self::clean($list);
            }
        }
        $one = (string) $pivot->getAttribute('seat');

        return self::clean($one === '' ? [] : [$one]);
    }

    /**
     * Keeps only real seats, once each, in seat order.
     *
     * @param  array<mixed>  $seats
     * @return list<string>
     */
    public static function clean(array $seats): array
    {
        return array_values(array_filter(self::ALL, fn (string $s): bool => in_array($s, $seats, true)));
    }

    /**
     * The pivot columns for a member who holds these seats.
     *
     * @param  list<string>  $seats
     * @return array{seat: string, seats: string}
     */
    public static function columns(array $seats): array
    {
        $seats = self::clean($seats);

        return ['seat' => $seats[0] ?? '', 'seats' => (string) json_encode($seats)];
    }

    /**
     * What a screen says for the seats someone holds: the seat's name, the names side by side, "all four" or "none".
     *
     * @param  list<string>  $held
     * @param  array<string, string>  $names
     */
    public static function label(array $held, array $names, string $all, string $none): string
    {
        if ($held === []) {
            return $none;
        }
        if (count($held) === count(self::ALL)) {
            return $all;
        }

        return implode(', ', array_map(fn (string $s): string => $names[$s] ?? $s, $held));
    }

    /**
     * Who confirmed: the Chief HR Officer whenever they hold that seat, otherwise the seats they hold.
     *
     * @param  list<string>  $held
     * @param  array<string, string>  $names
     */
    public static function confirmer(array $held, array $names, string $all, string $none): string
    {
        return in_array('chro', $held, true) ? ($names['chro'] ?? 'chro') : self::label($held, $names, $all, $none);
    }
}
