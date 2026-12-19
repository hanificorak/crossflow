<?php

namespace App\Models;

use App\Models\Concerns\InMonth;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Installment extends Model
{
    use InMonth;

    public const MONTH_COLUMN = 'due_date';

    protected $fillable = ['number', 'due_date', 'amount', 'paid_at', 'paid_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class, 'installment_plan_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by')->withTrashed();
    }

    /** Leaves out installments of deleted plans. */
    public function scopeOfActivePlans(Builder $query): void
    {
        $query->join('installment_plans', 'installment_plans.id', '=', 'installments.installment_plan_id')
            ->whereNull('installment_plans.deleted_at')
            ->select('installments.*');
    }

    /** Unpaid installments from earlier months that are past due. */
    public function scopeOverdueBefore(Builder $query, Month $month): void
    {
        $query->whereNull('paid_at')
            ->where('due_date', '<', $month->start->min(Carbon::today())->toDateString());
    }

    /** @return array<string, float> paid or unpaid installment totals of the month */
    public static function totalsFor(Month $month, bool $paid): array
    {
        return Money::totals(
            static::ofActivePlans()->inMonth($month)
                ->whereNull('paid_at', not: $paid)
                ->toBase()
                ->select('installment_plans.currency')
                ->selectRaw('SUM(installments.amount) as total')
                ->groupBy('installment_plans.currency')
                ->pluck('total', 'currency')
        );
    }

    public function isOverdue(): bool
    {
        return $this->paid_at === null && $this->due_date->lt(Carbon::today());
    }
}
