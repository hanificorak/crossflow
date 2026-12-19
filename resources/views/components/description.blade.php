@props(['value' => null])
<div>
    <label class="label" for="description">{{ __('Description') }} <span class="font-normal text-mute">{{ __('(optional)') }}</span></label>
    <textarea id="description" name="description" rows="3" maxlength="2000" class="input">{{ old('description', $value) }}</textarea>
</div>
