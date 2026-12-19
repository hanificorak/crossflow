<?php

namespace App\Http\Controllers;

use App\Support\Currency;
use App\Enums\Section;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request, Section $section)
    {
        $month = Month::fromRequest($request);
        $categoryId = $request->integer('category') ?: null;

        $query = Transaction::where('transactions.section', $section)->inMonth($month);

        // The category breakdown always covers the whole month; the list and the totals follow the filter.
        $breakdown = (clone $query)->toBase()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->select('categories.id', 'categories.name', 'transactions.currency')
            ->selectRaw('SUM(transactions.amount) as total')
            ->groupBy('categories.id', 'categories.name', 'transactions.currency')
            ->orderBy('categories.name')
            ->get()
            ->groupBy('id')
            ->map(fn ($rows) => [
                'name' => $rows->first()->name,
                'totals' => Money::totals($rows->pluck('total', 'currency')),
            ]);

        $query->when($categoryId, fn ($q) => $q->where('category_id', $categoryId));

        return view('transactions.index', [
            'section' => $section,
            'month' => $month,
            'categoryId' => $categoryId,
            'breakdown' => $breakdown,
            'totals' => Money::totals(
                (clone $query)->toBase()->select('currency')->selectRaw('SUM(amount) as total')
                    ->groupBy('currency')->pluck('total', 'currency')
            ),
            'transactions' => $query->with(['category', 'creator'])
                ->orderByDesc('date')->orderByDesc('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function create(Request $request, Section $section)
    {
        return view('transactions.form', [
            'section' => $section,
            'transaction' => null,
            'defaultDate' => Month::fromRequest($request)->defaultDate(),
            'categories' => Category::options($section->value),
        ]);
    }

    public function store(Request $request, Section $section)
    {
        $data = $this->validated($request, $section);

        $transaction = DB::transaction(fn () => Transaction::create($data + [
            'section' => $section,
            'created_by' => $request->user()->id,
        ]));

        return $this->toList($transaction, __('Entry added: :amount', ['amount' => Money::format($transaction->amount, $transaction->currency)]));
    }

    public function edit(Transaction $transaction)
    {
        return view('transactions.form', [
            'section' => $transaction->section,
            'transaction' => $transaction,
            'defaultDate' => null,
            'categories' => Category::options($transaction->section->value, $transaction->category_id),
        ]);
    }

    public function update(Request $request, Transaction $transaction)
    {
        $data = $this->validated($request, $transaction->section, $transaction->category_id);

        DB::transaction(fn () => $transaction->update($data));

        return $this->toList($transaction, __('Entry updated: :amount', ['amount' => Money::format($transaction->amount, $transaction->currency)]));
    }

    public function destroy(Transaction $transaction)
    {
        DB::transaction(fn () => $transaction->delete());

        return $this->toList($transaction, __('Entry deleted.'));
    }

    /** Goes to the entry's month, so a saved entry is always in the list. */
    private function toList(Transaction $transaction, string $message): RedirectResponse
    {
        return redirect()
            ->route('transactions.index', [$transaction->section->slug(), 'month' => $transaction->date->format('Y-m')])
            ->with('success', $message);
    }

    private function validated(Request $request, Section $section, ?int $currentCategoryId = null): array
    {
        $request->merge(['amount' => Money::parse($request->string('amount')->value())]);

        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', Rule::in(Category::options($section->value, $currentCategoryId)->pluck('id'))],
            'amount' => ['required', ...Money::RULES, 'gt:0'],
            'currency' => ['required', Rule::in(Currency::codes())],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
