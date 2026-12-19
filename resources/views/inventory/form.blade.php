@php $price = fn ($value) => $value === null ? null : App\Support\Money::plain($value); @endphp
<x-layout :title="$item ? __('Edit product') : __('New product')" :back="route('inventory.index')">
    <form method="post" action="{{ $item ? route('inventory.update', $item) : route('inventory.store') }}" class="card mx-auto max-w-2xl space-y-6 p-5 sm:p-8">
        @csrf
        @if ($item) @method('PUT') @endif
        <x-field name="name" :label="__('Product name')" :value="$item?->name" required maxlength="200" />
        <div class="grid grid-cols-2 gap-4">
            <x-field name="quantity" :label="__('Quantity')" type="number" inputmode="numeric" min="0" max="1000000" :value="$item?->quantity ?? 1" required />
            <x-field name="code" :label="__('Product code')" :value="$item?->code" maxlength="50" />
        </div>
        <x-category-chips :categories="$categories" :value="$item?->category_id" optional />
        <div>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><p class="text-sm font-medium">{{ __('Unit price') }}</p><x-currency :value="$item?->currency" /></div>
            <div class="grid grid-cols-2 gap-4">
                <x-field name="purchase_price" :label="__('Purchase')" :value="$price($item?->purchase_price)" inputmode="decimal" autocomplete="off" :placeholder="App\Support\Money::plain(0)" />
                <x-field name="sale_price" :label="__('Sale')" :value="$price($item?->sale_price)" inputmode="decimal" autocomplete="off" :placeholder="App\Support\Money::plain(0)" />
            </div>
        </div>
        <x-description :value="$item?->description" />
        <x-form-actions :cancel="route('inventory.index')" />
    </form>
</x-layout>
