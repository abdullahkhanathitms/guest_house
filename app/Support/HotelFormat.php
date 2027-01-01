<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class HotelFormat
{
    public static function date(mixed $value, string $fallback = '-'): string
    {
        if (empty($value)) {
            return $fallback;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('d-M-y');
        }

        try {
            return Carbon::parse((string) $value)->format('d-M-y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function money(float|int|string|null $amount, ?string $currency = null, bool $blankIfZero = false): string
    {
        if ($amount === null || $amount === '') {
            return $blankIfZero ? '' : self::currency($currency).' 0.00';
        }

        $num = (float) $amount;
        if ($blankIfZero && abs($num) < 0.005) {
            return '';
        }

        $prefix = self::currency($currency);
        $formatted = number_format(abs($num), 2);

        return $num < 0 ? "-{$prefix} {$formatted}" : "{$prefix} {$formatted}";
    }

    public static function currency(?string $override = null): string
    {
        if (! empty($override)) {
            return $override;
        }

        try {
            return (string) (Setting::getValue('currency_symbol', 'SAR') ?: 'SAR');
        } catch (\Throwable) {
            return 'SAR';
        }
    }
}
