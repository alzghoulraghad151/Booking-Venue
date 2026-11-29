<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Map pins for the hotel venues, taken from each hotel's Google Maps place page.
 *
 * Safe to run on any copy of the database, any number of times:
 *  - venues are matched by name (ids differ between machines); a missing name is skipped;
 *  - it only fills empty fields, so a pin or street an owner already saved is never overwritten;
 *  - it only updates venues, nothing is created or deleted.
 *
 * Run: php artisan db:seed --class=VenueLocationSeeder
 * Needs the 2026_11_28_100100_add_location_to_venues_table migration.
 */
class VenueLocationSeeder extends Seeder
{
    /** name => [street / area, latitude, longitude] */
    private const LOCATIONS = [
        'Four Seasons Hotel Amman' => ['Fifth Circle, Al Kursi', 31.9616282, 35.8810368],
        'W Amman' => ['Abdali', 31.9642141, 35.9028805],
        'Fairmont Amman' => ['Fifth Circle', 31.9595456, 35.8814804],
        'Grand Hyatt Amman' => ['Third Circle, Jabal Amman', 31.9557193, 35.9097942],
        'InterContinental Jordan' => ['Jabal Amman, between 2nd and 3rd Circles', 31.9533140, 35.9131480],
        'Le Royal Hotel Amman' => ['Third Circle, Jabal Amman', 31.9533997, 35.9090248],
        'Sheraton Amman Al Nabil Hotel' => ['Fifth Circle, Zahran Street', 31.9606234, 35.8801702],
        'Amman Marriott Hotel' => ['Shmeisani', 31.9730247, 35.9057960],
        'Amman Rotana' => ['Abdali Boulevard', 31.9650131, 35.9031731],
        'The Boulevard Arjaan by Rotana' => ['Abdali Boulevard', 31.9642384, 35.9069262],
        'Mövenpick Resort & Spa Dead Sea' => ['Sweimeh, Dead Sea Road', 31.7170540, 35.5874330],
        'Kempinski Hotel Ishtar Dead Sea' => ['Sweimeh, Dead Sea Road', 31.7153350, 35.5861680],
        'Crowne Plaza Dead Sea Resort & Spa' => ['Sweimeh, Dead Sea Road', 31.7075686, 35.5844531],
        'Dead Sea Marriott Resort & Spa' => ['Sweimeh, Dead Sea Road', 31.7187010, 35.5869380],
        'Dead Sea Spa Hotel' => ['Sweimeh, Dead Sea Road', 31.7139010, 35.5868939],
        'Hyatt Regency Aqaba Ayla' => ['Ayla Oasis', 29.5483482, 34.9892935],
        'InterContinental Aqaba Resort' => ['King Hussein Street, South Beach', 29.5336243, 34.9954894],
        'Kempinski Hotel Aqaba Red Sea' => ['King Hussein Street', 29.5319648, 34.9973606],
        'Mövenpick Resort & Residences Aqaba' => ['King Hussein Street', 29.5325199, 34.9996209],
        'Petra Marriott Hotel' => ['Wadi Musa', 30.3044565, 35.4636223],
    ];

    public function run(): void
    {
        [$pins, $streets] = DB::transaction(function (): array {
            $pins = 0;
            $streets = 0;

            foreach (self::LOCATIONS as $name => [$street, $latitude, $longitude]) {
                $pins += DB::table('venues')
                    ->where('name', $name)
                    ->whereNull('latitude')
                    ->whereNull('longitude')
                    ->update(['latitude' => $latitude, 'longitude' => $longitude, 'updated_at' => now()]);

                $streets += DB::table('venues')
                    ->where('name', $name)
                    ->where(fn ($query) => $query->whereNull('street_address')->orWhere('street_address', ''))
                    ->update(['street_address' => $street, 'updated_at' => now()]);
            }

            return [$pins, $streets];
        });

        $this->command?->info("Venue locations: {$pins} map pins and {$streets} street addresses filled.");
    }
}
