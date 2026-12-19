<x-layout :title="$transaction ? __('Edit entry') : __(':section: new entry', ['section' => $section->label()])" :back="route('transactions.index', $section->slug())">
    <form method="post" action="{{ $transaction ? route('transactions.update', $transaction) : route('transactions.store', $section->slug()) }}" class="card mx-auto max-w-2xl space-y-6 p-5 sm:p-8">
        @csrf
        @if ($transaction) @method('PUT') @endif
        <x-amount :value="$transaction ? App\Support\Money::plain($transaction->amount) : null" :currency="$transaction?->currency" />
        <div class="grid gap-5 sm:grid-cols-[1fr_auto]">
            <x-field name="title" :label="__('Title')" :value="$transaction?->title" required maxlength="200" />
            <x-field name="date" :label="__('Date')" type="date" :value="$transaction?->date->toDateString() ?? $defaultDate" required />
        </div>
        <x-category-chips :categories="$categories" :value="$transaction?->category_id" />
        <x-description :value="$transaction?->description" />
        <x-form-actions :cancel="route('transactions.index', $section->slug())" />
    </form>
</x-layout>
