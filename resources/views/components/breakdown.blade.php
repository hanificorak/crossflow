{{-- Category breakdown; one card per currency, so amounts in different currencies never mix. --}}
@props(['section', 'breakdown', 'selected' => null])
@use('App\Support\Money')
@use('App\Support\Format')
<div class="mb-6 grid gap-4 md:grid-cols-2">
    @foreach (App\Support\Currency::cases() as $currency)
        @php
            $items = $breakdown->map(fn ($row, $id) => ['id' => $id, 'name' => $row['name'], 'total' => $row['totals'][$currency->value]])->where('total', '>', 0)->sortByDesc('total');
            $sum = $items->sum('total');
        @endphp
        @if ($sum > 0)
            <section class="card p-5 sm:p-6 md:only:col-span-2">
                <h2 class="h2">{{ __(':currency breakdown', ['currency' => $currency->label()]) }}</h2>
                <ul class="mt-3 space-y-1">
                    @foreach ($items as $item)
                        <li><a href="{{ route('transactions.index', [$section->slug(), 'category' => $selected === $item['id'] ? null : $item['id']]) }}"
                            @class(['-mx-3 block rounded-2xl px-3 py-2 transition hover:bg-canvas', 'bg-canvas' => $selected === $item['id']])>
                            <span class="flex items-baseline justify-between gap-3 text-sm"><span class="truncate font-medium">{{ $item['name'] }}</span><span class="num">{{ Money::format($item['total'], $currency) }} <span class="inline-block w-10 text-right text-mute">{{ Format::percent(round($item['total'] / $sum * 100)) }}</span></span></span>
                            <span class="mt-2 block h-1.5 rounded-full bg-ink/8"><span class="block h-full rounded-full bg-ink" style="width: {{ max(1, round($item['total'] / $sum * 100, 1)) }}%"></span></span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</div>
