<fieldset @if ($spaces->isNotEmpty()) aria-describedby="space_ids_hint" @endif>
    <legend>{{ __('Eligible Spaces') }}</legend>

    @if ($spaces->isEmpty())
        <p>{{ __('No spaces available. Add a space first.') }}</p>
    @else
        <p id="space_ids_hint" class="package-field-hint">
            {{ __('Select at least one space to make this package bookable.') }}
        </p>
        <div class="package-space-options">
            @foreach ($spaces as $space)
                <label class="package-choice package-space-option">
                    <input type="checkbox" name="space_ids[]" value="{{ $space->id }}"
                           @checked(in_array($space->id, $checkedSpaces))>
                    <span>{{ $space->name }}</span>
                </label>
            @endforeach
        </div>
    @endif

    @error('space_ids')
        <p role="alert">{{ $message }}</p>
    @enderror
</fieldset>
