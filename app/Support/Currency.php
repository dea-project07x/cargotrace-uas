<?php

namespace App\Support;

class Currency
{
    public static function code(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'id' => 'IDR',
            'ja' => 'JPY',
            default => 'USD',
        };
    }

    public static function format(float|string|null $usdAmount, ?string $locale = null): string
    {
        if ($usdAmount === null || $usdAmount === '') {
            return '-';
        }

        $usd = (float) $usdAmount;
        $activeLocale = $locale ?? app()->getLocale();

        if ($activeLocale === 'id') {
            $rate = (float) config('cargotrace.usd_to_idr_rate', 16000);
            $idr = round($usd * $rate);

            return 'Rp '.number_format($idr, 0, ',', '.');
        }

        if ($activeLocale === 'ja') {
            $rate = (float) config('cargotrace.usd_to_jpy_rate', 150);
            $jpy = round($usd * $rate);

            return '¥'.number_format($jpy, 0, '.', ',');
        }

        return '$'.number_format($usd, 2, '.', ',');
    }
}
