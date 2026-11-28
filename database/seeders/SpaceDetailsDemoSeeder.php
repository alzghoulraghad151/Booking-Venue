<?php

namespace Database\Seeders;

use App\Models\Space;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/**
 * Demo data for the space details page: a map position for the seeded venues.
 * Coordinates point at the district each demo venue is placed in; real owners
 * set their own from the venue form.
 * Each space's gallery is filled with extra views of its own primary photo.
 *
 * Only fills empty data, so it is safe to run again:
 *   php artisan db:seed --class=SpaceDetailsDemoSeeder
 */
class SpaceDetailsDemoSeeder extends Seeder
{
    /** venue name => [street / area, latitude, longitude] */
    private const LOCATIONS = [
        'Olive Courtyard' => ['Khalda', 31.9930, 35.8340],
        'Cedar Conference House' => ['Shmeisani', 31.9686, 35.9010],
        'Jabal View Hall' => ['Jabal Amman, Rainbow Street', 31.9512, 35.9238],
        'Wadi Garden House' => ['Fuheis', 32.0050, 35.7760],
        'North Gate Centre' => ['University Street', 32.5410, 35.8590],
        'Pomegranate Hall' => ['Irbid City Centre', 32.5560, 35.8500],
        'Citadel Meeting House' => ['Jabal Al Qal\'a', 31.9545, 35.9350],
        'Stone Terrace' => ['Salt Old Town', 32.0390, 35.7270],
        'Pine Ridge Lodge' => ['Ajloun City', 32.3330, 35.7520],
        'Orchard Forum' => ['Jerash City', 32.2800, 35.8990],
        'Coral Event House' => ['Aqaba City Centre', 29.5310, 35.0050],
        'Marina Conference Rooms' => ['Aqaba Marina', 29.5390, 34.9920],
        'Mosaic Meeting House' => ['Madaba City Centre', 31.7160, 35.7940],
        'East Gate Hall' => ['New Zarqa', 32.0850, 36.1000],
        'Desert Rose Centre' => ['Wadi Musa', 30.3220, 35.4790],
        'Highland Gathering House' => ['Karak City Centre', 31.1810, 35.7050],
        'Brookside Venue' => ['Abdoun', 31.9440, 35.8840],
        'Atlas Conference Hall' => ['Tabarbour', 32.0050, 35.9390],
        'Amber Court' => ['Wadi Al Seer', 31.9530, 35.8160],
        'Saffron House' => ['Sweifieh', 31.9560, 35.8620],
    ];

    /**
     * Extra views of the SAME room, cut from the space's primary Cloudinary photo
     * (left side, right side, centre detail, front detail), so every photo in a
     * space's gallery shows that space. Width is capped for the gallery tiles.
     */
    private const PHOTO_VIEWS = [
        'c_crop,g_west,w_0.58,h_1.0',
        'c_crop,g_east,w_0.58,h_1.0',
        'c_crop,g_center,w_0.5,h_0.62',
        'c_crop,g_south,w_0.62,h_0.6',
    ];

    public function run(): void
    {
        $this->seedLocations();
        $this->seedPhotos();
    }

    /**
     * Fill each space up to Space::IMAGE_LIMIT with views of its primary photo.
     * Rows get an empty cloudinary_public_id: they point at the primary's file,
     * so deleting one must never delete that file.
     */
    private function seedPhotos(): void
    {
        Space::query()->with('images')->get()->each(function (Space $space): void {
            $primary = $space->images->firstWhere('is_primary', true) ?? $space->images->first();
            if (! $primary || ! str_contains($primary->image_url, '/upload/')) {
                return;
            }

            $existing = $space->images->pluck('image_url')->all();
            $room = Space::IMAGE_LIMIT - $space->images->count();

            foreach (self::PHOTO_VIEWS as $view) {
                if ($room <= 0) {
                    break;
                }
                $url = preg_replace('#/upload/#', '/upload/'.$view.'/c_limit,w_1400,q_auto,f_auto/', $primary->image_url, 1);
                if (in_array($url, $existing, true)) {
                    continue;
                }
                $space->images()->create(['image_url' => $url, 'cloudinary_public_id' => '', 'is_primary' => false]);
                $room--;
            }
        });
    }

    private function seedLocations(): void
    {
        foreach (self::LOCATIONS as $name => [$street, $lat, $lng]) {
            Venue::withTrashed()->where('name', $name)->whereNull('latitude')
                ->update(['street_address' => $street, 'latitude' => $lat, 'longitude' => $lng]);
        }
    }
}
