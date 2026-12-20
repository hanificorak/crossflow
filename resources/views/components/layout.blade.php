@props(['title', 'showMonth' => false, 'back' => null])
@php
    $user = auth()->user();
    $currentSection = request()->route('section') ?? request()->route('transaction')?->section;
    $main = [[__('Summary'), 'home', route('summary'), request()->routeIs('summary')]];
    $quick = [];
    foreach (App\Enums\Section::enabled() as $item) {
        $main[] = [$item->label(), $item->icon(), route('transactions.index', $item->slug()), $currentSection === $item];
        $quick[] = [$item->label(), $item->icon(), route('transactions.create', $item->slug())];
    }
    $main[] = [__('Installments'), 'installment', route('installments.index'), request()->routeIs('installments.*')];
    $main[] = [__('Inventory'), 'sofa', route('inventory.index'), request()->routeIs('inventory.*')];
    $quick[] = [__('Installment plan'), 'installment', route('installments.create')];
    $quick[] = [__('Product'), 'sofa', route('inventory.create')];
    $settings = [
        [__('Categories'), 'tags', route('categories.index'), request()->routeIs('categories.*')],
        [__('Users'), 'users', route('users.index'), request()->routeIs('users.*')],
        [__('Logs'), 'logs', route('logs.index'), request()->routeIs('logs.*')],
        [__('Change password'), 'key', route('password.edit'), request()->routeIs('password.*')],
    ];
    $tabs = [$main[0], [__('Income (short)'), ...array_slice($main[1], 1)], null, [__('Expense'), ...array_slice($main[2], 1)]];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body class="min-h-dvh bg-ink text-ink antialiased lg:flex">
    <aside class="sticky top-0 hidden h-dvh w-64 shrink-0 flex-col overflow-y-auto px-4 py-7 lg:flex">
        <a href="{{ route('summary') }}" class="mb-8 block w-fit px-3.5"><x-logo class="[--logo-h:3.25rem]" /></a>
        <nav class="space-y-1" aria-label="{{ __('Main menu') }}">
            @foreach ($main as [$label, $icon, $url, $active])
                <a href="{{ $url }}" @class(['nav-link', 'active' => $active]) @if ($active) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
            @endforeach
        </nav>
        <nav class="mt-5 space-y-1 border-t border-white/10 pt-5" aria-label="{{ __('Settings') }}">
            @foreach ($settings as [$label, $icon, $url, $active])
                <a href="{{ $url }}" @class(['nav-link', 'active' => $active]) @if ($active) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
            @endforeach
        </nav>
        <div class="mt-auto space-y-3 pt-6">
            <x-language dark class="px-2" />
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="nav-link w-full"><x-icon name="logout" /><span class="truncate">{{ __('Sign out') }}</span></button>
            </form>
        </div>
    </aside>

    <div class="flex min-h-dvh min-w-0 flex-1 flex-col">
        <header class="lamplight px-5 pt-[calc(0.875rem+env(safe-area-inset-top))] pb-4 text-white sm:px-8 lg:px-10 lg:pt-4 lg:pb-5">
            <div class="mx-auto max-w-6xl">
                <a href="{{ route('summary') }}" class="mb-3 block w-fit lg:hidden"><x-logo class="[--logo-h:2rem]" /></a>
                @if ($showMonth)<x-month-strip :month="$month" />@endif
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <div class="flex min-w-0 items-center gap-2">
                        @if ($back)<a href="{{ $back }}" class="btn-icon -ml-2.5 text-white/70 hover:bg-white/10 hover:text-white" aria-label="{{ __('Back') }}"><x-icon name="left" /></a>@endif
                        <h1 class="min-w-0 font-display text-xl font-light break-words sm:text-2xl">{{ $title }}</h1>
                    </div>
                    @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
                </div>
                @isset($hero)<div class="mt-3">{{ $hero }}</div>@endisset
            </div>
        </header>

        <main class="flex-1 rounded-t-[28px] bg-canvas px-4 pt-6 pb-32 sm:px-8 lg:rounded-tr-none lg:px-10 lg:pt-9 lg:pb-12">
            <div class="mx-auto max-w-6xl">
                @if (session('error') || $errors->any())
                    <div role="alert" class="mb-5 rounded-2xl bg-alert/10 px-5 py-4 text-sm font-medium text-alert">
                        @if (session('error'))<p>{{ session('error') }}</p>@endif
                        @foreach ($errors->all() as $error)<p>{{ mb_ucfirst($error) }}</p>@endforeach
                    </div>
                @endif
                {{ $slot }}
            </div>
        </main>
    </div>

    @if (session('success'))
        <div class="pointer-events-none fixed inset-x-4 top-[calc(1rem+env(safe-area-inset-top))] z-30 flex justify-center">
            <p role="status" class="toast flex items-center gap-2.5 rounded-full bg-white py-2.5 pr-5 pl-3 text-sm font-semibold text-ink shadow-[0_12px_40px_rgb(0_0_0/0.35)]">
                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-income text-white"><x-icon name="check" class="size-4" /></span>{{ session('success') }}
            </p>
        </div>
    @endif

    {{-- Install as an app: app.js shows it when the browser supports it --}}
    <div id="install" hidden data-label-mobile="{{ __('Add to Home Screen') }}" data-label-mac="{{ __('Add to Dock') }}" data-label-desktop="{{ __('Add to desktop') }}" class="fixed right-4 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] z-20 flex items-center gap-1 rounded-full bg-ink p-1.5 pl-1.5 text-white shadow-[0_12px_40px_rgb(0_0_0/0.35)] ring-1 ring-white/10 lg:right-8 lg:bottom-8">
        <button type="button" data-install class="flex min-h-11 items-center gap-2.5 rounded-full bg-lamp py-2 pr-5 pl-3 text-sm font-semibold text-ink transition hover:bg-[#ffd083] active:scale-97">
            <x-icon name="download" class="size-5" /><span data-install-label>{{ __('Install the app') }}</span>
        </button>
        <button type="button" data-install-dismiss class="btn-icon text-white/60 hover:bg-white/10 hover:text-white" aria-label="{{ __('Not now') }}" title="{{ __('Not now') }}"><x-icon name="close" class="size-4.5" /></button>
    </div>

    <dialog id="install-guide" class="sheet" aria-labelledby="install-guide-title">
        <div class="mb-5 flex items-center justify-between">
            <h2 id="install-guide-title" class="h2">{{ __('Add to Home Screen') }}</h2>
            <button type="button" class="btn-icon -mr-2" data-close aria-label="{{ __('Close') }}"><x-icon name="close" /></button>
        </div>
        <ol class="space-y-3" data-guide="ios">
            <li class="flex items-center gap-4 rounded-2xl bg-canvas p-4 text-sm"><span class="tile bg-white"><x-icon name="share" /></span><span>{!! __('Tap the <b class="font-semibold">Share</b> button: at the bottom in Safari, next to the address bar in Chrome.') !!}</span></li>
            <li class="flex items-center gap-4 rounded-2xl bg-canvas p-4 text-sm"><span class="tile bg-white"><x-icon name="add-home" /></span><span>{!! __('Choose <b class="font-semibold">Add to Home Screen</b> from the list.') !!}</span></li>
            <li class="flex items-center gap-4 rounded-2xl bg-canvas p-4 text-sm"><span class="tile bg-white"><x-icon name="check" /></span><span>{!! __('Tap <b class="font-semibold">Add</b> at the top right. The icon appears on your Home Screen.') !!}</span></li>
        </ol>
        <ol class="space-y-3" data-guide="mac" hidden>
            <li class="flex items-center gap-4 rounded-2xl bg-canvas p-4 text-sm"><span class="tile bg-white"><x-icon name="monitor" /></span><span>{!! __('From the menu bar, choose <b class="font-semibold">File › Add to Dock</b>.') !!}</span></li>
            <li class="flex items-center gap-4 rounded-2xl bg-canvas p-4 text-sm"><span class="tile bg-white"><x-icon name="check" /></span><span>{!! __('Click <b class="font-semibold">Add</b>. The app appears in the Dock and Launchpad.') !!}</span></li>
        </ol>
        <p class="mt-4 text-xs text-mute">{{ __('You may need to sign in once the first time you open it.') }}</p>
    </dialog>

    <nav class="fixed inset-x-0 bottom-0 z-20 flex items-stretch bg-ink px-2 pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="{{ __('Bottom menu') }}">
        @foreach ($tabs as $tab)
            @if ($tab)
                <a href="{{ $tab[2] }}" @class(['tab', 'active' => $tab[3]]) @if ($tab[3]) aria-current="page" @endif><x-icon :name="$tab[1]" class="size-5.5" />{{ $tab[0] }}</a>
            @else
                <div class="flex flex-1 items-center justify-center">
                    <button type="button" data-open="quick-add" aria-label="{{ __('Add a new entry') }}" class="-mt-6 flex size-14 items-center justify-center rounded-full bg-lamp text-ink shadow-[0_6px_28px_rgb(246_189_96/0.45)] transition active:scale-95"><x-icon name="plus" class="size-6.5" /></button>
                </div>
            @endif
        @endforeach
        <button type="button" data-open="menu" class="tab"><x-icon name="menu" class="size-5.5" />{{ __('Menu') }}</button>
    </nav>

    <dialog id="menu" class="sheet" aria-label="{{ __('Menu') }}">
        <div class="mb-4 flex items-center justify-between">
            <p class="h2">{{ $user->name }}</p>
            <button type="button" class="btn-icon -mr-2" data-close aria-label="{{ __('Close') }}"><x-icon name="close" /></button>
        </div>
        <nav class="grid grid-cols-2 gap-2">
            @foreach ([...$main, ...$settings] as [$label, $icon, $url, $active])
                <a href="{{ $url }}" @class(['flex min-h-14 items-center gap-3 rounded-2xl px-4 py-2 text-sm leading-tight font-medium', 'bg-ink text-white' => $active, 'bg-canvas' => ! $active])><x-icon :name="$icon" />{{ $label }}</a>
            @endforeach
        </nav>
        <x-language class="mt-4 justify-center" />
        <form method="post" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button class="btn w-full"><x-icon name="logout" />{{ __('Sign out') }}</button>
        </form>
    </dialog>

    <dialog id="quick-add" class="sheet" aria-labelledby="quick-add-title">
        <div class="mb-4 flex items-center justify-between">
            <h2 id="quick-add-title" class="h2">{{ __('What would you like to add?') }}</h2>
            <button type="button" class="btn-icon -mr-2" data-close aria-label="{{ __('Close') }}"><x-icon name="close" /></button>
        </div>
        <div class="grid grid-cols-2 gap-2">
            @foreach ($quick as [$label, $icon, $url])
                <a href="{{ $url }}" class="flex min-h-24 flex-col justify-between rounded-2xl bg-canvas p-4 text-sm font-medium transition hover:bg-ink hover:text-white"><x-icon :name="$icon" class="size-6" />{{ $label }}</a>
            @endforeach
        </div>
    </dialog>

    <dialog id="delete-dialog" class="sheet" aria-labelledby="delete-title">
        <form method="post" class="space-y-5">
            @csrf
            @method('DELETE')
            <div>
                <h2 id="delete-title" class="h2">{{ __('Delete (title)') }}</h2>
                <p class="mt-1.5 text-sm text-mute">{!! __(':name will be deleted.', ['name' => '<span data-delete-name class="font-semibold text-ink"></span>']) !!}</p>
                <p data-delete-note class="mt-1 text-sm text-mute"></p>
            </div>
            <div>
                <label class="label" for="delete_password">{{ __('Delete password') }}</label>
                <input class="input" id="delete_password" type="password" name="delete_password" required autocomplete="off">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="btn" data-close>{{ __('Cancel') }}</button>
                <button class="btn btn-danger">{{ __('Delete') }}</button>
            </div>
        </form>
    </dialog>
</body>
</html>
