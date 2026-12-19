@props(['icon' => 'sofa'])
<div class="flex flex-col items-center px-6 py-12 text-center">
    <span class="tile"><x-icon :name="$icon" /></span>
    <p class="mt-3 text-sm text-mute">{{ $slot }}</p>
</div>
