<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicBookingDetailsRequest;
use App\Models\Booking;
use App\Models\Space;
use App\Services\AvailabilityService;
use App\Services\BookingPriceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function availability(Request $request, Space $space, AvailabilityService $availability): JsonResponse
    {
        abort_unless($space->isBookable(), 404);
        $date = $request->validate(['date' => 'required|date_format:Y-m-d'])['date'];
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, PublicBookingDetailsRequest::TIMEZONE);

        return response()->json(['booked' => $availability->bookedMinutes($space->getKey(), $day)])
            ->header('Cache-Control', 'no-store');
    }

  
    public function create(PublicBookingDetailsRequest $request, Space $space): View
    {
        $selection = $request->resolved();
        $space = $selection['space']->loadMissing(['venue.images', 'images']);

    
        $imageUrl = $space->images
            ->sortBy([['is_primary', 'desc'], ['id', 'asc']])
            ->concat($space->venue?->images->sortBy([['is_primary', 'desc'], ['id', 'asc']]) ?? [])
            ->map(fn ($image) => $this->resolveImageUrl($image->image_url))
            ->first(fn ($url) => $url !== null);

        return view('public.bookings.create', [
            'space' => $space,
            'venue' => $space->venue,
            'eventType' => $selection['eventType'],
            'layout' => $selection['layout'],
            'package' => $selection['package'],
            'imageUrl' => $imageUrl,
            'bookingPrefill' => $request->safe()->only(['date', 'start_time', 'end_time']),
            'minDate' => CarbonImmutable::now(PublicBookingDetailsRequest::TIMEZONE)->toDateString(),
        ]);
    }

    public function store(
        PublicBookingDetailsRequest $request,
        Space $space,
        BookingPriceCalculator $calculator,
        AvailabilityService $availability,
    ): RedirectResponse
    {
        $selection = $request->resolved();
        $space = $selection['space'];
        $layout = $selection['layout'];
        $eventType = $selection['eventType'];
        $package = $selection['package'];
        $guestCount = $selection['guestCount'];

      
        $start = $selection['start']->setTimezone('UTC');
        $end = $selection['end']->setTimezone('UTC');

     
        $price = $calculator->calculate($space, $package, $start, $end);

        DB::transaction(function () use ($request, $space, $layout, $eventType, $package, $guestCount, $start, $end, $price, $availability): void {
            Space::query()->lockForUpdate()->findOrFail($space->getKey());

            if ($availability->hasConfirmedOverlap($space->getKey(), $start, $end)) {
                throw ValidationException::withMessages([
                    'start_time' => __('This space is already booked during that time. Choose a different time.'),
                ])->redirectTo(route('bookings.create', ['space' => $space] + $request->safe()->only([
                    'event_type_id', 'space_layout_id', 'package_id',
                ])));
            }

            $booking = Booking::query()->create([
                'customer_id' => $request->user()->getKey(),
                'venue_id' => $space->venue_id,
                'status' => 'pending',
            ]);

            $booking->details()->create([
                'space_id' => $space->getKey(),
                'space_layout_id' => $layout->getKey(),
                'event_type_id' => $eventType->getKey(),
                'package_id' => $package?->getKey(),
                'start_at' => $start,
                'end_at' => $end,
                'guest_count' => $guestCount,
                'pricing_type' => $price['pricing_type'],
                'unit_price' => $price['unit_price'],
                'total_price' => $price['total'],
                'commission_rate' => $price['commission_rate'],
                'commission_amount' => $price['commission_amount'],
            ]);
        }, 3);

        return redirect()->route('my-bookings.index')
            ->with('success', __('Your booking request was sent. The venue owner will review it.'));
    }

   
    
    private function resolveImageUrl(?string $value): ?string
    {
        $path = trim((string) $value);
        if ($path === '') {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', $path)) {
            return $path;
        }
        $path = ltrim($path, '/');
        $relative = str_starts_with($path, 'storage/') ? substr($path, 8) : $path;

        if (Storage::disk('public')->exists($relative)) {
            return asset('storage/'.$relative);
        }
        return is_file(public_path($path)) ? asset($path) : null;
    }
}
