@use('App\Support\Money')
@use('App\Support\Currency')
<x-layout :title="__('Installments')" show-month>
    <x-slot:actions><a href="{{ route('installments.create') }}" class="btn btn-sm btn-lamp"><x-icon name="plus" class="size-4.5" />{{ __('Add installment') }}</a></x-slot:actions>
    <x-slot:hero>
        <div @class(['grid gap-x-5 gap-y-3', 'grid-cols-2' => count(Currency::cases()) > 1, 'md:grid-cols-3' => count(Currency::cases()) > 2])>
            @foreach (Currency::cases() as $currency)
                @php $open = $unpaid[$currency->value]; $done = $paid[$currency->value]; @endphp
                <div>
                    <x-figure :label="$month->label().' · '.__(':currency due', ['currency' => $currency->name()])" :value="Money::format($open, $currency)" :dim="$open == 0" />
                    @if ($done > 0)<p class="num text-xs text-white/60">{{ __(':amount paid', ['amount' => Money::format($done, $currency)]) }}</p>@endif
                </div>
            @endforeach
        </div>
    </x-slot:hero>

    @if ($overdue->isNotEmpty())
        <h2 class="h2 mb-3 text-alert">{{ __('Overdue installments from earlier months') }}</h2>
        <div class="mb-8"><x-installment-list :installments="$overdue" /></div>
    @endif

    <h2 class="h2 mb-3">{{ __('Installments in :month', ['month' => $month->label()]) }}</h2>
    <x-installment-list :installments="$installments" :empty="__('No installments this month.')" />

    @if ($plans->isNotEmpty())
        <h2 class="h2 mt-8 mb-3">{{ __('All installment plans') }}</h2>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($plans as $plan)
                <a href="{{ route('installments.show', $plan) }}" class="card block p-5 transition hover:ring-1 hover:ring-ink sm:p-6">
                    <span class="flex items-start justify-between gap-3"><span class="font-semibold break-words">{{ $plan->title }}</span>
                        @if ($plan->paid_count === $plan->installment_count)<span class="badge badge-green">{{ __('Done') }}</span>@else<span class="num text-sm text-mute">{{ $plan->paid_count }}/{{ $plan->installment_count }}</span>@endif</span>
                    <span class="num mt-4 block font-display text-2xl font-light">{{ Money::format($plan->remaining, $plan->currency) }}</span>
                    <span class="num mb-4 block text-xs text-mute">{{ __('left to pay · :amount a month', ['amount' => Money::format($plan->amount, $plan->currency)]) }}</span>
                    <x-plan-progress :paid="$plan->paid_count" :total="$plan->installment_count" />
                </a>
            @endforeach
        </div>
    @endif
</x-layout>
