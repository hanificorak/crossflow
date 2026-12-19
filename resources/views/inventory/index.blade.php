@use('App\Support\Money')
@use('App\Support\Format')
@use('App\Support\Currency')
<x-layout :title="__('Inventory')">
    <x-slot:actions><a href="{{ route('inventory.create') }}" class="btn btn-sm btn-lamp"><x-icon name="plus" class="size-4.5" />{{ __('Add product') }}</a></x-slot:actions>
    <x-slot:hero>
        <div class="flex flex-wrap gap-x-8 gap-y-2 sm:gap-x-14">
            <x-figure :label="__('Total quantity')" :value="Format::number($quantity)" />
            <x-figure :label="__('Products')" :value="Format::number($kinds)" />
            @foreach (Currency::cases() as $currency)
                @if ($value[$currency->value] > 0)<x-figure :label="__('Stock value (purchase)')" :value="Money::format($value[$currency->value], $currency)" />@endif
            @endforeach
        </div>
    </x-slot:hero>

    <form method="get" data-auto-submit class="mb-4 grid gap-2 sm:grid-cols-[1fr_14rem_auto]">
        <div class="relative"><x-icon name="search" class="pointer-events-none absolute top-3.5 left-4 text-mute" />
            <input class="input bg-white pl-12" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Product name or code') }}" aria-label="{{ __('Search') }}"></div>
        <select class="input bg-white" name="category" aria-label="{{ __('Category') }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        <button class="btn hidden sm:inline-flex">{{ __('Search') }}</button>
    </form>

    <ul class="card overflow-hidden">
        @forelse ($items as $item)
            <li class="row">
                <div class="min-w-0 flex-1 basis-52">
                    <p class="font-semibold break-words">{{ $item->name }} @if ($item->quantity === 0)<span class="badge badge-red ml-1">{{ __('Sold out') }}</span>@endif</p>
                    <p class="text-xs text-mute">{{ implode(' · ', array_filter([$item->code, $item->category?->name])) }}</p>
                    @if ($item->description)<p class="mt-1 text-xs whitespace-pre-line text-mute">{{ $item->description }}</p>@endif
                </div>
                <dl class="flex gap-5 text-sm">
                    @foreach ([__('Purchase') => $item->purchase_price, __('Sale') => $item->sale_price] as $label => $price)
                        <div class="sm:w-28 sm:text-right"><dt class="text-xs text-mute">{{ $label }}</dt><dd class="num font-semibold">{{ $price === null ? '–' : Money::format($price, $item->currency) }}</dd></div>
                    @endforeach
                </dl>
                <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
                    <div class="flex items-center rounded-full bg-canvas">
                        @foreach ([-1, 1] as $delta)
                            @if ($delta === 1)<span @class(['min-w-9 text-center font-semibold tabular-nums', 'text-alert' => $item->quantity === 0])>{{ $item->quantity }}</span>@endif
                            <form method="post" action="{{ route('inventory.adjust', $item) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="delta" value="{{ $delta }}">
                                <button class="btn-icon hover:bg-ink hover:text-white" aria-label="{{ $item->name }}: {{ $delta > 0 ? __('one more') : __('one less') }}" @disabled($delta < 0 && $item->quantity === 0)><x-icon :name="$delta > 0 ? 'plus' : 'minus'" class="size-4" /></button>
                            </form>
                        @endforeach
                    </div>
                    <div class="-mr-2 flex">
                        <a class="btn-icon" href="{{ route('inventory.edit', $item) }}" aria-label="{{ __('Edit') }}: {{ $item->name }}" title="{{ __('Edit') }}"><x-icon name="edit" class="size-4.5" /></a>
                        <button type="button" class="btn-icon hover:text-alert" aria-label="{{ __('Delete') }}: {{ $item->name }}" title="{{ __('Delete') }}" data-delete="{{ route('inventory.destroy', $item) }}" data-name="{{ $item->name }}"><x-icon name="trash" class="size-4.5" /></button>
                    </div>
                </div>
            </li>
        @empty
            <li><x-empty>{{ $search !== '' || $categoryId ? __('No products match the search.') : __('No products yet.') }}</x-empty></li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $items->links() }}</div>
</x-layout>
