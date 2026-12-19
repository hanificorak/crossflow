@use('App\Support\Format')
<x-layout :title="__('Logs')" show-month>
    <form method="get" data-auto-submit class="mb-5 grid grid-cols-2 gap-2 sm:max-w-lg">
        <select class="input bg-white" name="user" aria-label="{{ __('User') }}">
            <option value="">{{ __('All users') }}</option>
            @foreach ($users as $user)<option value="{{ $user->id }}" @selected($userId === $user->id)>{{ $user->name }}</option>@endforeach
        </select>
        <select class="input bg-white" name="action" aria-label="{{ __('Action') }}">
            <option value="">{{ __('All actions') }}</option>
            @foreach (App\Models\ActivityLog::ACTIONS as $key => $label)<option value="{{ $key }}" @selected($action === $key)>{{ __($label) }}</option>@endforeach
        </select>
    </form>

    @forelse ($logs->groupBy(fn ($log) => Format::day($log->created_at)) as $day => $items)
        <h2 class="h2 mt-7 mb-3 first-of-type:mt-0">{{ $day }}</h2>
        <ul class="card overflow-hidden">
            @foreach ($items as $log)
                <li class="flex gap-4 border-b border-line px-4 py-4 last:border-b-0 sm:px-6">
                    <span @class(['tile', 'bg-income/10 text-[#0c6750]' => in_array($log->action, ['created', 'paid']), 'bg-lamp/30 text-[#6d4600]' => in_array($log->action, ['updated', 'stock', 'unpaid']), 'bg-alert/10 text-alert' => in_array($log->action, ['deleted', 'delete_denied', 'login_failed'])])><x-icon :name="$log->icon()" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-baseline justify-between gap-x-3"><span class="font-semibold">{{ $log->actionLabel() }}</span><span class="text-xs text-mute tabular-nums">{{ $log->created_at->format('H:i:s') }}</span></p>
                        <p class="text-sm break-words">{{ $log->description }} @if ($log->subject_id)<span class="text-xs text-mute">#{{ $log->subject_id }}</span>@endif</p>
                        @if ($log->changes)
                            <ul class="mt-2 flex flex-wrap gap-1.5 text-xs">
                                @foreach ($log->changes as $field => [$old, $new])
                                    <li class="max-w-full rounded-xl bg-canvas px-2.5 py-1 break-words"><span class="text-mute">{{ $field }}</span>
                                        @if ($log->action === 'created') {{ $new }}
                                        @elseif ($log->action === 'deleted') {{ $old }}
                                        @else <span class="text-mute line-through">{{ $old ?? __('empty') }}</span> → <span class="font-semibold">{{ $new ?? __('empty') }}</span>
                                        @endif</li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="mt-2 text-xs text-mute">{{ $log->user_name ?? __('System') }} · {{ $log->ip_address }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @empty
        <div class="card"><x-empty icon="logs">{{ __('No logs for :month.', ['month' => $month->label()]) }}</x-empty></div>
    @endforelse
    <div class="mt-5">{{ $logs->links() }}</div>
</x-layout>
