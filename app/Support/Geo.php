<?php

namespace App\Support;

class Geo
{
    /** Great-circle distance in km (haversine). */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($a)));
    }

    /** Bounding box [minLat, maxLat, minLng, maxLng] to pre-filter rows in SQL. */
    public static function box(float $lat, float $lng, float $radiusKm): array
    {
        $dLat = $radiusKm / 111.0;
        $dLng = $radiusKm / (111.0 * max(0.01, cos(deg2rad($lat))));

        return [$lat - $dLat, $lat + $dLat, $lng - $dLng, $lng + $dLng];
    }

    /** Rough bounds of Kenya, with a margin. */
    public static function inKenya(float $lat, float $lng): bool
    {
        return $lat >= -5.0 && $lat <= 5.5 && $lng >= 33.5 && $lng <= 42.0;
    }

    /** Approximate on purpose: rounded to 0.5 km so a rider cannot be pinpointed. */
    public static function label(float $km): string
    {
        if ($km < 0.5) return '< 0.5 km';

        return number_format(round($km * 2) / 2, 1).' km';
    }
}
