@props(['dark' => false])
@php $languages = App\Support\Language::available(); @endphp
@if (count($languages) > 1)
    <form method="post" action="{{ route('language') }}" role="group" aria-label="{{ __('Language') }}" {{ $attributes->class(['flex items-center gap-1']) }}>
        @csrf
        @foreach ($languages as $code => $name)
            @php $current = $code === app()->getLocale(); @endphp
            <button name="locale" value="{{ $code }}" lang="{{ $code }}" title="{{ $name }}" aria-label="{{ $name }}" @if ($current) aria-pressed="true" @else aria-pressed="false" @endif
                @class([
                    'flex min-h-9 min-w-11 items-center justify-center rounded-full px-3 text-xs font-semibold tracking-wide transition active:scale-95',
                    'text-white/55 hover:bg-white/8 hover:text-white' => $dark && ! $current,
                    'bg-white/12 text-white' => $dark && $current,
                    'text-mute hover:bg-canvas hover:text-ink' => ! $dark && ! $current,
                    'bg-ink text-white' => ! $dark && $current,
                ])>{{ strtoupper($code) }}</button>
        @endforeach
    </form>
@endif
