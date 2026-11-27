<?php

namespace App\Support;

class Phone
{
    /** Normalise any Kenyan mobile format to 2547XXXXXXXX / 2541XXXXXXXX, or null. */
    public static function normalize(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);

        if (preg_match('/^0([17]\d{8})$/', $d, $m)) return '254'.$m[1];
        if (preg_match('/^254([17]\d{8})$/', $d, $m)) return '254'.$m[1];
        if (preg_match('/^([17]\d{8})$/', $d, $m)) return '254'.$m[1];

        return null;
    }

    public static function display(string $p): string
    {
        return '0'.substr($p, 3);
    }

    /** kdj123b => "KDJ 123B"; motorcycle plates like KMFB 123A also accepted. Null if invalid. */
    public static function plate(?string $raw): ?string
    {
        $p = strtoupper(preg_replace('/\s+/', '', (string) $raw));
        if (preg_match('/^(KM[A-Z]{2}|K[A-Z]{2})(\d{3})([A-Z])$/', $p, $m)) {
            return $m[1].' '.$m[2].$m[3];
        }
        return null;
    }
}
