<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use JsonSerializable;
use ValueError;

/**
 * A currency, identified by its ISO 4217 code. Works like a backed enum
 * (from, tryFrom, cases, ->value) but the list comes from CURRENCIES in .env.
 * There is one instance per code, so instances can be compared with ===.
 */
final class Currency implements Castable, JsonSerializable
{
    /** code => [symbol, name] */
    private const KNOWN = [
        'TRY' => ['₺', 'Lira'],
        'EUR' => ['€', 'Euro'],
        'USD' => ['$', 'Dollar'],
        'GBP' => ['£', 'Pound'],
        'CHF' => ['CHF', 'Franc'],
        'JPY' => ['¥', 'Yen'],
        'CNY' => ['¥', 'Yuan'],
        'INR' => ['₹', 'Rupee'],
        'RUB' => ['₽', 'Ruble'],
        'UAH' => ['₴', 'Hryvnia'],
        'PLN' => ['zł', 'Złoty'],
        'SEK' => ['kr', 'Krona'],
        'NOK' => ['kr', 'Krone'],
        'DKK' => ['kr', 'Krone'],
        'CAD' => ['CA$', 'Dollar'],
        'AUD' => ['A$', 'Dollar'],
        'AED' => ['AED', 'Dirham'],
        'SAR' => ['SAR', 'Riyal'],
        'AZN' => ['₼', 'Manat'],
        'GEL' => ['₾', 'Lari'],
        'BRL' => ['R$', 'Real'],
        'MXN' => ['MX$', 'Peso'],
        'KRW' => ['₩', 'Won'],
        'ILS' => ['₪', 'Shekel'],
        'NGN' => ['₦', 'Naira'],
    ];

    /** @var array<string, self> */
    private static array $instances = [];

    private function __construct(public readonly string $value) {}

    public static function from(string $code): self
    {
        return self::tryFrom($code) ?? throw new ValueError("\"{$code}\" is not a currency code.");
    }

    public static function tryFrom(?string $code): ?self
    {
        if ($code === null || ! preg_match('/^[A-Z]{3}$/', $code)) {
            return null;
        }

        return self::$instances[$code] ??= new self($code);
    }

    /** @return list<self> enabled currencies, the default one first */
    public static function cases(): array
    {
        $codes = array_unique(array_map('trim', explode(',', strtoupper((string) config('crossflow.currencies')))));
        $cases = array_values(array_filter(array_map(self::tryFrom(...), $codes)));

        return $cases ?: [self::from('USD')];
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function default(): self
    {
        return self::cases()[0];
    }

    public function symbol(): string
    {
        return self::KNOWN[$this->value][0] ?? $this->value;
    }

    /** Short name used in sentences: "Euro", "Dollar"; Turkish "TL" for the lira. */
    public function name(): string
    {
        return isset(self::KNOWN[$this->value]) ? __(self::KNOWN[$this->value][1]) : $this->value;
    }

    /** Name with symbol, e.g. "Euro (€)". */
    public function label(): string
    {
        return $this->name() === $this->symbol() ? $this->name() : $this->name().' ('.$this->symbol().')';
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes
        {
            public function get(Model $model, string $key, mixed $value, array $attributes): ?Currency
            {
                return $value === null ? null : Currency::from($value);
            }

            public function set(Model $model, string $key, mixed $value, array $attributes): ?string
            {
                return $value === null ? null : ($value instanceof Currency ? $value : Currency::from($value))->value;
            }
        };
    }
}
