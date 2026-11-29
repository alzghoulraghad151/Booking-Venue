<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venue extends Model
{
    use SoftDeletes;

    public const IMAGE_LIMIT = 3;

    public static function addressOptions(): array
    {
        return static::withTrashed()->where('address', '<>', '')
            ->distinct()->orderBy('address')->pluck('address')->all();
    }

    protected $fillable = ['name', 'description', 'address', 'street_address', 'latitude', 'longitude'];

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(VenueImage::class);
    }

    public function spaces(): HasMany
{
    return $this->hasMany(Space::class);
}

  public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    protected function casts(): array
    {
        return [
            'is_active_by_owner' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

}


