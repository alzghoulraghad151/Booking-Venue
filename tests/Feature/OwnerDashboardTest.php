<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-20 12:00:00', 'UTC'));

        config([
            'database.default' => 'owner_dashboard_test',
            'database.connections.owner_dashboard_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ]);

        foreach ([
            'users (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT)',
            'venues (id INTEGER PRIMARY KEY, owner_id INTEGER, name TEXT, address TEXT, status TEXT, created_at TEXT, deleted_at TEXT)',
            'spaces (id INTEGER PRIMARY KEY, venue_id INTEGER, name TEXT, status TEXT, created_at TEXT)',
            'bookings (id INTEGER PRIMARY KEY, venue_id INTEGER, customer_id INTEGER, status TEXT, created_at TEXT)',
            'booking_details (id INTEGER PRIMARY KEY, booking_id INTEGER, total_price DECIMAL, commission_amount DECIMAL, start_at TEXT)',
            'payments (id INTEGER PRIMARY KEY, booking_id INTEGER, status TEXT, amount DECIMAL, paid_at TEXT, created_at TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
    }

    public function test_each_owner_sees_only_their_own_records_and_counts(): void
    {
        DB::table('users')->insert([
            ['id' => 10, 'name' => 'First Organizer'],
            ['id' => 20, 'name' => 'Second Organizer'],
        ]);
        DB::table('venues')->insert([
            ['id' => 1, 'owner_id' => 1, 'name' => 'First Venue', 'address' => 'Amman', 'status' => 'approved', 'deleted_at' => null],
            ['id' => 2, 'owner_id' => 2, 'name' => 'Second Venue', 'address' => 'Aqaba', 'status' => 'pending', 'deleted_at' => null],
            ['id' => 3, 'owner_id' => 1, 'name' => 'Removed Venue', 'address' => 'Amman', 'status' => 'approved', 'deleted_at' => '2026-11-18'],
            ['id' => 4, 'owner_id' => 1, 'name' => 'First Irbid Venue', 'address' => 'Irbid', 'status' => 'pending', 'deleted_at' => null],
        ]);
        DB::table('spaces')->insert([
            ['venue_id' => 1, 'name' => 'First Space', 'status' => 'active'],
            ['venue_id' => 2, 'name' => 'Second Space', 'status' => 'active'],
            ['venue_id' => 3, 'name' => 'Removed Space', 'status' => 'active'],
            ['venue_id' => 4, 'name' => 'First Irbid Space', 'status' => 'inactive'],
        ]);
        DB::table('bookings')->insert([
            ['id' => 11, 'venue_id' => 1, 'customer_id' => 10, 'status' => 'pending'],
            ['id' => 12, 'venue_id' => 1, 'customer_id' => 10, 'status' => 'confirmed'],
            ['id' => 13, 'venue_id' => 2, 'customer_id' => 20, 'status' => 'confirmed'],
            ['id' => 14, 'venue_id' => 3, 'customer_id' => 10, 'status' => 'completed'],
            ['id' => 15, 'venue_id' => 4, 'customer_id' => 10, 'status' => 'completed'],
            ['id' => 16, 'venue_id' => 1, 'customer_id' => 10, 'status' => 'completed'],
        ]);
        DB::table('booking_details')->insert([
            ['booking_id' => 11, 'total_price' => 300, 'commission_amount' => 30, 'start_at' => '2026-11-19 10:00:00'],
            ['booking_id' => 12, 'total_price' => 120, 'commission_amount' => 12, 'start_at' => '2026-11-13 21:00:00'],
            ['booking_id' => 13, 'total_price' => 900, 'commission_amount' => 90, 'start_at' => '2026-11-19 10:00:00'],
            ['booking_id' => 14, 'total_price' => 500, 'commission_amount' => 50, 'start_at' => '2026-11-19 10:00:00'],
            ['booking_id' => 15, 'total_price' => 70, 'commission_amount' => 7, 'start_at' => '2026-11-19 10:00:00'],
            ['booking_id' => 16, 'total_price' => 20.05, 'commission_amount' => 0, 'start_at' => '2026-11-13 20:59:59'],
            ['booking_id' => 16, 'total_price' => 29.95, 'commission_amount' => 0, 'start_at' => '2026-11-13 20:59:59'],
        ]);
        DB::table('payments')->insert([
            ['booking_id' => 12, 'status' => 'paid', 'amount' => 120, 'paid_at' => '2026-11-18 10:00:00', 'created_at' => null],
            ['booking_id' => 13, 'status' => 'paid', 'amount' => 900, 'paid_at' => '2026-11-18 10:00:00', 'created_at' => null],
            ['booking_id' => 14, 'status' => 'paid', 'amount' => 500, 'paid_at' => '2026-11-18 10:00:00', 'created_at' => null],
            ['booking_id' => 15, 'status' => 'pending', 'amount' => 70, 'paid_at' => null, 'created_at' => '2026-11-18 10:00:00'],
            ['booking_id' => 16, 'status' => 'paid', 'amount' => 20, 'paid_at' => '2026-11-12 10:00:00', 'created_at' => null],
        ]);

        $this->signIn(1);
        $response = $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertViewHasAll(['totalVenues' => 2, 'totalSpaces' => 2, 'activeSpaces' => 1, 'totalBookings' => 4, 'pendingBookings' => 1, 'pendingVenues' => 1])
            ->assertSee('Daily Profit')
            ->assertSee('Previous Profit')
            ->assertSee('Payments &amp; Profit', false)
            ->assertSee('First Venue')
            ->assertSee('First Irbid Venue')
            ->assertDontSee('Second Venue')
            ->assertDontSee('Removed Venue')
            ->assertSee(route('owner.venues.index', ['status' => 'pending']))
            ->assertSee(route('owner.venues.show', 4))
            ->assertSee(route('owner.bookings.show', 12))
            ->assertDontSee(route('owner.bookings.show', 13));

        $ranges = $response->viewData('financialRanges');
        $week = $ranges['7-days'];
        $this->assertSame(10800, $week['overall']['currentTotal']);
        $this->assertSame(1800, $week['overall']['previousTotal']);
        $this->assertSame(12000, $week['overall']['paidAmount']);
        $this->assertSame(['paid' => 1, 'pending' => 1, 'failed' => 0, 'refunded' => 0], $week['overall']['paymentCounts']);
        $this->assertSame(10800, $week['regions']['JO-AM']['currentTotal']);
        $this->assertSame(0, $week['regions']['JO-IR']['currentTotal']);
        $this->assertSame(0, $week['regions']['JO-AQ']['currentTotal']);
        $this->assertSame(0, $week['regions']['JO-AQ']['paidAmount']);
        $this->assertSame(12600, $ranges['this-month']['overall']['currentTotal']);
        $this->assertSame(0, $response->viewData('jordanMap')['regions']['JO-AQ']['total']);

        $this->signIn(2);
        $response = $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertViewHasAll(['totalVenues' => 1, 'totalSpaces' => 1, 'activeSpaces' => 1, 'totalBookings' => 1, 'pendingBookings' => 0, 'pendingVenues' => 1])
            ->assertSee('Second Venue')
            ->assertDontSee('First Venue')
            ->assertDontSee('First Irbid Venue');

        $week = $response->viewData('financialRanges')['7-days'];
        $this->assertSame(81000, $week['overall']['currentTotal']);
        $this->assertSame(90000, $week['overall']['paidAmount']);
        $this->assertSame(0, $week['regions']['JO-AM']['currentTotal']);
    }

    public function test_new_owner_sees_empty_states(): void
    {
        $this->signIn(3);
        $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertViewHasAll(['totalVenues' => 0, 'totalSpaces' => 0, 'activeSpaces' => 0, 'totalBookings' => 0, 'pendingBookings' => 0, 'pendingVenues' => 0])
            ->assertSee('No bookings yet.')
            ->assertSee('No venues awaiting review.')
            ->assertSee('0 JOD');
    }

    public function test_dashboard_requires_an_active_owner(): void
    {
        $guest = $this->get(route('owner.dashboard'));
        if (Route::has('login')) {
            $guest->assertRedirectToRoute('login');
        } else {
            $guest->assertUnauthorized();
        }

        foreach ([['organizer', 'active'], ['admin', 'active'], ['venue_owner', 'suspended']] as [$role, $status]) {
            $this->signIn(1, $role, $status);
            $this->get(route('owner.dashboard'))->assertForbidden();
        }
    }

    private function signIn(int $id, string $role = 'venue_owner', string $status = 'active'): void
    {
        $this->actingAs((new User())->forceFill(['id' => $id, 'role' => $role, 'status' => $status]));
    }
}
