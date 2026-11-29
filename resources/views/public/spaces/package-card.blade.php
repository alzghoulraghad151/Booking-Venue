<article class="package-option" data-event-type-ids="{{ implode(' ', $package->eventTypes->modelKeys()) }}" hidden>
    <label class="package-option__preview" for="package-choice-{{ $package->id }}">
        <span class="package-option__title">{{ $package->name }}</span>
        <span class="package-option__description">{{ $package->description }}</span>
        <span class="package-option__facts">
            <strong>{{ number_format((float) $package->price, 2) }} {{ __('JOD') }}</strong>
            <span>{{ $package->min_guests }}–{{ $package->max_guests }} {{ __('guests') }}</span>
        </span>
        <span class="package-option__services">
            @foreach ($package->items->whereNull('space_id')->take(2) as $service)
                <span>{{ $service->name }}</span>
            @endforeach
            @if ($package->items->whereNull('space_id')->count() > 2)
                <span aria-label="{{ __('More included services') }}">&hellip;</span>
            @endif
        </span>
    </label>
    <label class="package-option__choice">
        <input id="package-choice-{{ $package->id }}" type="radio" name="package_choice" value="{{ $package->id }}"
               @checked((string) old('package_id') === (string) $package->id) disabled>
        {{ __('Select package') }}
        <span class="package-option__sr-only">{{ $package->name }}</span>
    </label>

    <button type="button" class="package-option__details" data-package-open aria-haspopup="dialog">{{ __('View details') }}</button>

    <dialog class="site-dialog package-details-dialog" aria-labelledby="package-title-{{ $package->id }}">
        <header class="site-dialog__header">
            <h3 id="package-title-{{ $package->id }}">{{ $package->name }}</h3>
            <button type="button" class="site-dialog__close" aria-label="{{ __('Close package details') }}" data-package-close autofocus>×</button>
        </header>
        <div class="site-dialog__body">
            @if (filled($package->description))
                <p class="package-details-dialog__description">{{ $package->description }}</p>
            @endif
            <p>{{ number_format((float) $package->price, 2) }} JOD · {{ $package->min_guests }}–{{ $package->max_guests }} {{ __('guests') }}</p>
            <h4>{{ __('Included Services') }}</h4>
            <ul>
                @forelse ($package->items->whereNull('space_id') as $service)
                    <li>
                        <strong>{{ $service->name }}</strong>
                        @if (filled($service->description))
                            <p class="package-details-dialog__description">{{ $service->description }}</p>
                        @endif
                    </li>
                @empty
                    <li>{{ __('No additional services listed.') }}</li>
                @endforelse
            </ul>
        </div>
    </dialog>
</article>
