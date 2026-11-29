<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoVenueLocationSeeder extends Seeder
{
    public function run(): void
    {
        // Neighborhood-level map points for the fictional demo listings.
        $locations = [
            'Olive Courtyard' => ['Amman', 'Abdoun', 31.947, 35.897],
            'Cedar Conference House' => ['Amman', 'Shmeisani', 31.975, 35.908],
            'Jabal View Hall' => ['Amman', 'Jabal Amman', 31.951, 35.929],
            'Wadi Garden House' => ['Balqa', 'Fuheis', 32.015, 35.766],
            'North Gate Centre' => ['Irbid', 'University Street area', 32.537, 35.855],
            'Pomegranate Hall' => ['Irbid', 'Al Husn', 32.486, 35.896],
            'Citadel Meeting House' => ['Amman', 'Downtown', 31.953, 35.937],
            'Stone Terrace' => ['Balqa', 'Salt', 32.038, 35.728],
            'Pine Ridge Lodge' => ['Ajloun', 'Ajloun city centre', 32.333, 35.752],
            'Orchard Forum' => ['Jerash', 'Jerash city centre', 32.28, 35.9],
            'Coral Event House' => ['Aqaba', 'Aqaba city centre', 29.533, 35.003],
            'Marina Conference Rooms' => ['Aqaba', 'Ayla marina area', 29.554, 34.979],
            'Mosaic Meeting House' => ['Madaba', 'Madaba city centre', 31.719, 35.793],
            'East Gate Hall' => ['Zarqa', 'New Zarqa', 32.085, 36.108],
            'Desert Rose Centre' => ['Maan', 'Wadi Musa', 30.322, 35.48],
            'Highland Gathering House' => ['Karak', 'Karak city centre', 31.184, 35.704],
            'Brookside Venue' => ['Amman', 'Wadi Al Seer', 31.954, 35.818],
            'Atlas Conference Hall' => ['Amman', 'Khalda', 31.995, 35.847],
            'Amber Court' => ['Amman', 'Sweifieh', 31.954, 35.865],
            'Saffron House' => ['Amman', 'Tabarbour', 32.001, 35.953],
            'Owner Dashboard Demo Venue' => ['Amman', 'Shmeisani', 31.976, 35.911],
        ];

        $updated = DB::transaction(function () use ($locations): int {
            $updated = 0;

            foreach ($locations as $name => [$city, $neighborhood, $latitude, $longitude]) {
                $updated += DB::table('venues')
                    ->where('name', $name)
                    ->where('address', $city)
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => $query->whereNull('street_address')->orWhere('street_address', ''))
                    ->whereNull('latitude')
                    ->whereNull('longitude')
                    ->update([
                        'street_address' => $neighborhood,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'updated_at' => now(),
                    ]);
            }

            return $updated;
        });

        $this->command?->info("Updated {$updated} demo venue locations.");
    }
}
