<x-layout :title="__('Categories')">
    <p class="mb-5 max-w-2xl text-sm text-mute">{{ __('Categories are never deleted. A deactivated category cannot be picked for new entries but stays on old ones.') }}</p>
    <div class="grid items-start gap-4 md:grid-cols-2">
        @foreach ($groups as $key => $label)
            <section class="card p-5 sm:p-6">
                <h2 class="h2 mb-3 flex items-center gap-3"><span class="tile"><x-icon :name="App\Enums\Section::tryFrom($key)?->icon() ?? 'sofa'" /></span>{{ $label }}</h2>
                <ul class="space-y-1.5">
                    @foreach ($categories[$key] ?? [] as $category)
                        <li class="flex items-center gap-1.5">
                            <form method="post" action="{{ route('categories.update', $category) }}" class="flex min-w-0 flex-1 items-center gap-1">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="is_active" value="{{ (int) $category->is_active }}">
                                <input name="name" value="{{ $category->name }}" required maxlength="100" aria-label="{{ __('Category name') }}" @class(['input min-h-11 min-w-0', 'text-mute line-through' => ! $category->is_active])>
                                <button class="btn-icon" aria-label="{{ $category->name }}: {{ __('save name') }}" title="{{ __('Save name') }}"><x-icon name="check" class="size-4.5" /></button>
                            </form>
                            <form method="post" action="{{ route('categories.update', $category) }}" class="flex">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $category->name }}">
                                <input type="hidden" name="is_active" value="{{ (int) ! $category->is_active }}">
                                <button role="switch" aria-checked="{{ $category->is_active ? 'true' : 'false' }}" aria-label="{{ __(':name active', ['name' => $category->name]) }}" title="{{ $category->is_active ? __('Deactivate') : __('Activate') }}" class="flex h-11 items-center px-1">
                                    <span @class(['flex h-6 w-10 items-center rounded-full p-0.5 transition', 'justify-end bg-income' => $category->is_active, 'bg-ink/20' => ! $category->is_active])><span class="size-5 rounded-full bg-white"></span></span>
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <form method="post" action="{{ route('categories.store') }}" class="mt-4 flex gap-2">
                    @csrf
                    <input type="hidden" name="section" value="{{ $key }}">
                    <input class="input min-h-11 min-w-0 border-line bg-white" name="name" required maxlength="100" placeholder="{{ __('New category') }}" aria-label="{{ __('New category for :group', ['group' => $label]) }}">
                    <button class="btn btn-primary"><x-icon name="plus" class="size-4" />{{ __('Add') }}</button>
                </form>
            </section>
        @endforeach
    </div>
</x-layout>
