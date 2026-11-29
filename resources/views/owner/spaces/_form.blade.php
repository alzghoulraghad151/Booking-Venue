@if ($errors->any())
    <ul role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<form class="admin-edit-form owner-editor space-editor" action="{{ $editing ? route('owner.spaces.update', $space) : route('owner.spaces.store') }}"
      method="POST" enctype="multipart/form-data"
      @if ($editing) onsubmit="return event.submitter?.name !== 'remove_images[]' || confirm(window.conveneTranslate('Delete this image?'))" @endif>
    @csrf
    @if ($editing)
        @method('PUT')
    @else
        <div class="space-editor-wide">
            <label for="venue_id">{{ __('Venue') }}</label>
            <select id="venue_id" name="venue_id" required>
                @foreach ($venues as $venue)
                    <option value="{{ $venue->id }}" @selected((string) old('venue_id') === (string) $venue->id)>{{ $venue->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="space-editor-wide">
        <label for="name">{{ __('Name') }}</label>
        <input id="name" name="name" value="{{ old('name', $space?->name ?? '') }}" required maxlength="255">
    </div>

    <div class="space-editor-wide">
        <label for="description">{{ __('Description') }}</label>
        <textarea id="description" name="description" rows="2" maxlength="5000">{{ old('description', $space?->description ?? '') }}</textarea>
    </div>

    <div>
        <label for="capacity">{{ __('Capacity') }}</label>
        <input id="capacity" type="number" name="capacity" value="{{ old('capacity', $space?->capacity ?? 1) }}" min="1" max="100000" required>
    </div>

    <div>
        <label for="hourly_rate">{{ __('Hourly rate') }}</label>
        <input id="hourly_rate" type="number" name="hourly_rate" value="{{ old('hourly_rate', $space?->hourly_rate ?? '') }}" min="0" max="10000000" step="1" required>
    </div>

    <div>
        <label for="status">{{ __('Status') }}</label>
        <select id="status" name="status" required>
            @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'maintenance' => 'Maintenance'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $space?->status ?? 'active') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>

    @if ($editing && $space->images->isNotEmpty())
        <fieldset class="owner-space-images">
            <legend>{{ __('Current images') }}</legend>
            @foreach ($space->images as $image)
                <figure class="owner-space-image">
                    <img src="{{ $image->image_url }}" alt="{{ $space->name }}" loading="lazy">
                    @if ($space->images->count() > 1)
                        <button class="owner-space-image__delete" type="submit" name="remove_images[]" value="{{ $image->id }}"
                                data-delete-message="Delete this image from the space?" data-delete-action="Delete image"
                                aria-label="{{ __('Delete image') }}" title="{{ __('Delete image') }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" /></svg>
                        </button>
                    @else
                        <button class="owner-space-image__delete owner-space-image__delete--disabled" type="button" disabled aria-label="{{ __('The last image cannot be deleted') }}" title="At least one image must remain">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" /></svg>
                        </button>
                    @endif
                    @if ($image->is_primary)
                        <figcaption>{{ __('Primary') }}</figcaption>
                    @endif
                </figure>
            @endforeach
            <p class="owner-space-images__hint">{{ __('At least one image must remain.') }}</p>
        </fieldset>
    @endif

    <div class="space-editor-wide">
        <label for="images">{{ __($editing ? 'Add images' : 'Images') }}</label>
        <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" aria-describedby="space-images-hint" multiple @required(! $editing)>
        <p id="space-images-hint">{{ __('Keep 1 to 3 images per space. JPEG, PNG, or WebP, up to 5 MB each.') }}</p>
    </div>

    @if ($editing)
        <x-admin.edit-actions :back-url="route('owner.spaces.index')" back-label="{{ __('Back to My Spaces') }}" save-label="{{ __('Save space') }}" />
    @else
        <x-admin.edit-actions :back-url="route('owner.spaces.index')" save-label="{{ __('Add space') }}" />
    @endif
</form>
