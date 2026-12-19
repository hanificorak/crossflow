@props(['cancel'])
<div class="grid grid-cols-[1fr_auto] gap-2 sm:flex">
    <button class="btn btn-primary sm:px-10">{{ __('Save') }}</button>
    <a class="btn" href="{{ $cancel }}">{{ __('Cancel') }}</a>
</div>
