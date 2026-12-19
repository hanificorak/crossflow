@props(['currency', 'points'])
@use('App\Support\Money')
@php
    $max = App\Support\MonthlyTrend::ceiling(max(array_merge(array_column($points, 'income'), array_column($points, 'expense'))));
    $last = count($points) - 1;
@endphp
<section class="card p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="h2">{{ $currency->label() }} · {{ __('last 6 months') }}</h2>
        <ul class="flex gap-4 text-xs font-medium text-mute">
            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-income"></span>{{ __('Income (short)') }}</li>
            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-expense"></span>{{ __('Expense') }}</li>
        </ul>
    </div>
    @if ($max <= 0)
        <p class="flex h-48 items-center justify-center text-sm text-mute">{{ __('No :currency entries in these months.', ['currency' => $currency->label()]) }}</p>
    @else
        <div class="relative mt-8 h-40">
            @foreach ([1, 0.5, 0] as $step)
                <div @class(['absolute inset-x-0 border-t', 'border-ink/30' => $step === 0, 'border-line' => $step !== 0]) style="bottom: {{ $step * 100 }}%">
                    @if ($step > 0)<span class="absolute -top-4 left-0 text-[11px] text-mute tabular-nums">{{ Money::compact($max * $step) }}</span>@endif
                </div>
            @endforeach
            <div class="absolute inset-0 left-10 grid grid-cols-6">
                @foreach ($points as $index => $point)
                    <a href="{{ route('summary', ['month' => $point['month']->key()]) }}" class="group relative flex h-full items-end justify-center gap-0.5 rounded-t-xl hover:bg-ink/4"
                        aria-label="{{ __(':month: income :income, expense :expense', ['month' => $point['month']->label(), 'income' => Money::format($point['income'], $currency), 'expense' => Money::format($point['expense'], $currency)]) }}">
                        @foreach (['income', 'expense'] as $type)
                            <span @class(['w-[30%] max-w-5 rounded-t', 'bg-income' => $type === 'income', 'bg-expense' => $type === 'expense']) style="height: {{ $point[$type] > 0 ? max(1, round($point[$type] / $max * 100, 2)) : 0 }}%"></span>
                        @endforeach
                        <span @class(['pointer-events-none absolute bottom-full z-10 mb-1 hidden rounded-2xl bg-ink px-3.5 py-2.5 text-left text-xs whitespace-nowrap text-white group-hover:block group-focus-visible:block', 'left-0' => $index < 2, 'right-0' => $index > $last - 2])>
                            <span class="block font-semibold">{{ $point['month']->label() }}</span>
                            @foreach (['income' => __('Income (short)'), 'expense' => __('Expense')] as $type => $label)
                                <span class="mt-1 flex items-center gap-2"><span @class(['size-2 rounded-[2px]', 'bg-income' => $type === 'income', 'bg-expense' => $type === 'expense'])></span><span class="text-white/65">{{ $label }}</span><span class="num ml-auto pl-3 font-semibold">{{ Money::format($point[$type], $currency) }}</span></span>
                            @endforeach
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="mt-2 ml-10 grid grid-cols-6 text-center text-xs text-mute">
            @foreach ($points as $index => $point)<span @class(['font-semibold text-ink' => $index === $last])>{{ $point['month']->start->translatedFormat('M') }}</span>@endforeach
        </div>
        <details class="mt-4 text-sm">
            <summary class="w-fit text-xs font-medium text-mute hover:text-ink">{{ __('Show as a table') }}</summary>
            <table class="mt-2 w-full">
                <thead class="text-xs text-mute"><tr><th class="py-1.5 text-left font-medium">{{ __('Month') }}</th><th class="text-right font-medium">{{ __('Income (short)') }}</th><th class="text-right font-medium">{{ __('Expense') }}</th></tr></thead>
                <tbody>@foreach ($points as $point)<tr class="border-t border-line"><td class="py-1.5">{{ $point['month']->start->translatedFormat('M Y') }}</td><td class="num text-right">{{ Money::format($point['income'], $currency) }}</td><td class="num text-right">{{ Money::format($point['expense'], $currency) }}</td></tr>@endforeach</tbody>
            </table>
        </details>
    @endif
</section>
