@php $cancel = $plan ? route('installments.show', $plan) : route('installments.index'); @endphp
<x-layout :title="$plan ? __('Edit installment plan') : __('New installment plan')" :back="$cancel">
    <form method="post" action="{{ $plan ? route('installments.update', $plan) : route('installments.store') }}" class="card mx-auto max-w-2xl space-y-6 p-5 sm:p-8">
        @csrf
        @if ($plan) @method('PUT') @endif
        <x-amount :label="__('Monthly installment')" :value="$plan ? App\Support\Money::plain($plan->amount) : null" :currency="$plan?->currency" :pick-currency="! $plan"
            :hint="$plan ? __('A change applies to unpaid installments only.') : null" />
        <x-field name="title" :label="__('Title')" :value="$plan?->title" required maxlength="200" :placeholder="__('e.g. Car loan')" />
        @unless ($plan)
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="installment_count" :label="__('Number of installments')" type="number" inputmode="numeric" min="1" max="240" required :hint="__('For a debt already running, enter the installments left.')" />
                <x-field name="first_due_date" :label="__('First payment date')" type="date" :value="$defaultDate" required :hint="__('Later installments fall on the same day each month.')" />
            </div>
        @endunless
        <x-description :value="$plan?->description" />
        <x-form-actions :cancel="$cancel" />
    </form>
</x-layout>
