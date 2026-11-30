<?php

namespace App\Console\Commands;

use App\Services\SandboxBookingPayout;
use DomainException;
use Illuminate\Console\Command;
use Stripe\Exception\ApiErrorException;

class ReleaseSandboxBookingPayment extends Command
{
    protected $signature = 'bookings:sandbox-release {booking} {--release : Complete the booking and transfer test funds}';

    protected $description = 'Preview or release the owner share of a completed Sandbox booking';

    public function handle(SandboxBookingPayout $payout): int
    {
        try {
            $result = $payout->process((int) $this->argument('booking'), (bool) $this->option('release'));
        } catch (DomainException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (ApiErrorException $exception) {
            $this->error('Stripe rejected the Sandbox request (HTTP '.$exception->getHttpStatus().').');

            return self::FAILURE;
        }

        $this->line(sprintf(
            'Owner: USD %.2f | Platform commission: USD %.2f | Ends: %s UTC',
            $result['share'] / 100,
            $result['commission'] / 100,
            $result['ends']->copy()->utc()->format('Y-m-d H:i'),
        ));

        if ($this->option('release')) {
            $this->info('Sandbox transfer recorded: '.$result['transfer']);
        }

        return self::SUCCESS;
    }
}
