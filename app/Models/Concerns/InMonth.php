<?php

namespace App\Models\Concerns;

use App\Support\Month;
use Illuminate\Database\Eloquent\Builder;

trait InMonth
{
    public function scopeInMonth(Builder $query, Month $month): void
    {
        $column = $query->qualifyColumn(static::MONTH_COLUMN);

        $query->where($column, '>=', $month->start->toDateString())
            ->where($column, '<', $month->end()->toDateString());
    }
}
