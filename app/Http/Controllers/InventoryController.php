<?php

namespace App\Http\Controllers;

use App\Support\Currency;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Support\Language;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    private const MAX_QUANTITY = 1_000_000;

    public function index(Request $request)
    {
        $search = trim($request->string('q')->value());
        $categoryId = $request->integer('category') ?: null;

        $query = InventoryItem::query()
            ->when($search !== '', fn ($q) => $q->where(
                fn ($q) => $q->whereLike('name', "%{$search}%")->orWhereLike('code', "%{$search}%")
            ))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId));

        return view('inventory.index', [
            'search' => $search,
            'categoryId' => $categoryId,
            'categories' => Category::where('section', Category::INVENTORY)->orderBy('name')->get(),
            'kinds' => (clone $query)->count(),
            'quantity' => (int) (clone $query)->sum('quantity'),
            'value' => Money::totals(
                (clone $query)->toBase()->select('currency')->selectRaw('SUM(quantity * purchase_price) as total')
                    ->groupBy('currency')->pluck('total', 'currency')
            ),
            'items' => $query->with('category')->orderBy('name')->paginate(50)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('inventory.form', ['item' => null, 'categories' => Category::options(Category::INVENTORY)]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(fn () => InventoryItem::create($data + ['created_by' => $request->user()->id]));

        return redirect()->route('inventory.index')->with('success', __('Product added.'));
    }

    public function edit(InventoryItem $item)
    {
        return view('inventory.form', [
            'item' => $item,
            'categories' => Category::options(Category::INVENTORY, $item->category_id),
        ]);
    }

    public function update(Request $request, InventoryItem $item)
    {
        $data = $this->validated($request, $item);

        DB::transaction(fn () => $item->update($data));

        return redirect()->route('inventory.index')->with('success', __('Product updated.'));
    }

    /** Quick stock in/out by one. */
    public function adjust(Request $request, InventoryItem $item)
    {
        $delta = (int) $request->validate(['delta' => ['required', 'integer', Rule::in([-1, 1])]])['delta'];

        DB::transaction(function () use ($item, $delta) {
            $item = InventoryItem::lockForUpdate()->findOrFail($item->id);
            $old = $item->quantity;
            $new = $old + $delta;

            if ($new < 0 || $new > self::MAX_QUANTITY) {
                throw ValidationException::withMessages(['delta' => __(':name has :count in stock; this cannot be done.', ['name' => $item->name, 'count' => $old])]);
            }

            $item->quantity = $new;
            $item->saveQuietly();

            Language::inDefault(fn () => ActivityLog::record('stock', $item->logTitle(), $item, [__('Quantity') => [(string) $old, (string) $new]]));
        });

        return back()->with('success', __(':name: stock updated.', ['name' => $item->name]));
    }

    public function destroy(InventoryItem $item)
    {
        DB::transaction(fn () => $item->delete());

        return redirect()->route('inventory.index')->with('success', __('Product deleted.'));
    }

    private function validated(Request $request, ?InventoryItem $item = null): array
    {
        $request->merge([
            'purchase_price' => Money::parse($request->string('purchase_price')->value()),
            'sale_price' => Money::parse($request->string('sale_price')->value()),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('inventory_items')->withoutTrashed()->ignore($item)],
            'category_id' => ['nullable', 'integer', Rule::in(Category::options(Category::INVENTORY, $item?->category_id)->pluck('id'))],
            'quantity' => ['required', 'integer', 'between:0,'.self::MAX_QUANTITY],
            'purchase_price' => ['nullable', ...Money::RULES, 'gte:0'],
            'sale_price' => ['nullable', ...Money::RULES, 'gte:0'],
            'currency' => ['required', Rule::in(Currency::codes())],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
