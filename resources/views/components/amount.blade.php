@props(['label' => null, 'value' => null, 'currency' => null, 'pickCurrency' => true, 'hint' => null])
<div class="border-b border-line pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <label class="text-sm font-medium" for="amount">{{ $label ?? __('Amount') }}</label>
        @if ($pickCurrency)<x-currency :value="$currency" />@endif
    </div>
    <div class="mt-3 flex items-baseline gap-3">
        <input id="amount" name="amount" value="{{ old('amount', $value) }}" required inputmode="decimal" autocomplete="off" placeholder="{{ App\Support\Money::plain(0) }}" @error('amount') aria-invalid="true" @enderror
            class="w-full min-w-0 bg-transparent font-display text-[44px] leading-tight font-light outline-none placeholder:text-ink/20 sm:text-6xl">
        @unless ($pickCurrency)<span class="font-display text-3xl font-light text-mute">{{ $currency->symbol() }}</span>@endunless
    </div>
    @if ($hint)<p class="mt-1.5 text-xs text-mute">{{ $hint }}</p>@endif
</div>
