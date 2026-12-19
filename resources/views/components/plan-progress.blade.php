{{-- One segment per installment; a single bar for very long plans. --}}
@props(['paid', 'total'])
<div role="img" aria-label="{{ __(':paid of :total installments paid', ['paid' => $paid, 'total' => $total]) }}">
    @if ($total <= 36)
        <div class="flex gap-0.5">
            @for ($i = 0; $i < $total; $i++)<span @class(['h-2 flex-1 rounded-[3px]', 'bg-income' => $i < $paid, 'bg-ink/10' => $i >= $paid])></span>@endfor
        </div>
    @else
        <div class="h-2 overflow-hidden rounded-full bg-ink/10"><div class="h-full rounded-full bg-income" style="width: {{ $paid / $total * 100 }}%"></div></div>
    @endif
</div>
