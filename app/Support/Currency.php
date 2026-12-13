<?php

namespace App\Support;

class Currency
{
    public static function code(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'id' ? 'IDR' : 'USD';
    }

    public static function format(float|string|null $usdAmount, ?string $locale = null): string
    {
        if ($usdAmount === null || $usdAmount === '') {
            return '-';
        }

        $usd = (float) $usdAmount;

        if (($locale ?? app()->getLocale()) === 'id') {
            $rate = (float) config('cargotrace.usd_to_idr_rate', 16000);
            $idr = round($usd * $rate);

            return 'Rp '.number_format($idr, 0, ',', '.');
        }

        return '$'.number_format($usd, 2, '.', ',');
    }
}
