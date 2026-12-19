<?php

namespace App\Models;

use App\Support\Currency;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = ['name', 'code', 'category_id', 'quantity', 'purchase_price', 'sale_price', 'currency', 'description', 'created_by'];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'quantity' => 'integer',
            'purchase_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected static function logLabels(): array
    {
        return [
            'name' => __('Product'),
            'code' => __('Code'),
            'category_id' => __('Category'),
            'quantity' => __('Quantity'),
            'purchase_price' => __('Purchase price'),
            'sale_price' => __('Sale price'),
            'currency' => __('Currency'),
            'description' => __('Description'),
        ];
    }

    public function logTitle(): string
    {
        return __('Inventory: :name', ['name' => $this->name]);
    }
}
