{{-- Shown by the service worker when there is no connection. The inline styles keep it readable even if the stylesheet is not cached. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="__('No connection')" />
    <style>
        html { background: #0b0b0c; color: #fff; font-family: ui-sans-serif, system-ui, sans-serif; }
        body { margin: 0; min-height: 100dvh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 24px; text-align: center; }
    </style>
</head>
<body class="lamplight flex min-h-dvh flex-col items-center justify-center bg-ink p-6 text-center text-white">
    <x-logo class="[--logo-h:3.5rem]" />
    <h1 class="mt-10 text-xl font-medium">{{ __('No internet connection') }}</h1>
    <p class="mt-3 max-w-md text-[15px] text-white/60">{{ __('Try again when you are back online. Nothing you entered is lost; if a form was not saved, send it again.') }}</p>
    <a href="" class="btn btn-lamp mt-7">{{ __('Try again') }}</a>
</body>
</html>
