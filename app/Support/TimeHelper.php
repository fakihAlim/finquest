<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class TimeHelper
{
    public static function operationalTimezone(): string
    {
        return (string) config('finquest.operational_timezone', 'Asia/Jakarta');
    }

    public static function nowUtc(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    public static function toOperational(?CarbonInterface $timestamp, ?string $timezone = null): ?CarbonImmutable
    {
        if ($timestamp === null) {
            return null;
        }

        return CarbonImmutable::instance($timestamp)->setTimezone($timezone ?? self::operationalTimezone());
    }

    public static function formatOperational(?CarbonInterface $timestamp, string $format = 'd M Y H:i', ?string $timezone = null): ?string
    {
        return self::toOperational($timestamp, $timezone)?->translatedFormat($format);
    }
}
