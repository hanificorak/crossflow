@props(['title' => null])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0b0b0c">
<title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
<link rel="icon" type="image/png" sizes="64x64" href="{{ App\Http\Controllers\AppShellController::iconUrl(64) }}">
<link rel="apple-touch-icon" href="{{ App\Http\Controllers\AppShellController::iconUrl(180) }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('crossflow.short_name') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
{{-- with the language cookie, so the installed app is named in the picked language --}}
<link rel="manifest" href="{{ route('manifest', [], false) }}" crossorigin="use-credentials">
@vite(['resources/css/app.css', 'resources/js/app.js'])
