<x-layout :title="__('Change password')">
    <form method="post" action="{{ route('password.update') }}" class="card max-w-xl space-y-5 p-6 sm:p-8">
        @csrf
        @method('PUT')
        <x-field name="current_password" :label="__('Current password')" type="password" required autocomplete="current-password" />
        <x-field name="password" :label="__('New password')" type="password" required minlength="8" autocomplete="new-password" :hint="__('At least 8 characters, with letters and numbers.')" />
        <x-field name="password_confirmation" :label="__('New password (again)')" type="password" required autocomplete="new-password" />
        <x-form-actions :cancel="route('summary')" />
    </form>
</x-layout>
