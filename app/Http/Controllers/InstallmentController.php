<?php

namespace App\Http\Controllers;

use App\Support\Currency;
use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Support\Format;
use App\Support\Language;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InstallmentController extends Controller
{
    public function index(Request $request)
    {
        $month = Month::fromRequest($request);

        return view('installments.index', [
            'month' => $month,
            'installments' => Installment::ofActivePlans()->inMonth($month)
                ->with(['plan', 'payer'])->orderBy('due_date')->orderBy('installments.id')->get(),
            'overdue' => Installment::ofActivePlans()->overdueBefore($month)
                ->with('plan')->orderBy('due_date')->get(),
            'paid' => Installment::totalsFor($month, paid: true),
            'unpaid' => Installment::totalsFor($month, paid: false),
            'plans' => InstallmentPlan::withCount(['installments as paid_count' => fn ($q) => $q->whereNotNull('paid_at')])
                ->withSum(['installments as remaining' => fn ($q) => $q->whereNull('paid_at')], 'amount')
                ->orderBy('title')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('installments.form', [
            'plan' => null,
            'defaultDate' => Month::fromRequest($request)->defaultDate(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, [
            'currency' => ['required', Rule::in(Currency::codes())],
            'installment_count' => ['required', 'integer', 'between:1,240'],
            'first_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2080-01-01'],
        ]);

        $plan = DB::transaction(function () use ($data, $request) {
            $plan = InstallmentPlan::create($data + ['created_by' => $request->user()->id]);
            $plan->generateInstallments();

            return $plan;
        });

        return redirect()->route('installments.show', $plan)
            ->with('success', __('Installment plan added: :count × :amount', ['count' => $plan->installment_count, 'amount' => Money::format($plan->amount, $plan->currency)]));
    }

    public function show(InstallmentPlan $plan)
    {
        return view('installments.show', ['plan' => $plan->load('installments.payer')]);
    }

    public function edit(InstallmentPlan $plan)
    {
        return view('installments.form', ['plan' => $plan, 'defaultDate' => null]);
    }

    /** A new amount applies to unpaid installments only. */
    public function update(Request $request, InstallmentPlan $plan)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($plan, $data) {
            $plan->update($data);

            if ($plan->wasChanged('amount')) {
                $plan->installments()->whereNull('paid_at')->update(['amount' => $plan->amount]);
            }
        });

        return redirect()->route('installments.show', $plan)->with('success', __('Installment plan updated.'));
    }

    public function destroy(InstallmentPlan $plan)
    {
        DB::transaction(fn () => $plan->delete());

        return redirect()->route('installments.index')->with('success', __('Installment plan deleted.'));
    }

    /** The wanted state is sent explicitly, so a double click cannot flip it back. */
    public function pay(Request $request, Installment $installment)
    {
        $paid = (bool) $request->validate(['paid' => ['required', 'boolean']])['paid'];

        DB::transaction(function () use ($installment, $paid, $request) {
            $installment = Installment::lockForUpdate()->findOrFail($installment->id);
            $plan = $installment->plan ?? abort(404);

            if (($installment->paid_at !== null) === $paid) {
                return;
            }

            $installment->update([
                'paid_at' => $paid ? now() : null,
                'paid_by' => $paid ? $request->user()->id : null,
            ]);

            Language::inDefault(fn () => ActivityLog::record(
                $paid ? 'paid' : 'unpaid',
                __(':title :number/:count · due :date · :amount', [
                    'title' => $plan->title,
                    'number' => $installment->number,
                    'count' => $plan->installment_count,
                    'date' => Format::date($installment->due_date),
                    'amount' => Money::format($installment->amount, $plan->currency),
                ]),
                $installment,
            ));
        });

        return back()->with('success', $paid ? __('Installment marked as paid.') : __('Installment marked as unpaid.'));
    }

    private function validated(Request $request, array $extra = []): array
    {
        $request->merge(['amount' => Money::parse($request->string('amount')->value())]);

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', ...Money::RULES, 'gt:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ] + $extra);
    }
}
