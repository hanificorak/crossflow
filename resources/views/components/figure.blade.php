{{-- Large figure in the dark header --}}
@props(['label', 'value', 'dim' => false])
<div {{ $attributes }}>
    <p class="text-xs text-white/60">{{ $label }}</p>
    <p @class(['num font-display leading-tight font-light sm:text-[28px]', 'text-[clamp(17px,5.6vw,22px)]' => mb_strlen($value) <= 12, 'text-base' => mb_strlen($value) > 12, 'text-white/35' => $dim])>{{ $value }}</p>
</div>
