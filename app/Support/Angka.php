<?php

namespace App\Support;

/**
 * Format angka gaya Indonesia (koma desimal, titik ribuan).
 */
class Angka
{
    public static function f(float|int|string|null $nilai, int $desimal = 4): string
    {
        if ($nilai === null || $nilai === '') {
            return '—';
        }

        return number_format((float) $nilai, $desimal, ',', '.');
    }

    public static function rp(float|int|string|null $nilai, int $desimal = 2): string
    {
        return $nilai === null ? '—' : 'Rp '.self::f($nilai, $desimal);
    }
}
