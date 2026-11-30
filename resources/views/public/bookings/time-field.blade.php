<div class="bc-field bc-time" data-time-field>
    <label for="{{ $field }}" id="{{ $field }}_label">{{ __($label) }}</label>
    <input id="{{ $field }}" name="{{ $field }}" type="time" step="60" value="{{ is_string($value) ? $value : '' }}" required
           @error($field) aria-invalid="true" aria-describedby="{{ $field }}_error" @enderror>

    <div data-time-picker hidden>
        <button class="bc-time__trigger" id="{{ $field }}_trigger" type="button" data-time-trigger
                aria-labelledby="{{ $field }}_label {{ $field }}_display" aria-controls="{{ $field }}_picker" aria-expanded="false"
                aria-describedby="booking-availability{{ $errors->has($field) ? ' '.$field.'_error' : '' }}"
                @error($field) aria-invalid="true" @enderror>
            <bdi id="{{ $field }}_display" dir="ltr" data-time-display>--:--</bdi>
            <span aria-hidden="true">@include('public.spaces.partials.icon', ['name' => 'clock'])</span>
        </button>

        <div class="bc-time__panel" id="{{ $field }}_picker" data-time-panel hidden>
            <div class="bc-time__columns" dir="ltr">
                @foreach (['hour' => [23, 'Hour'], 'minute' => [59, 'Minute']] as $part => [$last, $unit])
                    <fieldset class="bc-time__unit" data-time-unit="{{ $part }}">
                        <legend>{{ __($unit) }}</legend>
                        <div class="bc-time__choices">
                            @for ($number = 0; $number <= $last; $number++)
                                @php($formatted = sprintf('%02d', $number))
                                <label>
                                    <input class="bc-sr" type="radio" name="{{ $field }}_{{ $part }}" form="bc-time-controls" value="{{ $formatted }}" @checked($number === 0)>
                                    <span>{{ $formatted }}</span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                @endforeach
            </div>
            <button class="bc-time__apply" type="button" data-time-apply>{{ __('Apply') }}</button>
        </div>
    </div>

    @error($field) <p id="{{ $field }}_error" class="bc-field-error" role="alert">{{ $message }}</p> @enderror
</div>
