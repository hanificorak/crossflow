@props(['installments', 'empty' => null, 'plan' => null])
@use('App\Support\Format')
<ul class="card overflow-hidden">
    @forelse ($installments as $installment)
        @php $owner = $plan ?? $installment->plan; @endphp
        <li class="row">
            <span @class(['tile flex-col leading-none', 'bg-income/10 text-[#0c6750]' => $installment->paid_at, 'bg-alert/10 text-alert' => $installment->isOverdue()])>
                <span class="text-[15px] font-semibold tabular-nums">{{ $installment->due_date->format('d') }}</span>
                <span class="mt-0.5 text-[10px] font-medium">{{ $installment->due_date->translatedFormat('M') }}</span>
            </span>
            <div class="min-w-0 flex-1">
                @if ($plan)
                    <p class="font-semibold">{{ __('Installment :number', ['number' => $installment->number]) }}</p>
                    <p class="text-xs text-mute">{{ Format::date($installment->due_date) }}</p>
                @else
                    <a class="block truncate font-semibold hover:underline" href="{{ route('installments.show', $owner) }}">{{ $owner->title }}</a>
                    <p class="text-xs text-mute">{{ $installment->number }}/{{ $owner->installment_count }} · {{ Format::date($installment->due_date) }}</p>
                @endif
            </div>
            <div class="flex w-full items-center justify-between gap-3 pl-15 sm:ml-auto sm:w-auto sm:pl-0">
                <div class="flex flex-wrap items-center gap-x-2.5 sm:block sm:text-right">
                    <p class="num font-semibold">{{ App\Support\Money::format($installment->amount, $owner->currency) }}</p>
                    @if ($installment->paid_at)<span class="badge badge-green" title="{{ Format::dateTime($installment->paid_at) }}{{ $installment->payer ? ' · '.$installment->payer->name : '' }}">{{ __('Paid :date', ['date' => Format::shortDate($installment->paid_at)]) }}</span>
                    @elseif ($installment->isOverdue())<span class="badge badge-red">{{ __('Overdue') }}</span>
                    @else<span class="badge badge-amber">{{ __('Unpaid') }}</span>@endif
                </div>
                <x-pay-button :installment="$installment" />
            </div>
        </li>
    @empty
        <li><x-empty icon="installment">{{ $empty ?? __('Nothing here.') }}</x-empty></li>
    @endforelse
</ul>
