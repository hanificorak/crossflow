@use('App\Support\Money')
@use('App\Support\Currency')
<x-layout :title="__('Summary')" show-month>
    <x-slot:actions><button type="button" class="btn btn-sm btn-lamp hidden lg:inline-flex" data-open="quick-add"><x-icon name="plus" class="size-4.5" />{{ __('New entry') }}</button></x-slot:actions>
    <x-slot:hero>
        <div @class(['grid gap-5 md:gap-10', 'grid-cols-2' => count($cards) > 1, 'md:grid-cols-3' => count($cards) > 2])>
            @foreach ($cards as $card)
                @php $flow = $card['income'] + $card['expense']; @endphp
                <section>
                    <p class="text-xs text-white/60">{{ $month->label() }} · {{ __(':currency balance', ['currency' => $card['currency']->name()]) }}</p>
                    <p @class(['num font-display leading-tight font-light sm:text-4xl', 'text-[clamp(17px,5.6vw,22px)]' => abs($card['net']) < 1_000_000, 'text-base' => abs($card['net']) >= 1_000_000, 'text-white/35' => $flow == 0, 'text-[#ff9b85]' => $card['net'] < 0])>{{ str_replace('-', '−', Money::format($card['net'], $card['currency'])) }}</p>
                    <div class="mt-2 flex h-1 gap-0.5" aria-hidden="true">
                        @if ($flow > 0)
                            @if ($card['income'] > 0)<span class="rounded-full bg-[#2fb892]" style="flex: {{ $card['income'] / $flow }}"></span>@endif
                            @if ($card['expense'] > 0)<span class="rounded-full bg-expense" style="flex: {{ $card['expense'] / $flow }}"></span>@endif
                        @else
                            <span class="flex-1 rounded-full bg-white/12"></span>
                        @endif
                    </div>
                    <dl class="mt-2 flex flex-col gap-0.5 text-xs sm:flex-row sm:justify-between sm:text-sm">
                        <div class="flex items-center gap-2"><span class="size-2 rounded-full bg-[#2fb892]"></span><dt class="text-white/60">{{ __('Income (short)') }}</dt><dd class="num font-semibold">{{ Money::format($card['income'], $card['currency']) }}</dd></div>
                        <div class="flex items-center gap-2"><span class="size-2 rounded-full bg-expense"></span><dt class="text-white/60">{{ __('Expense') }}</dt><dd class="num font-semibold">{{ Money::format($card['expense'], $card['currency']) }}</dd></div>
                    </dl>
                </section>
            @endforeach
        </div>
    </x-slot:hero>

    @if ($overdue->isNotEmpty())
        <h2 class="h2 mb-3 text-alert">{{ __('Overdue installments from earlier months') }}</h2>
        <div class="mb-8"><x-installment-list :installments="$overdue" /></div>
    @endif

    <div class="grid gap-4 xl:grid-cols-2">
        @foreach (Currency::cases() as $currency)<x-trend-chart :currency="$currency" :points="$trend[$currency->value]" />@endforeach
    </div>

    <div class="mt-8 grid items-start gap-8 xl:grid-cols-2 xl:gap-4">
        <section>
            <h2 class="h2 mb-3">{{ __('Sections') }}</h2>
            <ul class="card overflow-hidden">
                @foreach ($rows as $row)
                    <li class="border-b border-line last:border-b-0">
                        <a href="{{ $row['url'] }}" class="flex items-center gap-4 px-4 py-3.5 transition hover:bg-canvas/60 sm:px-6">
                            <span class="tile"><x-icon :name="$row['icon']" /></span>
                            <span class="min-w-0 flex-1 font-semibold">{{ $row['label'] }}</span>
                            <span class="text-right">
                                @php $filled = array_filter($row['totals'], fn ($total) => $total > 0); @endphp
                                @forelse ($filled as $code => $total)
                                    <span @class(['num block font-semibold', 'text-income' => $row['income']])>{{ $row['income'] ? '+' : '−' }}{{ Money::format($total, Currency::from($code)) }}</span>
                                @empty
                                    <span class="text-sm text-mute">{{ __('No entries') }}</span>
                                @endforelse
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        <section>
            <h2 class="h2 mb-3">{{ __('Unpaid installments this month') }}</h2>
            <x-installment-list :installments="$unpaid" :empty="__('No unpaid installments this month.')" />
        </section>
    </div>
</x-layout>
