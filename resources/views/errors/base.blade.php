<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head />
</head>
<body class="lamplight flex min-h-dvh flex-col items-center justify-center bg-ink p-6 text-center text-white">
    <x-logo class="[--logo-h:5rem]" />
    <p class="mt-10 text-lg">{{ $message }}</p>
    <a href="/" class="btn btn-lamp mt-6">{{ __('Back to the start page') }}</a>
</body>
</html>
