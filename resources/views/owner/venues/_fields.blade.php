<div>
    <label for="name">{{ __('Venue name') }}</label>
    <input id="name" name="name" value="{{ old('name', $venue?->name) }}" maxlength="255" required>
    @error('name') <p role="alert">{{ $message }}</p> @enderror
</div>
<div>
    <label for="address">{{ __('Address') }}</label>
    <select id="address" name="address" required>
        <option value="">{{ __('Select a city') }}</option>
        @foreach ($addresses as $address)
            <option value="{{ $address }}" @selected(old('address', $venue?->address) === $address)>{{ __($address) }}</option>
        @endforeach
    </select>
    @error('address') <p role="alert">{{ $message }}</p> @enderror
</div>
{{-- Location shown on the public space pages (map + "Open in Google Maps" + directions).
     Without a pin, guests see an approximate area built from the street and city.
     venue-location.js adds the paste / current-location helpers and the live preview. --}}
<fieldset class="venue-form-wide venue-location" data-venue-location>
    <legend>{{ __('Location on the map') }}</legend>
    <p class="venue-location__hint">{{ __('Guests see this on your space pages. Without a map pin they only see an approximate area from the street and city.') }}</p>

    <div class="venue-location__street">
        <label for="street_address">{{ __('Street / area (optional)') }}</label>
        <input id="street_address" name="street_address" value="{{ old('street_address', $venue?->street_address) }}" maxlength="255" placeholder="{{ __('e.g. Shmeisani, Abdul Hameed Sharaf St.') }}" @error('street_address') aria-invalid="true" @enderror>
        @error('street_address') <p role="alert">{{ $message }}</p> @enderror
    </div>

    <div class="venue-location__finder" data-location-finder hidden>
        <label for="venue-location-paste">{{ __('Paste a Google Maps link or coordinates') }}</label>
        <div class="venue-location__paste">
            <input id="venue-location-paste" type="text" inputmode="url" autocomplete="off" placeholder="{{ __('https://www.google.com/maps/place/…  or  31.9686, 35.9010') }}" data-location-paste>
            <button class="admin-button admin-button--outline" type="button" data-location-apply>{{ __('Set pin') }}</button>
        </div>
        <div class="venue-location__tools">
            <button class="admin-button admin-button--outline" type="button" data-location-here>{{ __('Use my current location') }}</button>
            <button class="admin-button admin-button--outline" type="button" data-location-clear>{{ __('Remove pin') }}</button>
        </div>
    </div>

    <div class="venue-location__coords">
        <div>
            <label for="latitude">{{ __('Latitude') }}</label>
            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" inputmode="decimal" value="{{ old('latitude', $venue?->latitude) }}" placeholder="31.9686" @error('latitude') aria-invalid="true" @enderror>
            @error('latitude') <p role="alert">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="longitude">{{ __('Longitude') }}</label>
            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" inputmode="decimal" value="{{ old('longitude', $venue?->longitude) }}" placeholder="35.9010" @error('longitude') aria-invalid="true" @enderror>
            @error('longitude') <p role="alert">{{ $message }}</p> @enderror
        </div>
    </div>
    <p class="venue-location__how">{{ __('In Google Maps, right-click your venue and click the numbers at the top of the menu to copy them, then paste them here.') }}</p>

    <div class="venue-location__preview" data-location-preview hidden>
        <iframe title="{{ __('Map preview of the venue location') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" data-location-map></iframe>
        <p role="status" data-location-status></p>
    </div>
</fieldset>
<div class="venue-form-wide">
    <label for="description">{{ __('Description') }}</label>
    <textarea id="description" name="description" rows="3" maxlength="5000">{{ old('description', $venue?->description) }}</textarea>
    @error('description') <p role="alert">{{ $message }}</p> @enderror
</div>
<fieldset class="venue-form-wide venue-photo-editor" data-venue-photos>
    <legend>{{ __('Venue photos') }}</legend>
    <p class="venue-photo-hint">{{ __('Select a photo to make it primary. Keep 1–3 photos (JPEG, PNG or WebP, up to 2 MB each).') }}</p>
    <div data-photo-cards class="venue-photo-grid">
        @foreach ($venue?->images ?? [] as $image)
            <figure data-saved-photo="{{ $image->id }}">
                <label class="venue-photo-choice">
                    <input type="radio" name="primary_image" value="saved:{{ $image->id }}"
                           aria-label="Make venue photo {{ $loop->iteration }} primary" @checked($loop->first)>
                    <img src="{{ $image->image_url }}" alt="Venue photo {{ $loop->iteration }}">
                    <span class="venue-photo-badge" aria-hidden="true">
                        <span>{{ __('Make primary') }}</span><span>{{ __('✓ Primary') }}</span>
                    </span>
                </label>
            </figure>
        @endforeach
    </div>
    <label for="venue-photos">{{ __('Add photos') }}</label>
    <input id="venue-photos" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp">
    <p data-photo-status role="status" hidden></p>
    @foreach (['images', 'images.*', 'primary_image', 'removed_images.*'] as $field)
        @error($field) <p role="alert">{{ $message }}</p> @enderror
    @endforeach
</fieldset>
