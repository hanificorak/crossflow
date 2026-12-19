<?php

namespace App\Http\Controllers;

use App\Support\Currency;
use App\Enums\Section;
use App\Models\Installment;
use App\Models\Transaction;
use App\Support\Money;
use App\Support\Month;
use App\Support\MonthlyTrend;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __invoke(Request $request)
    {
        $month = Month::fromRequest($request);

        $sums = Transaction::inMonth($month)
            ->toBase()
            ->select('section', 'currency')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('section', 'currency')
            ->get()
            ->groupBy('section');

        $rows = [];
        foreach (Section::enabled() as $section) {
            $rows[] = [
                'label' => $section->label(),
                'url' => route('transactions.index', $section->slug()),
                'icon' => $section->icon(),
                'income' => $section->isIncome(),
                'totals' => Money::totals($sums->get($section->value, collect())->pluck('total', 'currency')),
            ];
        }
        $rows[] = [
            'label' => __('Paid installments'),
            'url' => route('installments.index'),
            'icon' => 'installment',
            'income' => false,
            'totals' => Installment::totalsFor($month, paid: true),
        ];

        $cards = [];
        foreach (Currency::cases() as $currency) {
            $sum = fn (bool $income) => round(
                collect($rows)->where('income', $income)->sum(fn ($row) => $row['totals'][$currency->value]), 2
            );
            $cards[] = [
                'currency' => $currency,
                'income' => $sum(true),
                'expense' => $sum(false),
                'net' => round($sum(true) - $sum(false), 2),
            ];
        }

        return view('summary', [
            'month' => $month,
            'rows' => $rows,
            'cards' => $cards,
            'trend' => MonthlyTrend::upTo($month),
            'unpaid' => Installment::ofActivePlans()->inMonth($month)->whereNull('paid_at')
                ->with('plan')->orderBy('due_date')->get(),
            'overdue' => Installment::ofActivePlans()->overdueBefore($month)
                ->with('plan')->orderBy('due_date')->get(),
        ]);
    }
}
