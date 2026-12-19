@use('App\Support\Money')
<x-layout :title="$plan->title" :back="route('installments.index')">
    <x-slot:actions>
        <a class="btn btn-sm btn-ghost" href="{{ route('installments.edit', $plan) }}"><x-icon name="edit" class="size-4" />{{ __('Edit') }}</a>
        <button type="button" class="btn btn-sm btn-ghost" data-delete="{{ route('installments.destroy', $plan) }}" data-name="{{ __(':title installment plan', ['title' => $plan->title]) }}" data-note="{{ __('Its paid installments are also removed from past months.') }}"><x-icon name="trash" class="size-4" />{{ __('Delete') }}</button>
    </x-slot:actions>
    @php [$paid, $open] = $plan->installments->partition(fn ($i) => $i->paid_at !== null); @endphp
    <x-slot:hero>
        <div class="flex flex-wrap gap-x-8 gap-y-2 sm:gap-x-14">
            <x-figure :label="__('Left · :count installments', ['count' => $open->count()])" :value="Money::format($open->sum('amount'), $plan->currency)" />
            <x-figure :label="__('Paid · :count installments', ['count' => $paid->count()])" :value="Money::format($paid->sum('amount'), $plan->currency)" :dim="$paid->isEmpty()" />
            <x-figure :label="__('Total')" :value="Money::format($plan->installments->sum('amount'), $plan->currency)" />
        </div>
    </x-slot:hero>

    <div class="card mb-6 p-5 sm:p-6">
        <x-plan-progress :paid="$paid->count()" :total="$plan->installments->count()" />
        @if ($plan->description)<p class="mt-4 text-sm whitespace-pre-line text-mute">{{ $plan->description }}</p>@endif
    </div>
    <x-installment-list :installments="$plan->installments" :plan="$plan" />
</x-layout>
