<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="__('Sign in (title)')" />
</head>
<body class="relative flex min-h-dvh flex-col bg-ink text-ink antialiased lg:flex-row">
    <x-language dark class="absolute top-[calc(0.75rem+env(safe-area-inset-top))] left-3 z-10 lg:top-6 lg:left-6" />
    <section @class([
        'flex flex-col items-center justify-center px-6 text-white lg:w-[58%] lg:flex-none lg:p-12',
        'pt-[calc(2.5rem+env(safe-area-inset-top))]' => count(App\Support\Language::available()) < 2,
        'pt-[calc(4.25rem+env(safe-area-inset-top))]' => count(App\Support\Language::available()) > 1,
    ])>
        <h1><x-logo class="[--logo-h:4rem] sm:[--logo-h:5rem] lg:[--logo-h:7rem]" /></h1>
        <svg viewBox="30 60 580 372" class="mt-4 w-full max-w-sm overflow-visible lg:mt-12 lg:max-w-2xl" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <defs>
                <linearGradient id="beam" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#f6bd60" stop-opacity=".55" /><stop offset="1" stop-color="#f6bd60" stop-opacity=".1" /></linearGradient>
                <radialGradient id="halo"><stop stop-color="#f6bd60" stop-opacity=".5" /><stop offset="1" stop-color="#f6bd60" stop-opacity="0" /></radialGradient>
            </defs>
            <g class="light" stroke="none">
                <circle cx="372" cy="152" r="150" fill="url(#halo)" />
                <ellipse cx="372" cy="420" rx="136" ry="8" fill="#f6bd60" opacity=".35" />
            </g>
            <path class="draw" pathLength="1" d="M40 420 H600" />
            {{-- Floor lamp --}}
            <path class="draw" pathLength="1" d="M534 420 h52 M560 420 V190 C560 92 440 52 372 112" />
            <path class="draw" pathLength="1" d="M336 150 a36 36 0 0 1 72 0 Z" />
            <circle class="light" cx="372" cy="155" r="7" fill="#ffe2ad" stroke="none" />
            {{-- Sofa --}}
            <g fill="#0b0b0c">
                <path class="draw" pathLength="1" d="M200 344 V278 q0-26 26-26 H434 q26 0 26 26 V344" />
                <path class="draw" pathLength="1" d="M330 252 V344" />
                <path class="draw" pathLength="1" d="M200 344 H460 V392 H200 Z" />
                <path class="draw" pathLength="1" d="M330 344 V392" />
                <rect class="draw" pathLength="1" x="166" y="308" width="38" height="86" rx="17" />
                <rect class="draw" pathLength="1" x="456" y="308" width="38" height="86" rx="17" />
            </g>
            <path class="draw" pathLength="1" d="M186 394 l-5 26 M474 394 l5 26" />
            <path class="light" d="M338 151 H406 L508 419 H236 Z" fill="url(#beam)" stroke="none" />
            {{-- Side table and vase --}}
            <path class="draw" pathLength="1" d="M64 346 H140 M102 346 V420 M82 420 H122" />
            <path class="draw" pathLength="1" d="M90 346 C82 330 88 318 96 312 V302 H108 V312 C116 318 122 330 114 346" />
            <path class="draw" pathLength="1" d="M102 302 C100 268 108 244 98 208 M101 276 c-16-2-24-12-26-24 c16 0 26 10 26 24 M103 256 c14-2 22-12 22-26 c-14 2-22 12-22 26 M100 230 c-12-4-18-14-16-26 c12 4 18 14 16 26" />
            {{-- Picture --}}
            <path class="draw" pathLength="1" d="M190 112 h74 v96 h-74 Z M202 186 c14-34 24-34 34-14 c6-12 12-12 18 0" />
        </svg>
    </section>

    <main class="mt-8 flex flex-1 items-start justify-center rounded-t-[28px] bg-canvas px-6 pt-9 pb-10 lg:mt-0 lg:items-center lg:rounded-t-none lg:rounded-l-[40px] lg:p-12">
        <form method="post" action="{{ route('login.store') }}" class="w-full max-w-sm space-y-5">
            @csrf
            <h2 class="font-display text-3xl font-light">{{ __('Sign in') }}</h2>
            @if ($errors->any())
                <p role="alert" class="rounded-2xl bg-alert/10 px-4 py-3 text-sm font-medium text-alert">{{ mb_ucfirst($errors->first()) }}</p>
            @endif
            <x-field name="email" :label="__('Email')" type="email" required autocomplete="username" class="bg-white" />
            <x-field name="password" :label="__('Password')" type="password" required autocomplete="current-password" class="bg-white" />
            <label class="flex min-h-11 w-fit items-center gap-3 text-sm"><input type="checkbox" name="remember" value="1" class="size-5 accent-ink">{{ __('Remember me') }}</label>
            <button class="btn btn-primary min-h-13 w-full text-base">{{ __('Sign in') }}</button>
        </form>
    </main>
</body>
</html>
