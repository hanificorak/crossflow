@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null])
<div>
    <label class="label" for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->class(['input', 'border-alert!' => $errors->has($name)]) }}>
    @if ($hint)<p class="mt-1.5 text-xs text-mute">{{ $hint }}</p>@endif
</div>
