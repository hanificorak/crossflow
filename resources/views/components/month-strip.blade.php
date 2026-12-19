@props(['month'])
@php
    $link = fn ($m) => request()->fullUrlWithQuery(['month' => $m->key(), 'page' => null]);
    $inYear = fn (int $year, int $number) => App\Support\Month::parse(sprintf('%d-%02d', $year, $number));
    $year = $month->start->year;
    $today = App\Support\Month::current()->key();
@endphp
<nav class="mb-3 flex items-center gap-3" aria-label="{{ __('Pick a month') }}">
    <div class="flex shrink-0 items-center rounded-full bg-white/8">
        @if ($previous = $inYear($year - 1, $month->start->month))
            <a href="{{ $link($previous) }}" class="btn-icon size-9 text-white/70 hover:bg-white/10 hover:text-white" aria-label="{{ $year - 1 }}"><x-icon name="left" class="size-4" /></a>
        @endif
        <span class="text-sm font-semibold tabular-nums">{{ $year }}</span>
        @if ($next = $inYear($year + 1, $month->start->month))
            <a href="{{ $link($next) }}" class="btn-icon size-9 text-white/70 hover:bg-white/10 hover:text-white" aria-label="{{ $year + 1 }}"><x-icon name="right" class="size-4" /></a>
        @endif
    </div>
    <div class="no-scrollbar relative -mr-5 flex flex-1 gap-1 overflow-x-auto py-0.5 pr-5 sm:mr-0 sm:pr-0" data-month-strip>
        @foreach (range(1, 12) as $number)
            @php $item = $inYear($year, $number); $selected = $item->key() === $month->key(); @endphp
            <a href="{{ $link($item) }}" aria-label="{{ $item->label() }}" @if ($selected) aria-current="true" @endif
                @class(['relative flex h-9 min-w-13 flex-1 items-center justify-center rounded-full px-3 text-sm font-medium transition', 'bg-lamp text-ink' => $selected, 'text-white/65 hover:bg-white/10 hover:text-white' => ! $selected])>
                {{ $item->start->translatedFormat('M') }}
                @if ($item->key() === $today && ! $selected)<span class="absolute bottom-1 size-1 rounded-full bg-lamp"></span>@endif
            </a>
        @endforeach
    </div>
</nav>
