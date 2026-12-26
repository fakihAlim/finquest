<?php

namespace App\Support;

class CurrencyHelper
{
    public static function formatVrp(int $amount): string
    {
        $code = (string) config('finquest.currency_code', 'VRp');
        $prefix = $amount < 0 ? '-' : '';

        return $prefix.$code.number_format(abs($amount), 0, ',', '.');
    }
}
