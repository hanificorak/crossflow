<x-layout :title="$user ? __('Edit user') : __('New user')" :back="route('users.index')">
    <form method="post" action="{{ $user ? route('users.update', $user) : route('users.store') }}" class="card mx-auto max-w-2xl space-y-6 p-5 sm:p-8">
        @csrf
        @if ($user) @method('PUT') @endif
        <x-field name="name" :label="__('Full name')" :value="$user?->name" required maxlength="100" />
        <x-field name="email" :label="__('Email')" type="email" :value="$user?->email" required autocomplete="off" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="password" :label="__('Password')" type="password" :required="! $user" minlength="8" autocomplete="new-password" :hint="$user ? __('Leave empty to keep it.') : __('At least 8 characters, with letters and numbers.')" />
            <x-field name="password_confirmation" :label="__('Password (again)')" type="password" :required="! $user" autocomplete="new-password" />
        </div>
        @if ($user?->isAdmin())
            <input type="hidden" name="is_active" value="1">
        @else
            <fieldset>
                <legend class="label">{{ __('Status') }}</legend>
                <div class="flex gap-2">
                    @foreach ([1 => __('Active'), 0 => __('Inactive')] as $key => $text)
                        <label class="chip"><input type="radio" name="is_active" value="{{ $key }}" class="sr-only" required @checked((int) old('is_active', $user?->is_active ?? 1) === $key)>{{ $text }}</label>
                    @endforeach
                </div>
            </fieldset>
            <p class="text-xs text-mute">{{ __('Staff see and edit all entries. Only the administrator edits user details.') }}</p>
        @endif
        <x-form-actions :cancel="route('users.index')" />
    </form>
</x-layout>
