@if ($paginator->hasPages())
    <nav class="flex items-center justify-between text-sm" aria-label="{{ __('Pages') }}">
        @if ($paginator->onFirstPage()) <span></span> @else <a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ {{ __('Previous') }}</a> @endif
        <span class="text-mute">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} · {{ trans_choice(':count entry|:count entries', $paginator->total()) }}</span>
        @if ($paginator->hasMorePages()) <a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }} ›</a> @else <span></span> @endif
    </nav>
@endif
