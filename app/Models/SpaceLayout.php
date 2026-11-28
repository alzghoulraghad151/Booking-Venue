<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpaceLayout extends Model
{
    protected $fillable = ['space_id', 'name', 'capacity'];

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
     * (e.g. "North Gate Centre Main Hall Theatre"). This returns the type part
     * ("Theatre") for display, or the full name when it has no such prefix.
     */
    public function shortName(string $spaceName): string
    {
        $short = str_starts_with($this->name, $spaceName) ? trim(substr($this->name, strlen($spaceName))) : '';

        return $short !== '' ? $short : $this->name;
    }
}
