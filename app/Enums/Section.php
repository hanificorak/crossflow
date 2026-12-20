<?php

namespace App\Enums;

/**
 * Monthly income/expense sections. The backed values are what the database stores;
 * URLs use slug(): pass $section->slug() to route(), because route() turns enums into their value.
 * The two cross-border sections can be renamed or turned off in .env.
 */
enum Section: string
{
    case Income = 'gelirler';
    case Expense = 'giderler';
    case CrossIncome = 'turkiyeden-gelirler';
    case CrossExpense = 'turkiyeye-giderler';
    case OtherExpense = 'diger-giderler';

    /** @return list<self> sections shown in the app */
    public static function enabled(): array
    {
        return array_values(array_filter(self::cases(), fn (self $section) => $section->isEnabled()));
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::enabled() as $section) {
            if ($section->slug() === $slug) {
                return $section;
            }
        }

        return null;
    }

    public function isEnabled(): bool
    {
        return ! $this->isCrossBorder() || config('crossflow.cross_border.enabled');
    }

    public function isCrossBorder(): bool
    {
        return $this === self::CrossIncome || $this === self::CrossExpense;
    }

    public function slug(): string
    {
        return match ($this) {
            self::Income => 'income',
            self::Expense => 'expenses',
            self::CrossIncome => 'cross-border-income',
            self::CrossExpense => 'cross-border-expenses',
            self::OtherExpense => 'other-expenses',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Income => __('Income'),
            self::Expense => __('Expenses'),
            self::CrossIncome => self::configured('income_label') ?? __('Cross-border income'),
            self::CrossExpense => self::configured('expense_label') ?? __('Cross-border expenses'),
            self::OtherExpense => __('Other expenses'),
        };
    }

    /** Label from .env: the one for the current language, else the one for all languages. */
    private static function configured(string $key): ?string
    {
        $labels = config("crossflow.cross_border.{$key}");

        if (! is_array($labels)) {
            return filled($labels) ? $labels : null;
        }

        return $labels[app()->getLocale()] ?? $labels['*'] ?? null;
    }

    public function icon(): string
    {
        return match ($this) {
            self::Income => 'income',
            self::Expense => 'expense',
            self::CrossIncome => 'cross-income',
            self::CrossExpense => 'cross-expense',
            self::OtherExpense => 'other',
        };
    }

    public function isIncome(): bool
    {
        return $this === self::Income || $this === self::CrossIncome;
    }
}
