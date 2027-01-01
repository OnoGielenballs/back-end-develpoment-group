<?php

namespace Pechpunt;

/** Datums in het Nederlands, los van de taal van de server. */
class DutchDate
{
    private const MONTHS = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];

    /** Bv. "12 okt 2026". */
    public static function short(string $date): string
    {
        $time = strtotime($date);
        return date('j', $time) . ' ' . self::MONTHS[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
    }

    /** Vandaag met het uur ("Vandaag 14:02"), anders de datum ("12 okt 2026"). */
    public static function recent(string $date): string
    {
        $time = strtotime($date);
        return date('Y-m-d', $time) === date('Y-m-d') ? 'Vandaag ' . date('H:i', $time) : self::short($date);
    }
}
