<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Venue extends Model
{
    use SoftDeletes;

    public const IMAGE_LIMIT = 3;

    public static function addressOptions(): array
    {
        return static::withTrashed()->where('address', '<>', '')
            ->distinct()->orderBy('address')->pluck('address')->all();
    }

    public static function canonicalCity(string $city): string
    {
        $city = trim($city);
        $normalize = fn (string $name): string => strtr(
            preg_replace('/\p{Mn}/u', '', $name) ?? $name,
            ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا']
        );

        $normalizedCity = $normalize($city);
        foreach (trans('catalog.cityAr', [], 'ar') as $english => $arabic) {
            if ($normalizedCity === $normalize($arabic)) {
                return Str::title($english);
            }
        }

        return $city;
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


