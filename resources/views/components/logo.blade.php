{{-- Wordmark from LOGO_TEXT and LOGO_SUBTEXT, always on a dark background. Set its height with [--logo-h:…]. --}}
@php $subtext = config('crossflow.logo.subtext'); @endphp
<span {{ $attributes->class('logo') }} role="img" aria-label="{{ config('app.name') }}">
    <span class="logo-text">{{ config('crossflow.logo.text') }}</span>
    @if (filled($subtext))<span class="logo-sub">{{ $subtext }}</span>@endif
</span>
