<?php

namespace App\Support;

use App\Support\Currency;
use App\Enums\Section;
use App\Models\Installment;
use App\Models\Transaction;

/** Income and expense of the months ending with the given one (paid installments count as expense). */
class MonthlyTrend
{
    /** @return array<string, list<array{month: Month, income: float, expense: float}>> currency => months */
    public static function upTo(Month $last, int $count = 6): array
    {
        $months = [$last];
        while (count($months) < $count) {
            array_unshift($months, $months[0]->previous());
        }

        $trend = [];
        foreach (Currency::cases() as $currency) {
            foreach ($months as $month) {
                $trend[$currency->value][$month->key()] = ['month' => $month, 'income' => 0.0, 'expense' => 0.0];
            }
        }

        $from = $months[0]->start->toDateString();
        $to = $last->end()->toDateString();

        $transactions = Transaction::where('date', '>=', $from)->where('date', '<', $to)
            ->toBase()
            ->selectRaw('SUBSTR(date, 1, 7) as month, section, currency, SUM(amount) as total')
            ->groupByRaw('SUBSTR(date, 1, 7), section, currency')
            ->get();

        foreach ($transactions as $row) {
            $section = Section::from($row->section);
            if ($section->isEnabled() && isset($trend[$row->currency])) {
                $trend[$row->currency][$row->month][$section->isIncome() ? 'income' : 'expense'] += (float) $row->total;
            }
        }

        $installments = Installment::ofActivePlans()->whereNotNull('paid_at')
            ->where('due_date', '>=', $from)->where('due_date', '<', $to)
            ->toBase()
            ->select('installment_plans.currency')
            ->selectRaw('SUBSTR(installments.due_date, 1, 7) as month, SUM(installments.amount) as total')
            ->groupByRaw('SUBSTR(installments.due_date, 1, 7), installment_plans.currency')
            ->get();

        foreach ($installments as $row) {
            if (isset($trend[$row->currency])) {
                $trend[$row->currency][$row->month]['expense'] += (float) $row->total;
            }
        }

        return array_map('array_values', $trend);
    }

    /** Top of the chart axis: a round number just above the value. */
    public static function ceiling(float $max): float
    {
        if ($max <= 0) {
            return 0;
        }

        $base = 10 ** floor(log10($max));
        foreach ([1, 1.2, 1.6, 2, 3, 4, 5, 6, 8, 10] as $step) {
            if ($max <= $step * $base) {
                return $step * $base;
            }
        }

        return 10 * $base;
    }
}
