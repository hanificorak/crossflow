<?php

namespace App\Models;

use App\Support\Currency;
use App\Enums\Section;
use App\Models\Concerns\InMonth;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use InMonth, LogsActivity, SoftDeletes;

    public const MONTH_COLUMN = 'date';

    protected $fillable = ['section', 'category_id', 'date', 'title', 'amount', 'currency', 'description', 'created_by'];

    protected function casts(): array
    {
        return [
            'section' => Section::class,
            'currency' => Currency::class,
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    protected static function logLabels(): array
    {
        return [
            'date' => __('Date'),
            'title' => __('Title'),
            'category_id' => __('Category'),
            'amount' => __('Amount'),
            'currency' => __('Currency'),
            'description' => __('Description'),
        ];
    }

    public function logTitle(): string
    {
        return $this->section->label().': '.$this->title;
    }
}
