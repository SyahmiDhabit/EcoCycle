<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class MalaysiaTimeFormatter
{
    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    public static function dateTime(DateTimeInterface|string|null $value): string
    {
        if ($value === null) {
            return '—';
        }

        return self::parse($value)->format('d/m/Y h:i:s A');
    }

    public static function date(DateTimeInterface|string|null $value): string
    {
        if ($value === null) {
            return '—';
        }

        return self::parse($value)->format('d/m/Y');
    }

    private static function parse(DateTimeInterface|string $value): CarbonImmutable
    {
        $date = $value instanceof DateTimeInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value, self::TIMEZONE);

        return $date->setTimezone(self::TIMEZONE);
    }
}
