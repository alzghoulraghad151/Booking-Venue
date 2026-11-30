<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Review;
use App\Models\Space;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicSpaceDetailsController extends Controller
{
    public function show(Space $space): View
    {
        $space->load('venue');
        $venue = $space->venue;

        abort_unless(
            ($space->status === 'active' || ($space->status === 'inactive' && $space->catalog_preview))
                && $venue?->status === 'approved'
                && $venue->is_active_by_owner,
            404
        );

        $images = $space->images()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get(['id', 'image_url']);

        $layouts = $space->spaceLayouts()
            ->with('eventTypes:id,name')
            ->orderByDesc('capacity')
            ->orderBy('id')
            ->get();

        $eventTypes = $layouts->flatMap(fn ($layout) => $layout->eventTypes)
            ->unique('id')
            ->sortBy('name')
            ->values();
        $eventTypeIds = $eventTypes->pluck('id');

        // Packages belong to the owner; a package applies to this space when one of
        // its items points at the space. Items without a space are included services.
        $packages = Package::query()
            ->with('items')
            ->where('is_active', true)
            ->where('owner_id', $venue->owner_id)
            ->whereHas('items', fn ($items) => $items->where('space_id', $space->getKey()))
            ->withWhereHas('eventTypes', fn ($types) => $types->whereIn('event_types.id', $eventTypeIds))
            ->orderBy('price')
            ->orderBy('id')
            ->get();

        // A review belongs to a booking; it is about this space when the booking
        // has a detail line for it. Only completed + paid bookings can be reviewed.
        $reviews = Review::query()
            ->with([
                'booking.customer:id,name',
                'booking.details' => fn ($details) => $details
                    ->where('space_id', $space->getKey())
                    ->with('eventType:id,name'),
            ])
            ->whereHas('booking.details', fn ($details) => $details->where('space_id', $space->getKey()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'booking_id', 'rating', 'comment', 'created_at']);

        $otherSpaces = $venue->spaces()
            ->whereKeyNot($space->getKey())
            ->visibleInCatalog()
            ->with([
                'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
                'spaceLayouts:id,space_id,capacity',
            ])
            ->orderBy('id')
            ->get();

        $otherRatings = $this->ratingsFor($otherSpaces->modelKeys());

        return view('public.spaces.show-navy', compact(
            'space', 'venue', 'images', 'layouts', 'packages',
            'reviews', 'eventTypes', 'otherSpaces', 'otherRatings'
        ));
    }

    /**
     * Average rating and review count per space, in one query.
     *
     * @param  array<int, int>  $spaceIds
     * @return Collection<int, object{avg_rating: float, review_count: int}>
     */
    private function ratingsFor(array $spaceIds): Collection
    {
        if ($spaceIds === []) {
            return collect();
        }

        // DISTINCT so a booking with several lines for the same space counts once.
        $perSpace = DB::table('reviews')
            ->join('booking_details', 'booking_details.booking_id', '=', 'reviews.booking_id')
            ->whereIn('booking_details.space_id', $spaceIds)
            ->distinct()
            ->select('reviews.id', 'reviews.rating', 'booking_details.space_id');

        return DB::query()
            ->fromSub($perSpace, 'space_reviews')
            ->groupBy('space_id')
            ->selectRaw('space_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count')
            ->get()
            ->keyBy('space_id');
    }
}
