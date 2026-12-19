@props(['categories', 'value' => null, 'optional' => false])
@php $selected = (string) old('category_id', $value); @endphp
<fieldset>
    <legend class="label">{{ __('Category') }}</legend>
    <div class="flex flex-wrap gap-2">
        @if ($optional)
            <label class="chip"><input type="radio" name="category_id" value="" class="sr-only" @checked($selected === '')>{{ __('None') }}</label>
        @endif
        @foreach ($categories as $category)
            <label class="chip"><input type="radio" name="category_id" value="{{ $category->id }}" class="sr-only" @required(! $optional) @checked($selected === (string) $category->id)>{{ $category->name }}</label>
        @endforeach
    </div>
</fieldset>
