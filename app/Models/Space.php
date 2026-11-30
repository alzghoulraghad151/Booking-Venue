<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Space extends Model
{
    /** Maximum photos per space (owner form + public gallery of 1 large + 4 small). */
    public const IMAGE_LIMIT = 5;

    protected $fillable = [
        'name',
        'description',
        'capacity',
        'hourly_rate',
        'status',
    ];

    protected function casts(): array
    {
        return ['catalog_preview' => 'boolean'];
    }

    public function isBookable(): bool
    {
        return $this->status === 'active'
            && ! $this->catalog_preview
            && $this->venue?->status === 'approved'
            && $this->venue->is_active_by_owner;
    }

    public function scopeVisibleInCatalog(Builder $query): Builder
    {
        return $query->where(fn (Builder $visible) => $visible
            ->where('spaces.status', 'active')
            ->orWhere(fn (Builder $preview) => $preview
                ->where('spaces.status', 'inactive')
                ->where('spaces.catalog_preview', true)));
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(SpaceImage::class);
    }

    public function spaceLayouts(): HasMany
    {
        return $this->hasMany(SpaceLayout::class);
    }

    public function bookingDetails(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

}
