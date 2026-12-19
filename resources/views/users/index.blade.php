<x-layout :title="__('Users')">
    <x-slot:actions><a href="{{ route('users.create') }}" class="btn btn-sm btn-lamp"><x-icon name="plus" class="size-4.5" />{{ __('Add user') }}</a></x-slot:actions>
    @if ($users->isEmpty())<div class="card"><x-empty icon="users">{{ __('No staff yet.') }}</x-empty></div>@endif
    <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($users as $user)
            <li @class(['card p-5', 'opacity-60' => ! $user->is_active])>
                <div class="flex items-center gap-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-canvas font-display text-lg">{{ mb_substr($user->name, 0, 1) }}</span>
                    <div class="min-w-0"><p class="truncate font-semibold">{{ $user->name }}</p><p class="truncate text-sm text-mute">{{ $user->email }}</p></div>
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <span class="badge">{{ $user->role->label() }}</span>
                    <span @class(['badge', 'badge-green' => $user->is_active])>{{ $user->is_active ? __('Active') : __('Inactive') }}</span>
                    <div class="-mr-2 ml-auto flex">
                        <a class="btn-icon" href="{{ route('logs.index', ['user' => $user->id]) }}" aria-label="{{ $user->name }}: {{ __('logs') }}" title="{{ __('Logs') }}"><x-icon name="logs" class="size-4.5" /></a>
                        @if (auth()->user()->isAdmin())
                            <a class="btn-icon" href="{{ route('users.edit', $user) }}" aria-label="{{ __('Edit') }}: {{ $user->name }}" title="{{ __('Edit') }}"><x-icon name="edit" class="size-4.5" /></a>
                        @endif
                        @unless ($user->is(auth()->user()))
                            <button type="button" class="btn-icon hover:text-alert" aria-label="{{ __('Delete') }}: {{ $user->name }}" title="{{ __('Delete') }}" data-delete="{{ route('users.destroy', $user) }}" data-name="{{ $user->name }}" data-note="{{ __('They can no longer sign in. Their entries stay.') }}"><x-icon name="trash" class="size-4.5" /></button>
                        @endunless
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
</x-layout>
