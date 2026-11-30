<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class AutomaticBookingCompletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'booking_completion_test',
            'database.connections.booking_completion_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'services.stripe.secret' => 'sk_test_placeholder',
            'services.stripe.sandbox_owner_email' => 'owner@example.test',
            'services.stripe.sandbox_owner_account' => 'acct_test_owner',
        ]);
        $this->freezeTime();

        foreach ([
            'users (id INTEGER PRIMARY KEY, email TEXT, deleted_at TEXT)',
            'venues (id INTEGER PRIMARY KEY, owner_id INTEGER, deleted_at TEXT)',
            'bookings (id INTEGER PRIMARY KEY, venue_id INTEGER, status TEXT, updated_at TEXT)',
            'booking_details (id INTEGER PRIMARY KEY, booking_id INTEGER, end_at TEXT, total_price NUMERIC)',
            'payments (id INTEGER PRIMARY KEY, booking_id INTEGER, amount NUMERIC, payment_method TEXT, status TEXT, transaction_reference TEXT, stripe_usd_cents INTEGER, stripe_transfer_id TEXT, updated_at TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }
        DB::table('users')->insert(['id' => 1, 'email' => 'owner@example.test']);
        DB::table('venues')->insert(['id' => 1, 'owner_id' => 1]);
    }

    public function test_only_confirmed_bookings_that_have_ended_and_are_fully_paid_complete(): void
    {
        $this->booking(1, paid: 65, end: now());
        $this->booking(2, paid: 20, end: now()->subHour());
        $this->booking(3, paid: 65, end: now()->addMinute());
        $this->booking(4, paid: 65, end: now()->subHour(), status: 'cancelled');
        $this->booking(5, paid: 65, end: now()->subHour(), paymentStatus: 'pending');
        $this->booking(6, paid: 65, end: now()->subHour());
        DB::table('booking_details')->insert(['booking_id' => 6, 'end_at' => now()->addMinute(), 'total_price' => 0]);

        $this->artisan('bookings:complete-ended')->expectsOutput('Completed 1 paid booking(s).')->assertSuccessful();
        $this->assertDatabaseHas('bookings', ['id' => 1, 'status' => 'completed']);
        foreach ([2, 3, 5, 6] as $id) {
            $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'confirmed']);
        }
        $this->assertDatabaseHas('bookings', ['id' => 4, 'status' => 'cancelled']);
        $this->artisan('bookings:complete-ended')->expectsOutput('Completed 0 paid booking(s).')->assertSuccessful();
    }

    public function test_scheduled_release_retries_and_reuses_an_existing_transfer(): void
    {
        $this->app->instance('env', 'local');
        $this->booking(1, paid: 65, end: now()->subHour());
        DB::table('payments')->where('id', 1)->update([
            'payment_method' => 'online', 'stripe_usd_cents' => 9165, 'transaction_reference' => 'cs_test_completed',
        ]);

        $previousClient = ApiRequestor::httpClient();
        $http = $this->createMock(ClientInterface::class);
        $lookup = 0;
        $http->expects($this->exactly(9))->method('request')->willReturnCallback(function ($method, $url, $headers, $params) use (&$lookup) {
            $this->assertStringStartsWith('https://api.stripe.com/', $url);
            $path = parse_url($url, PHP_URL_PATH);
            $body = match ($path) {
                '/v1/checkout/sessions/cs_test_completed' => [
                    'object' => 'checkout.session', 'livemode' => false, 'payment_status' => 'paid',
                    'currency' => 'usd', 'amount_total' => 9165, 'metadata' => ['convene_payment_id' => '1'],
                    'payment_intent' => 'pi_test_completed',
                ],
                '/v1/payment_intents/pi_test_completed' => ['object' => 'payment_intent', 'latest_charge' => 'ch_test_completed'],
                '/v1/charges/ch_test_completed' => [
                    'id' => 'ch_test_completed', 'object' => 'charge', 'livemode' => false, 'paid' => true,
                    'captured' => true, 'currency' => 'usd', 'amount_captured' => 9165, 'disputed' => false,
                    'amount_refunded' => 0,
                ],
                '/v1/transfers' => ['object' => 'list', 'data' => $method === 'get' && ++$lookup === 2 ? [[
                    'id' => 'tr_test_completed', 'object' => 'transfer', 'livemode' => false, 'destination' => 'acct_test_owner',
                    'currency' => 'usd', 'amount' => 8248, 'source_transaction' => 'ch_test_completed',
                    'reversed' => false, 'amount_reversed' => 0,
                ]] : []],
                default => $this->fail('Unexpected Stripe API request.'),
            };
            if ($method === 'post') {
                $this->assertSame('/v1/transfers', $path);
                $this->assertSame(8248, $params['amount']);
                $this->assertSame('ch_test_completed', $params['source_transaction']);
                $this->assertStringContainsString('convene-sandbox-release-1', implode(' ', $headers));

                return [json_encode(['error' => ['message' => 'Simulated transfer response failure']]), 500, []];
            }

            return [json_encode($body), 200, []];
        });
        ApiRequestor::setHttpClient($http);

        try {
            $this->artisan('bookings:release-completed-sandbox')->assertSuccessful();
            $this->artisan('bookings:complete-ended')->assertSuccessful();
            $this->artisan('bookings:release-completed-sandbox')->assertFailed();
            $this->assertDatabaseHas('bookings', ['id' => 1, 'status' => 'completed']);
            $this->assertDatabaseHas('payments', ['id' => 1, 'stripe_transfer_id' => null]);

            $this->artisan('bookings:release-completed-sandbox')->assertSuccessful();
            $this->assertDatabaseHas('payments', ['id' => 1, 'stripe_transfer_id' => 'tr_test_completed']);
            $this->artisan('bookings:release-completed-sandbox')->assertSuccessful();
        } finally {
            ApiRequestor::setHttpClient($previousClient);
        }
    }

    private function booking(int $id, int $paid, \Illuminate\Support\Carbon $end, string $status = 'confirmed', string $paymentStatus = 'paid'): void
    {
        DB::table('bookings')->insert(['id' => $id, 'venue_id' => 1, 'status' => $status]);
        DB::table('booking_details')->insert(['booking_id' => $id, 'end_at' => $end, 'total_price' => 65]);
        DB::table('payments')->insert(['id' => $id, 'booking_id' => $id, 'amount' => $paid, 'payment_method' => 'cash', 'status' => $paymentStatus]);
    }
}
