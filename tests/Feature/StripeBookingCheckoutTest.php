<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class StripeBookingCheckoutTest extends TestCase
{
    private ClientInterface $previousStripeClient;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'checkout_test',
            'database.connections.checkout_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'services.stripe.secret' => 'sk_test_placeholder',
            'services.stripe.webhook_secret' => 'whsec_placeholder',
        ]);

        $this->previousStripeClient = ApiRequestor::httpClient();
        foreach ([
            'bookings (id INTEGER PRIMARY KEY, customer_id INTEGER, venue_id INTEGER, status TEXT, created_at TEXT)',
            'booking_details (id INTEGER PRIMARY KEY, booking_id INTEGER, start_at TEXT, total_price NUMERIC)',
            'payments (id INTEGER PRIMARY KEY, booking_id INTEGER, amount NUMERIC, payment_method TEXT, status TEXT, transaction_reference TEXT, stripe_usd_cents INTEGER, stripe_checkout_key TEXT, paid_at TEXT, created_at TEXT, updated_at TEXT)',
            'reviews (id INTEGER PRIMARY KEY, booking_id INTEGER)',
            'venues (id INTEGER PRIMARY KEY, status TEXT, is_active_by_owner INTEGER, address TEXT, deleted_at TEXT)',
            'spaces (id INTEGER PRIMARY KEY, venue_id INTEGER, status TEXT)',
        ] as $table) {
            DB::statement('CREATE TABLE '.$table);
        }

        DB::table('bookings')->insert(['id' => 1, 'customer_id' => 1, 'status' => 'confirmed', 'created_at' => now()]);
        DB::table('booking_details')->insert(['id' => 1, 'booking_id' => 1, 'total_price' => 100]);
        DB::table('payments')->insert([
            'id' => 1, 'booking_id' => 1, 'amount' => 100, 'status' => 'pending',
            'transaction_reference' => 'cs_test_previous', 'stripe_usd_cents' => 14100, 'created_at' => now(),
        ]);
        $this->signIn(1);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient($this->previousStripeClient);

        parent::tearDown();
    }

    public function test_stripe_return_reconciles_the_payment_and_removes_the_pay_button(): void
    {
        $this->stripeReturns($this->stripeSession('complete', 'paid'));
        $this->get(route('my-bookings.index'))->assertOk()->assertSee(route('my-bookings.checkout', 1));

        $this->get(route('my-bookings.index', ['checkout' => 'submitted', 'session_id' => 'cs_test_previous']))
            ->assertRedirectToRoute('my-bookings.index')
            ->assertSessionHas('status', 'Payment confirmed.');

        $this->assertDatabaseHas('payments', ['id' => 1, 'status' => 'paid']);
        $this->get(route('my-bookings.index'))
            ->assertOk()
            ->assertSeeText('Paid')
            ->assertDontSee(route('my-bookings.checkout', 1));
        $this->post(route('my-bookings.checkout', 1))
            ->assertRedirectToRoute('my-bookings.index');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_retrying_a_completed_checkout_reconciles_without_creating_a_session(): void
    {
        $this->stripeReturns($this->stripeSession('complete', 'paid'));

        $this->post(route('my-bookings.checkout', 1))
            ->assertRedirectToRoute('my-bookings.index')
            ->assertSessionHas('status', 'Payment confirmed.');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['id' => 1, 'status' => 'paid']);
    }

    public function test_expired_unpaid_checkout_is_replaced_during_the_same_attempt(): void
    {
        $http = $this->createMock(ClientInterface::class);
        $http->expects($this->exactly(2))->method('request')->willReturnCallback(function ($method, $url, $headers, $params) {
            if ($method === 'get') {
                $this->assertStringEndsWith('/cs_test_previous', $url);

                return [json_encode($this->stripeSession('expired', 'unpaid')), 200, []];
            }

            $this->assertSame('post', $method);
            $this->assertStringContainsString('&session_id={CHECKOUT_SESSION_ID}', $params['success_url']);

            return [json_encode($this->stripeSession('open', 'unpaid', 'cs_test_replacement') + ['url' => 'https://checkout.stripe.com/test']), 200, []];
        });
        ApiRequestor::setHttpClient($http);

        $this->post(route('my-bookings.checkout', 1))->assertRedirect('https://checkout.stripe.com/test');
        $this->assertDatabaseHas('payments', ['id' => 1, 'status' => 'failed']);
        $this->assertDatabaseHas('payments', ['transaction_reference' => 'cs_test_replacement', 'status' => 'pending']);
    }

    public function test_completed_but_unpaid_session_cannot_start_a_second_checkout(): void
    {
        $this->stripeReturns($this->stripeSession('complete', 'unpaid'));

        $this->from(route('my-bookings.index'))->post(route('my-bookings.checkout', 1))
            ->assertRedirectToRoute('my-bookings.index')
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['id' => 1, 'status' => 'pending']);
    }

    public function test_return_cannot_reconcile_another_customers_payment(): void
    {
        $this->signIn(2);
        $http = $this->createMock(ClientInterface::class);
        $http->expects($this->never())->method('request');
        ApiRequestor::setHttpClient($http);

        $this->get(route('my-bookings.index', ['checkout' => 'submitted', 'session_id' => 'cs_test_previous']))->assertOk();
        $this->assertDatabaseHas('payments', ['id' => 1, 'status' => 'pending']);
    }

    public function test_stripe_return_with_a_different_total_keeps_the_payment_unverified(): void
    {
        $this->stripeReturns(array_replace($this->stripeSession('complete', 'paid'), ['amount_total' => 500]));

        $this->get(route('my-bookings.index', ['checkout' => 'submitted', 'session_id' => 'cs_test_previous']))
            ->assertOk()
            ->assertSeeText('Waiting for Stripe to confirm your payment.');

        $this->assertDatabaseHas('payments', ['id' => 1, 'status' => 'pending']);
    }

    private function signIn(int $id): void
    {
        $this->actingAs((new User())->forceFill([
            'id' => $id, 'name' => 'Organizer', 'role' => 'organizer', 'status' => 'active',
        ]));
    }

    private function stripeReturns(array $response): void
    {
        $http = $this->createMock(ClientInterface::class);
        $http->expects($this->once())->method('request')->willReturn([json_encode($response), 200, []]);
        ApiRequestor::setHttpClient($http);
    }

    private function stripeSession(string $status, string $paymentStatus, string $id = 'cs_test_previous'): array
    {
        return [
            'object' => 'checkout.session',
            'id' => $id,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'livemode' => false,
            'currency' => 'usd',
            'amount_total' => 14100,
            'metadata' => ['convene_payment_id' => '1'],
        ];
    }
}
