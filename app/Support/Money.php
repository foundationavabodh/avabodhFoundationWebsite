<?php

namespace App\Support;

/**
 * Paise <-> rupee helpers. Money is stored as integer paise everywhere; these only
 * convert at the edges (admin form input, display).
 */
class Money
{
    /**
     * Format paise as rupees with Indian digit grouping: 15000000 -> "₹1,50,000".
     * Decimals are shown only when there are non-zero paise (or $decimals is true).
     */
    public static function inr(int|string|null $paise, bool $decimals = false): string
    {
        $paise = (int) $paise;
        $negative = $paise < 0;
        $paise = abs($paise);

        $int = (string) intdiv($paise, 100);
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3));
            $int = $rest.','.$last3;
        }

        $out = '₹'.$int;
        if ($decimals || $paise % 100 !== 0) {
            $out .= '.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
        }

        return ($negative ? '-' : '').$out;
    }

    /** Convert a rupee amount typed by a person (e.g. 1500.50) to integer paise. */
    public static function toPaise(int|float|string|null $rupees): int
    {
        return (int) round(((float) $rupees) * 100);
    }
}
