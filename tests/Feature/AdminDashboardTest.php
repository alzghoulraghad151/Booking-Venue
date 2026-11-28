<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-20 12:00:00', 'UTC'));

        config([
            'database.default' => 'dashboard_test',
            'database.connections.dashboard_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ]);

        // Only the columns read by the dashboard, in an isolated test database.
        foreach ([
            'users (id INTEGER PRIMARY KEY, name TEXT, role TEXT, deleted_at TEXT)',
            'venues (id INTEGER PRIMARY KEY, name TEXT, address TEXT, status TEXT, created_at TEXT, deleted_at TEXT)',
            'bookings (id INTEGER PRIMARY KEY, customer_id INTEGER, venue_id INTEGER, status TEXT, created_at TEXT)',
            'booking_details (id INTEGER PRIMARY KEY, booking_id INTEGER, commission_amount DECIMAL, start_at TEXT)',
            'payments (id INTEGER PRIMARY KEY, booking_id INTEGER, status TEXT, amount DECIMAL, paid_at TEXT, created_at TEXT)',
            'reviews (id INTEGER PRIMARY KEY, booking_id INTEGER, rating INTEGER, comment TEXT, created_at TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }

        $this->actingAs((new User())->forceFill(['role' => 'admin', 'status' => 'active']));
    }

    public function test_dashboard_renders_empty_sections(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No bookings yet.')
            ->assertSee('No venues awaiting review.')
            ->assertSee('14 Nov – 20 Nov')
            ->assertDontSee('No ratings yet')
            ->assertSee('Dashboard Insights')
            ->assertSee('Total Users')
            ->assertSee('Total Venues')
            ->assertSee('Total Bookings')
            ->assertSee('Previous Commission')
            ->assertDontSee('Previous Period Commission')
            ->assertDontSee('Revenue Change')
            ->assertDontSee('Paid Payments')
            ->assertSee('Last 30 days')
            ->assertSee('This month')
            ->assertSee('Commission axis in JOD')
            ->assertSee('4 JOD')
            ->assertSee('0 JOD');
    }

    public function test_dashboard_counts_venues_by_governorate_and_commission_by_jordan_date(): void
    {
        DB::table('venues')->insert([
            ['id' => 1, 'address' => 'Abdoun, Amman', 'status' => 'pending', 'deleted_at' => null],
            ['id' => 2, 'address' => 'AMMAN', 'status' => 'approved', 'deleted_at' => null],
            ['id' => 3, 'address' => 'معان', 'status' => 'approved', 'deleted_at' => null],
            ['id' => 4, 'address' => 'Unknown', 'status' => 'approved', 'deleted_at' => null],
            ['id' => 5, 'address' => 'Amman', 'status' => 'pending', 'deleted_at' => '2026-11-10 00:00:00'],
        ]);
        DB::table('bookings')->insert([
            ['id' => 1, 'venue_id' => 1, 'status' => 'confirmed'],
            ['id' => 2, 'venue_id' => 3, 'status' => 'completed'],
            ['id' => 3, 'venue_id' => 4, 'status' => 'confirmed'],
            ['id' => 4, 'venue_id' => 1, 'status' => 'pending'],
        ]);
        DB::table('booking_details')->insert([
            ['booking_id' => 1, 'commission_amount' => 25, 'start_at' => '2026-11-13 21:00:00'],
            ['booking_id' => 2, 'commission_amount' => 4.15, 'start_at' => '2026-11-19 21:00:00'],
            ['booking_id' => 3, 'commission_amount' => 2.10, 'start_at' => '2026-11-20 12:00:00'],
            ['booking_id' => 1, 'commission_amount' => 8.40, 'start_at' => '2026-11-13 20:59:59'],
            ['booking_id' => 1, 'commission_amount' => 10, 'start_at' => '2026-11-06 20:59:59'],
            ['booking_id' => 2, 'commission_amount' => 3, 'start_at' => '2026-10-21 21:00:00'],
            ['booking_id' => 1, 'commission_amount' => 2.75, 'start_at' => '2026-10-19 20:59:59'],
            ['booking_id' => 2, 'commission_amount' => 5, 'start_at' => '2026-10-20 21:00:00'],
            ['booking_id' => 1, 'commission_amount' => 90, 'start_at' => '2026-11-20 12:00:01'],
            ['booking_id' => 4, 'commission_amount' => 99, 'start_at' => '2026-11-20 12:00:00'],
        ]);
        DB::table('payments')->insert([
            ['booking_id' => 1, 'status' => 'paid', 'amount' => 100, 'paid_at' => '2026-11-20 12:00:00', 'created_at' => '2026-10-01 12:00:00'],
            ['booking_id' => 2, 'status' => 'paid', 'amount' => 35, 'paid_at' => '2026-11-19 22:00:00', 'created_at' => null],
            ['booking_id' => 3, 'status' => 'paid', 'amount' => 7.50, 'paid_at' => '2026-11-13 21:00:00', 'created_at' => null],
            ['booking_id' => 1, 'status' => 'paid', 'amount' => 22.25, 'paid_at' => '2026-10-21 21:00:00', 'created_at' => null],
            ['booking_id' => 1, 'status' => 'paid', 'amount' => 54, 'paid_at' => '2026-11-06 20:59:59', 'created_at' => null],
            ['booking_id' => 1, 'status' => 'paid', 'amount' => 11.50, 'paid_at' => '2026-11-13 20:59:59', 'created_at' => null],
            ['booking_id' => 2, 'status' => 'paid', 'amount' => 600, 'paid_at' => '2026-11-20 12:00:01', 'created_at' => null],
            ['booking_id' => 1, 'status' => 'paid', 'amount' => 999, 'paid_at' => null, 'created_at' => '2026-11-20 11:00:00'],
            ['booking_id' => 1, 'status' => 'pending', 'amount' => 40, 'paid_at' => null, 'created_at' => '2026-11-18 01:00:00'],
            ['booking_id' => 2, 'status' => 'failed', 'amount' => 20, 'paid_at' => null, 'created_at' => '2026-11-09 01:00:00'],
            ['booking_id' => 2, 'status' => 'refunded', 'amount' => 20, 'paid_at' => '2026-11-02 01:00:00', 'created_at' => '2026-11-16 01:00:00'],
            ['booking_id' => 3, 'status' => 'pending', 'amount' => 30, 'paid_at' => null, 'created_at' => '2026-10-25 01:00:00'],
        ]);

        $response = $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-region="JO-AM"', false)
            ->assertSee('Amman, 2 venues, 1 awaiting review, 25 JOD commission')
            ->assertSee('Daily Commission')
            ->assertSee('Commission by Governorate')
            ->assertSeeText('32 JOD')
            ->assertSeeText('9 JOD')
            ->assertSeeText('143 JOD')
            ->assertSeeText('3 JOD in commission without a matching governorate');

        $map = $response->viewData('jordanMap');
        $this->assertCount(12, $map['regions']);
        $this->assertSame(2, $map['regions']['JO-AM']['total']);
        $this->assertSame(1, $map['regions']['JO-AM']['pending']);
        $this->assertSame(1, $map['regions']['JO-MN']['total']);
        $this->assertSame(1, $map['unassigned']);
        $ranges = $response->viewData('financialRanges');
        $this->assertSame(210, $ranges['7-days']['unassignedTotal']);
        $regionalCommission = $ranges['7-days']['regions'];
        $amman = $regionalCommission['JO-AM'];
        $this->assertSame([2500, 0, 0, 0, 0, 0, 0], array_column($amman['current'], 'amount'));
        $this->assertSame([0, 0, 0, 0, 0, 0, 840], array_column($amman['previous'], 'amount'));
        $this->assertSame(2500, $amman['currentTotal']);
        $this->assertSame(840, $amman['previousTotal']);
        $this->assertSame(10000, $amman['paidAmount']);
        $this->assertSame(['paid' => 1, 'pending' => 1, 'failed' => 0, 'refunded' => 0], $amman['paymentCounts']);
        $this->assertSame(415, $regionalCommission['JO-MN']['currentTotal']);
        $this->assertSame([800, 600, 400, 200, 0], $regionalCommission['JO-MN']['axisTicks']);
        $this->assertSame(0, $regionalCommission['JO-AQ']['currentTotal']);
        $commission = $ranges['7-days']['overall'];
        $this->assertSame(3125, $commission['currentTotal']);
        $this->assertSame(14250, $commission['paidAmount']);
        $this->assertSame(['paid' => 3, 'pending' => 1, 'failed' => 0, 'refunded' => 1], $commission['paymentCounts']);
        $this->assertSame(840, $commission['previousTotal']);
        $this->assertSame([4000, 3000, 2000, 1000, 0], $commission['axisTicks']);
        $this->assertSame([2500, 0, 0, 0, 0, 0, 625], array_column($commission['current'], 'amount'));
        $this->assertSame([0, 0, 0, 0, 0, 0, 840], array_column($commission['previous'], 'amount'));

        $last30Days = $ranges['30-days'];
        $this->assertSame('22 Oct – 20 Nov', $last30Days['currentDates']);
        $this->assertSame('22 Sep – 21 Oct', $last30Days['previousDates']);
        $this->assertCount(6, $last30Days['overall']['current']);
        $this->assertSame([4000, 3000, 2000, 1000, 0], $last30Days['overall']['axisTicks']);
        $this->assertSame([300, 0, 0, 1000, 3340, 625], array_column($last30Days['overall']['current'], 'amount'));
        $this->assertSame(5265, $last30Days['overall']['currentTotal']);
        $this->assertSame(775, $last30Days['overall']['previousTotal']);
        $this->assertSame(4340, $last30Days['regions']['JO-AM']['currentTotal']);
        $this->assertSame(23025, $last30Days['overall']['paidAmount']);
        $this->assertSame(['paid' => 6, 'pending' => 2, 'failed' => 1, 'refunded' => 1], $last30Days['overall']['paymentCounts']);
        $this->assertSame(18775, $last30Days['regions']['JO-AM']['paidAmount']);

        $month = $ranges['this-month'];
        $this->assertSame('1 Nov – 20 Nov', $month['currentDates']);
        $this->assertSame('1 Oct – 20 Oct', $month['previousDates']);
        $this->assertCount(4, $month['overall']['current']);
        $this->assertSame([0, 1000, 3340, 625], array_column($month['overall']['current'], 'amount'));
        $this->assertSame(4965, $month['overall']['currentTotal']);
        $this->assertSame(275, $month['overall']['previousTotal']);
        $this->assertSame(20800, $month['overall']['paidAmount']);
        $this->assertSame(['paid' => 5, 'pending' => 1, 'failed' => 1, 'refunded' => 1], $month['overall']['paymentCounts']);
    }

    public function test_month_commission_uses_the_last_day_of_a_shorter_previous_month(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-31 12:00:00', 'UTC'));

        $month = $this->get(route('admin.dashboard'))->assertOk()->viewData('financialRanges')['this-month'];

        $this->assertSame('1 Mar – 31 Mar', $month['currentDates']);
        $this->assertSame('1 Feb – 28 Feb', $month['previousDates']);
        $this->assertCount(7, $month['overall']['current']);
        $this->assertCount(6, $month['overall']['previous']);
    }

    public function test_fractional_commission_uses_distinct_whole_dinar_axis_ticks(): void
    {
        DB::table('bookings')->insert(['id' => 1, 'status' => 'confirmed']);
        DB::table('booking_details')->insert([
            'booking_id' => 1,
            'commission_amount' => 0.25,
            'start_at' => '2026-11-20 08:00:00',
        ]);

        $response = $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('1 JOD');
        $week = $response->viewData('financialRanges')['7-days']['overall'];
        $this->assertSame(25, $week['currentTotal']);
        $this->assertSame([400, 300, 200, 100, 0], $week['axisTicks']);
    }

    public function test_dashboard_renders_monthly_totals_and_reviews_are_on_their_own_page(): void
    {
        DB::table('users')->insert(['id' => 1, 'name' => 'Test Organizer', 'role' => 'organizer']);
        DB::table('venues')->insert(['id' => 1, 'name' => 'Test Conference Hall', 'status' => 'pending']);
        foreach (['confirmed', 'completed', 'pending', 'cancelled', 'rejected'] as $index => $status) {
            $id = $index + 1;
            DB::table('bookings')->insert([
                'id' => $id,
                'customer_id' => 1,
                'venue_id' => 1,
                'status' => $status,
                'created_at' => '2026-11-19 10:00:00',
            ]);
            DB::table('booking_details')->insert(['booking_id' => $id, 'commission_amount' => $id * 10, 'start_at' => '2026-11-19 13:00:00']);
        }

        DB::table('booking_details')->insert([
            ['booking_id' => 1, 'commission_amount' => 100, 'start_at' => '2026-10-31 20:59:59'],
            ['booking_id' => 2, 'commission_amount' => 200, 'start_at' => '2026-11-30 21:00:00'],
        ]);

        DB::table('payments')->insert([
            ['status' => 'paid', 'amount' => 120, 'paid_at' => '2026-10-31 21:00:00', 'created_at' => null],
            ['status' => 'paid', 'amount' => 400, 'paid_at' => '2026-10-31 20:59:59', 'created_at' => null],
            ['status' => 'paid', 'amount' => 500, 'paid_at' => '2026-11-30 21:00:00', 'created_at' => null],
            ['status' => 'paid', 'amount' => 600, 'paid_at' => null, 'created_at' => null],
            ['status' => 'pending', 'amount' => 65, 'paid_at' => null, 'created_at' => '2026-11-05 08:00:00'],
        ]);
        DB::table('reviews')->insert([
            'booking_id' => 2,
            'rating' => 4,
            'comment' => 'Good space for a workshop.',
            'created_at' => '2026-11-19 12:00:00',
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('financialRanges', fn ($ranges) => $ranges['this-month']['overall']['currentTotal'] === 3000
                && $ranges['this-month']['overall']['paidAmount'] === 12000
                && $ranges['this-month']['overall']['paymentCounts']['pending'] === 1)
            ->assertSee(route('admin.reviews.index'))
            ->assertDontSee('Good space for a workshop.')
            ->assertDontSee('<h2>Venue Owners</h2>', false)
            ->assertDontSee('<h2>Pending Venues</h2>', false)
            ->assertSee('Booking ID')
            ->assertSee(route('admin.bookings.show', 1))
            ->assertDontSee('Test Organizer')
            ->assertSee(route('admin.venues.index', ['status' => 'pending']))
            ->assertSee(route('admin.venues.show', 1));

        $this->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Average rating: 4.0 / 5')
            ->assertSee('Good space for a workshop.');

        $this->actingAs((new User())->forceFill(['role' => 'venue_owner', 'status' => 'active']));
        $this->get(route('admin.reviews.index'))->assertForbidden();
    }
}
