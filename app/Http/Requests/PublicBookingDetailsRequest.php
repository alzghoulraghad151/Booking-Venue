<?php

namespace App\Http\Requests;

use App\Models\EventType;
use App\Models\Package;
use App\Models\Space;
use App\Models\SpaceLayout;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;

/**
 * Used by BOTH bookings.create (GET) and bookings.store (POST).
 *
 * GET : validates what the space details page sent
 *       (event_type_id, space_layout_id, package_id). The guest count is NOT sent:
 *       it is taken from the capacity of the selected space layout.
 * POST: validates the same fields again + date, start_time, end_time.
 */
class PublicBookingDetailsRequest extends FormRequest
{
    public const TIMEZONE = 'Asia/Amman';

    private const SELECTION_FIELDS = ['event_type_id', 'space_layout_id', 'package_id'];

    /** @var array{space: Space, layout: SpaceLayout, eventType: EventType, package: ?Package, guestCount: int, start: ?CarbonImmutable, end: ?CarbonImmutable}|null */
    private ?array $resolved = null;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->role === 'organizer' && $user->status === 'active';
    }

    protected function prepareForValidation(): void
    {
        /** @var Space|null $space */
        $space = $this->route('space');
        $venue = $space?->venue; // null when the venue is soft-deleted

        abort_unless(
            $space
            && $venue
            && $venue->status === 'approved'
            && $venue->is_active_by_owner
            && $space->status === 'active'
            && ! $space->catalog_preview,
            404
        );
    }

    public function rules(): array
    {
        $isStore = $this->isMethod('POST');

        return [
            'event_type_id' => ['required', 'integer', 'exists:event_types,id'],
            'space_layout_id' => ['required', 'integer'],
            'package_id' => ['nullable', 'integer'],

            'date' => [$isStore ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'start_time' => [$isStore ? 'required' : 'nullable', 'date_format:H:i'],
            'end_time' => [$isStore ? 'required' : 'nullable', 'date_format:H:i'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Basic rules failed: do not run the business rules on bad input.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->resolveSelection($validator);
        });
    }

    /**
     * The validated objects (call only after validation passed).
     *
     * @return array{space: Space, layout: SpaceLayout, eventType: EventType, package: ?Package, guestCount: int, start: ?CarbonImmutable, end: ?CarbonImmutable}
     */
    public function resolved(): array
    {
        return $this->resolved
            ?? throw new \LogicException('The booking selection has not been resolved yet.');
    }

    private function resolveSelection(Validator $validator): void
    {
        $errors = $validator->errors();

        /** @var Space $space */
        $space = $this->route('space');
        $space->loadMissing('venue');

        $eventTypeId = $this->integer('event_type_id');
        $guests = 0; // taken from the layout capacity below

        $eventType = EventType::query()->find($eventTypeId);

        // Layout must belong to THIS space and support the event type.
        $layout = SpaceLayout::query()
            ->where('space_id', $space->getKey())
            ->find($this->integer('space_layout_id'));

        if (! $layout) {
            $errors->add('space_layout_id', __('The selected layout does not belong to this space.'));
        } else {
            if (! $layout->eventTypes()->whereKey($eventTypeId)->exists()) {
                $errors->add('space_layout_id', __('The selected layout does not support this event type.'));
            }

            // The guest count of the booking = the capacity of the selected layout.
            $guests = (int) $layout->capacity;

            if ($guests > $space->capacity) {
                $errors->add('space_layout_id', __('The capacity of the selected layout (:guests) exceeds the capacity of this space (:capacity).', ['guests' => $guests, 'capacity' => $space->capacity]));
            }
        }

        // Package is optional.
        $package = null;

        if ($this->filled('package_id')) {
            $package = Package::query()->find($this->integer('package_id'));

            if (! $package
                || ! $package->is_active
                || ! $package->items()->where('space_id', $space->getKey())->exists()
                || (int) $package->owner_id !== (int) $space->venue->owner_id) {
                $errors->add('package_id', __('The selected package is not available for this space.'));
                $package = null;
            } elseif (! $package->eventTypes()->whereKey($eventTypeId)->exists()) {
                $errors->add('package_id', __("The package ':package' does not support this event type.", ['package' => $package->name]));
            } elseif ($layout && ($guests < $package->min_guests || $guests > $package->max_guests)) {
                $errors->add('package_id', __("The package ':package' accepts :min to :max guests, but the selected layout holds :guests.", ['package' => $package->name, 'min' => $package->min_guests, 'max' => $package->max_guests, 'guests' => $guests]));
            }
        }

        // Date and time (store only). Entered in Asia/Amman, same timezone the owner calendar uses.
        $start = null;
        $end = null;

        if ($this->isMethod('POST')) {
            try {
                $start = CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i',
                    $this->input('date').' '.$this->input('start_time'),
                    self::TIMEZONE
                );
                $end = CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i',
                    $this->input('date').' '.$this->input('end_time'),
                    self::TIMEZONE
                );
            } catch (\Throwable) {
                $start = $end = false;
            }

            if ($start === false || $end === false) {
                $errors->add('date', __('The booking date or time is invalid.'));
            } else {
                if ($start->lessThanOrEqualTo(CarbonImmutable::now(self::TIMEZONE))) {
                    $errors->add('start_time', __('The booking must start in the future.'));
                }

                if ($end->lessThanOrEqualTo($start)) {
                    $errors->add('end_time', __('The end time must be after the start time.'));
                } elseif ($end->getTimestamp() - $start->getTimestamp() < 3600) {
                    // Minimum booking is 1 hour (a package already includes 1 hour of the space).
                    $errors->add('end_time', __('The minimum booking duration is 1 hour.'));
                }
            }
        }

        if ($errors->isNotEmpty()) {
            return;
        }

        $this->resolved = [
            'space' => $space,
            'layout' => $layout,
            'eventType' => $eventType,
            'package' => $package,
            'guestCount' => $guests,
            'start' => $start ?: null,
            'end' => $end ?: null,
        ];
    }

    protected function getRedirectUrl(): string
    {
        $space = $this->route('space');

        // Failed POST: back to the confirmation page with the same selection.
        if ($this->isMethod('POST')) {
            return route('bookings.create', ['space' => $space] + $this->only(self::SELECTION_FIELDS));
        }

        // Failed GET: the selection itself is invalid, send the user back to the space page.
        return Route::has('spaces.show')
            ? route('spaces.show', $space)
            : url()->previous();
    }
}
