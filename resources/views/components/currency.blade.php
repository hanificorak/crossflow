@props(['value' => null])
@php $selected = old('currency', $value?->value ?? App\Support\Currency::default()->value); @endphp
<fieldset {{ $attributes->class(['inline-flex rounded-full bg-canvas p-1']) }}>
    <legend class="sr-only">{{ __('Currency') }}</legend>
    @foreach (App\Support\Currency::cases() as $currency)
        <label class="flex min-h-10 flex-1 items-center justify-center rounded-full px-5 text-sm whitespace-nowrap font-semibold text-mute transition has-checked:bg-ink has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink">
            <input type="radio" name="currency" value="{{ $currency->value }}" class="sr-only" required @checked($selected === $currency->value)>{{ $currency->label() }}
        </label>
    @endforeach
</fieldset>
