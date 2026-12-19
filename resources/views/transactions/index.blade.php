@use('App\Support\Money')
@use('App\Support\Currency')
<x-layout :title="$section->label()" show-month>
    <x-slot:actions>
        <a href="{{ route('transactions.create', $section->slug()) }}" class="btn btn-sm btn-lamp"><x-icon name="plus" class="size-4.5" />{{ $section->isIncome() ? __('Add income') : __('Add expense') }}</a>
    </x-slot:actions>
    <x-slot:hero>
        <div class="grid grid-cols-2 gap-x-5 sm:flex sm:gap-x-14">
            @foreach (Currency::cases() as $currency)
                <x-figure :label="$month->label().($categoryId ? ' · '.__('selected category') : '')" :value="Money::format($totals[$currency->value], $currency)" :dim="$totals[$currency->value] == 0" />
            @endforeach
        </div>
    </x-slot:hero>

    @if ($breakdown->isNotEmpty())<x-breakdown :section="$section" :breakdown="$breakdown" :selected="$categoryId" />@endif

    @if ($categoryId)
        <a class="btn btn-sm mb-4" href="{{ route('transactions.index', $section->slug()) }}"><x-icon name="close" class="size-4" />{{ __('Clear category filter') }}</a>
    @endif

    <ul class="card overflow-hidden">
        @forelse ($transactions as $transaction)
            <li class="row">
                <span class="tile flex-col leading-none">
                    <span class="text-[15px] font-semibold tabular-nums">{{ $transaction->date->format('d') }}</span>
                    <span class="mt-0.5 text-[10px] font-medium text-mute">{{ $transaction->date->translatedFormat('M') }}</span>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold break-words">{{ $transaction->title }}</p>
                    <p class="text-xs text-mute">{{ $transaction->category->name }} · {{ $transaction->creator->name }}</p>
                    @if ($transaction->description)<p class="mt-1 text-xs whitespace-pre-line text-mute">{{ $transaction->description }}</p>@endif
                </div>
                <div class="ml-auto flex flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-4">
                    <p @class(['num font-semibold sm:text-lg', 'text-income' => $section->isIncome()])>{{ Money::format($transaction->amount, $transaction->currency) }}</p>
                    <div class="-mr-2 flex">
                        <a class="btn-icon" href="{{ route('transactions.edit', $transaction) }}" aria-label="{{ __('Edit') }}: {{ $transaction->title }}" title="{{ __('Edit') }}"><x-icon name="edit" class="size-4.5" /></a>
                        <button type="button" class="btn-icon hover:text-alert" aria-label="{{ __('Delete') }}: {{ $transaction->title }}" title="{{ __('Delete') }}" data-delete="{{ route('transactions.destroy', $transaction) }}" data-name="{{ $transaction->title }} ({{ Money::format($transaction->amount, $transaction->currency) }})"><x-icon name="trash" class="size-4.5" /></button>
                    </div>
                </div>
            </li>
        @empty
            <li><x-empty :icon="$section->icon()">{{ __('No entries for :month.', ['month' => $month->label()]) }}</x-empty></li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $transactions->links() }}</div>
</x-layout>
