<?php

namespace App\Support;

class Money
{
    public const RULES = ['numeric', 'decimal:0,2', 'max:999999999.99'];

    private const SYMBOLS = '₺€$£¥₹₽₴₼₾₩₪₦';

    /**
     * Turns what the user typed into "1250.50". Grouping and decimal marks follow the
     * locale, so "1.250" is 1250 in Turkish and 1.25 in English. Accepted:
     *   comma-decimal locales: 1250 | 1.250 | 1250,50 | 1.250,50 | 1250.50 | 1,250.50
     *   other locales:         1250 | 1,250 | 1250.50 | 1,250.50 | 1250,50 | 1.250,50
     * Anything else is returned unchanged and rejected by validation.
     */
    public static function parse(?string $input): ?string
    {
        $value = preg_replace('/[\s\x{00A0}'.self::SYMBOLS.']/u', '', (string) $input);

        if ($value === '') {
            return null;
        }

        $european = fn (string $v) => str_replace(['.', ','], ['', '.'], $v);
        $english = fn (string $v) => str_replace(',', '', $v);

        if (Format::commaDecimal()) {
            return match (true) {
                (bool) preg_match('/^\d+$/', $value) => $value,
                (bool) preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $value),
                (bool) preg_match('/^\d+,\d{1,2}$/', $value) => $european($value),
                (bool) preg_match('/^\d{1,3}(,\d{3})+\.\d{1,2}$/', $value) => $english($value),
                default => $value,
            };
        }

        return match (true) {
            (bool) preg_match('/^\d+$/', $value) => $value,
            (bool) preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $value) => $english($value),
            (bool) preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $value),
            (bool) preg_match('/^\d+,\d{1,2}$/', $value) => $european($value),
            default => $value,
        };
    }

    /** 1.250,50 ₺ | 1.250,50 € | €1,250.50 */
    public static function format(string|int|float|null $amount, Currency $currency): string
    {
        $amount = round((float) $amount, 2);
        $sign = $amount < 0 ? '-' : '';
        $symbol = $currency->symbol();

        if (Format::commaDecimal()) {
            return $sign.self::plain(abs($amount)).' '.$symbol;
        }

        // Letter symbols (CHF, AED) need a space: CHF 1,250.50
        return $sign.$symbol.(preg_match('/\p{L}$/u', $symbol) ? ' ' : '').self::plain(abs($amount));
    }

    /** Number only, as shown in an amount field. */
    public static function plain(string|int|float|null $amount): string
    {
        return Format::decimals((float) $amount);
    }

    /** Short form for chart axes: "1,5 bin" | "1,5 Tsd." | "1.5k" */
    public static function compact(float $amount): string
    {
        [$thousand, $million] = match (Format::language()) {
            'tr' => [' bin', ' mn'],
            'de' => [' Tsd.', ' Mio.'],
            default => ['k', 'M'],
        };
        [$value, $unit] = match (true) {
            $amount >= 1_000_000 => [$amount / 1_000_000, $million],
            $amount >= 1_000 => [$amount / 1_000, $thousand],
            default => [$amount, ''],
        };

        $number = Format::decimals($value);
        $decimal = Format::commaDecimal() ? ',' : '.';

        return rtrim(rtrim($number, '0'), $decimal).$unit;
    }

    /**
     * Totals grouped by currency, with every enabled currency present (0 when empty).
     * Currencies that are no longer enabled are left out.
     *
     * @return array<string, float>
     */
    public static function totals(iterable $sums): array
    {
        $totals = array_fill_keys(Currency::codes(), 0.0);

        foreach ($sums as $currency => $sum) {
            if (array_key_exists($currency, $totals)) {
                $totals[$currency] = round((float) $sum, 2);
            }
        }

        return $totals;
    }
}
