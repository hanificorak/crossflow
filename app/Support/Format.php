<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Numbers and dates written the way the app's locale expects. */
class Format
{
    /** Locales that write 1.250,50 and put the currency symbol after the number. */
    private const COMMA_DECIMAL = ['tr', 'de', 'es', 'it', 'nl', 'pt', 'id', 'da', 'az'];

    public static function commaDecimal(): bool
    {
        return in_array(strtok(app()->getLocale(), '_-'), self::COMMA_DECIMAL, true);
    }

    public static function decimals(float $value, int $decimals = 2): string
    {
        return self::commaDecimal()
            ? number_format($value, $decimals, ',', '.')
            : number_format($value, $decimals, '.', ',');
    }

    public static function number(int|float $value): string
    {
        return self::decimals($value, 0);
    }

    public static function percent(int|float $value): string
    {
        return self::isTurkish() ? '%'.self::number($value) : self::number($value).'%';
    }

    /** 16.12.2026 | 16 Dec 2026 */
    public static function date(DateTimeInterface $date): string
    {
        return self::carbon($date)->translatedFormat(self::isTurkish() ? 'd.m.Y' : 'j M Y');
    }

    /** 16.12 | 16 Dec */
    public static function shortDate(DateTimeInterface $date): string
    {
        return self::carbon($date)->translatedFormat(self::isTurkish() ? 'd.m' : 'j M');
    }

    public static function dateTime(DateTimeInterface $date): string
    {
        return self::date($date).' '.$date->format('H:i');
    }

    /** Heading for a day in a list: "16 Aralık, Çarşamba" | "Wednesday, 16 December" */
    public static function day(DateTimeInterface $date): string
    {
        return self::carbon($date)->translatedFormat(self::isTurkish() ? 'j F, l' : 'l, j F');
    }

    public static function isTurkish(): bool
    {
        return strtok(app()->getLocale(), '_-') === 'tr';
    }

    private static function carbon(DateTimeInterface $date): Carbon
    {
        return Carbon::instance($date);
    }
}
