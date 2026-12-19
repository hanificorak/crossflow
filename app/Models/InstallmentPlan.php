<?php

namespace App\Models;

use App\Support\Currency;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A debt the business pays in monthly installments (a car, a machine, ...). */
class InstallmentPlan extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = ['title', 'amount', 'currency', 'installment_count', 'first_due_date', 'description', 'created_by'];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'amount' => 'decimal:2',
            'first_due_date' => 'date',
            'installment_count' => 'integer',
        ];
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }

    /** Creates the monthly installments. A due day like the 31st falls on the last day of shorter months. */
    public function generateInstallments(): void
    {
        $this->installments()->createMany(
            collect(range(1, $this->installment_count))->map(fn (int $number) => [
                'number' => $number,
                'due_date' => $this->first_due_date->copy()->addMonthsNoOverflow($number - 1),
                'amount' => $this->amount,
            ])->all()
        );
    }

    protected static function logLabels(): array
    {
        return [
            'title' => __('Title'),
            'amount' => __('Amount'),
            'currency' => __('Currency'),
            'installment_count' => __('Number of installments'),
            'first_due_date' => __('First payment'),
            'description' => __('Description'),
        ];
    }

    public function logTitle(): string
    {
        return __('Installment: :title', ['title' => $this->title]);
    }
}
