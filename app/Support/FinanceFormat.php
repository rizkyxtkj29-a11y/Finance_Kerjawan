<?php

namespace App\Support;

use Carbon\Carbon;

class FinanceFormat
{
    public static function idr(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $numeric = (float) ($amount ?? 0);
        $formatted = number_format(abs($numeric), 0, ',', '.');
        $sign = $numeric < 0 ? '-' : '';

        return $withPrefix ? "{$sign}Rp {$formatted}" : "{$sign}{$formatted}";
    }

    public static function date(Carbon|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $carbon->timezone('Asia/Jakarta')->format('d/m/Y');
    }

    public static function dateTime(Carbon|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $carbon->timezone('Asia/Jakarta')->format('d/m/Y H:i');
    }
}
