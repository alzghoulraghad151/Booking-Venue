<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpaceLayout extends Model
{
    /** Layout types the owner picks from; each has its own icon on the public pages. */
    public const TYPES = [
        'theatre' => 'Theatre',
        'banquet' => 'Banquet',
        'boardroom' => 'Boardroom',
        'classroom' => 'Classroom',
        'u-shape' => 'U-shape',
        'cabaret' => 'Cabaret',
        'standing' => 'Standing / Reception',
        'other' => 'Other',
    ];

    /** The type whose name the owner writes themself. */
    public const CUSTOM_TYPE = 'other';

    protected $fillable = ['space_id', 'name', 'type', 'capacity'];

    /** Icon partial name (public/spaces/partials/icon) for a layout type. */
    public static function iconFor(?string $type): string
    {
        return match ($type) {
            'theatre', 'banquet', 'boardroom', 'classroom', 'cabaret', 'standing' => 'layout-'.$type,
            'u-shape' => 'layout-ushape',
            default => 'layout-generic',
        };
    }

    public function iconName(): string
    {
        return self::iconFor($this->type ?? self::guessType($this->name));
    }

    /** Fallback for layouts saved before the type existed: read the type from the name. */
    public static function guessType(?string $name): string
    {
        $name = strtolower((string) $name);

        return match (true) {
            str_contains($name, 'theatre') || str_contains($name, 'theater') => 'theatre',
            str_contains($name, 'banquet') || str_contains($name, 'dining') || str_contains($name, 'dinner') => 'banquet',
            str_contains($name, 'boardroom') => 'boardroom',
            str_contains($name, 'classroom') => 'classroom',
            str_contains($name, 'u-shape') || str_contains($name, 'u shape') => 'u-shape',
            str_contains($name, 'cabaret') => 'cabaret',
            str_contains($name, 'standing') || str_contains($name, 'reception') || str_contains($name, 'cocktail') => 'standing',
            default => self::CUSTOM_TYPE,
        };
    }

    public function hasCustomName(): bool
    {
        return $this->type === null || $this->type === self::CUSTOM_TYPE;
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function eventTypes(): BelongsToMany
    {
        return $this->belongsToMany(EventType::class, 'layout_event_types');
    }

    public function bookingDetails(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

    /**
     * Layout names are unique site-wide, so they are stored as "<space name> <type>"
     * (e.g. "North Gate Centre Main Hall Theatre"). This returns the type label
     * ("Theatre") for display; for "Other" the owner's own name without the space prefix.
     */
    public function shortName(string $spaceName): string
    {
        if (! $this->hasCustomName() && isset(self::TYPES[$this->type])) {
            return self::TYPES[$this->type];
        }

        $short = str_starts_with($this->name, $spaceName) ? trim(substr($this->name, strlen($spaceName))) : '';

        return $short !== '' ? $short : $this->name;
    }
}
