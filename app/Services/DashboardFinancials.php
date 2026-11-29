<?php

namespace App\Services;

use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardFinancials
{
    public function forDashboard(?int $ownerId = null): array
    {
        $map = json_decode(file_get_contents(resource_path('maps/jordan-governorates.json')), true, flags: JSON_THROW_ON_ERROR);
        $codes = $this->governorateCodes($map['regions']);

        return [
            'financialRanges' => $this->financialRanges(CarbonImmutable::now('Asia/Amman'), $codes, $ownerId),
            'jordanMap' => $this->venueMap($map, $codes, $ownerId),
        ];
    }

    private function financialRanges(CarbonImmutable $now, array $governorateCodes, ?int $ownerId): array
    {
        $today = $now->startOfDay();
        $periods = $this->financialPeriods($today);
        $firstDay = min(array_column($periods, 'previousStart'));
        $days = [];

        for ($day = $firstDay; $day <= $today; $day = $day->addDay()) {
            $days[$day->toDateString()] = [
                'day' => $day->locale(app()->getLocale())->translatedFormat('D'),
                'date' => $day->locale(app()->getLocale())->translatedFormat('j M'),
                'amount' => 0,
            ];
        }

        $regionalDays = array_fill_keys(array_values($governorateCodes), $days);

        $details = DB::table('booking_details')
            ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
            ->leftJoin('venues', 'venues.id', '=', 'bookings.venue_id')
            ->when($ownerId !== null, fn (Builder $query) => $query->where('venues.owner_id', $ownerId)->whereNull('venues.deleted_at'))
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->where('booking_details.start_at', '>=', $firstDay->utc())
            ->where('booking_details.start_at', '<=', $now->utc())
            ->select('booking_details.start_at', 'booking_details.commission_amount', 'venues.address');

        if ($ownerId !== null) {
            $bookingDetails = DB::table('booking_details as sibling')
                ->whereColumn('sibling.booking_id', 'booking_details.booking_id');

            $details->addSelect('booking_details.total_price')
                ->selectSub((clone $bookingDetails)->selectRaw('SUM(sibling.commission_amount)'), 'booking_commission')
                ->selectSub($bookingDetails->whereColumn('sibling.id', '<', 'booking_details.id')->selectRaw('SUM(sibling.total_price)'), 'earlier_gross');
        }

        foreach ($details->cursor() as $detail) {
            $date = CarbonImmutable::parse($detail->start_at, 'UTC')->setTimezone($today->timezone)->toDateString();
            $platformShare = (int) round($detail->commission_amount * 100);
            $amount = $ownerId === null
                ? $platformShare
                : $this->ownerProfit($detail, $platformShare);
            $days[$date]['amount'] += $amount;

            $code = $this->governorateCode($detail->address ?? '', $governorateCodes);
            if ($code !== null) {
                $regionalDays[$code][$date]['amount'] += $amount;
            }
        }

        $paymentsByPeriod = $this->paymentsByPeriod($periods, $governorateCodes, $now, $ownerId);

        foreach ($periods as $key => $period) {
            $payments = $paymentsByPeriod[$key];
            $overall = $this->summarizeAmounts($days, $period, $today) + $payments['overall'];
            $regions = [];
            foreach ($regionalDays as $code => $region) {
                $regions[$code] = $this->summarizeAmounts($region, $period, $today) + $payments['regions'][$code];
            }
            $ranges[$key] = [
                'label' => __($period['label']),
                'currentDates' => $this->formatDateRange($period['currentStart'], $today),
                'previousDates' => $this->formatDateRange($period['previousStart'], $period['previousEnd']),
                'bucketSize' => $period['bucketSize'],
                'overall' => $overall,
                'regions' => $regions,
                'unassignedTotal' => $overall['currentTotal'] - array_sum(array_column($regions, 'currentTotal')),
            ];
        }

        return $ranges;
    }

    private function ownerProfit(object $detail, int $platformShare): int
    {
        $gross = (int) round($detail->total_price * 100);

        if ((float) $detail->booking_commission <= 0) {
            // Allocate the legacy booking-level commission across details without losing cents to rounding.
            $earlierGross = (int) round((float) $detail->earlier_gross * 100);
            $rate = BookingPriceCalculator::COMMISSION_RATE / 100;
            $platformShare = (int) round(($earlierGross + $gross) * $rate) - (int) round($earlierGross * $rate);
        }

        return $gross - $platformShare;
    }

    private function paymentsByPeriod(array $periods, array $governorateCodes, CarbonImmutable $now, ?int $ownerId): array
    {
        $empty = ['paidAmount' => 0, 'paymentCounts' => array_fill_keys(['paid', 'pending', 'failed', 'refunded'], 0)];
        $result = array_fill_keys(array_keys($periods), [
            'overall' => $empty,
            'regions' => array_fill_keys(array_values($governorateCodes), $empty),
        ]);

        $window = [min(array_column($periods, 'currentStart'))->utc(), $now->utc()];
        $payments = DB::table('payments')
            ->leftJoin('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->leftJoin('venues', 'venues.id', '=', 'bookings.venue_id')
            ->when($ownerId !== null, fn (Builder $query) => $query->where('venues.owner_id', $ownerId)->whereNull('venues.deleted_at'))
            ->where(function (Builder $query) use ($window): void {
                $query->where(fn (Builder $paid) => $paid->where('payments.status', 'paid')->whereBetween('payments.paid_at', $window))
                    ->orWhere(fn (Builder $other) => $other->where('payments.status', '<>', 'paid')->whereBetween('payments.created_at', $window));
            })
            ->select('payments.status', 'payments.amount', 'payments.paid_at', 'payments.created_at', 'venues.address')
            ->cursor();

        foreach ($payments as $payment) {
            $paid = $payment->status === 'paid';
            $date = CarbonImmutable::parse($paid ? $payment->paid_at : $payment->created_at, 'UTC');
            $amount = $paid ? (int) round($payment->amount * 100) : 0;
            $code = $this->governorateCode($payment->address ?? '', $governorateCodes);

            foreach ($periods as $key => $period) {
                if ($date < $period['currentStart']) {
                    continue;
                }

                $result[$key]['overall']['paymentCounts'][$payment->status]++;
                $result[$key]['overall']['paidAmount'] += $amount;
                if ($code !== null) {
                    $result[$key]['regions'][$code]['paymentCounts'][$payment->status]++;
                    $result[$key]['regions'][$code]['paidAmount'] += $amount;
                }
            }
        }

        return $result;
    }

    private function financialPeriods(CarbonImmutable $today): array
    {
        foreach ([7, 30] as $length) {
            $periods[$length.'-days'] = [
                'label' => "Last {$length} days",
                'currentStart' => $today->subDays($length - 1),
                'previousStart' => $today->subDays(2 * $length - 1),
                'previousEnd' => $today->subDays($length),
                'bucketSize' => $length === 7 ? 1 : 5,
            ];
        }

        $monthStart = $today->startOfMonth();
        $previousMonth = $monthStart->subMonth();
        $periods['this-month'] = [
            'label' => 'This month',
            'currentStart' => $monthStart,
            'previousStart' => $previousMonth,
            'previousEnd' => $previousMonth->addDays(min($today->day, $previousMonth->daysInMonth) - 1),
            'bucketSize' => 5,
        ];

        return $periods;
    }

    private function summarizeAmounts(array $days, array $period, CarbonImmutable $today): array
    {
        $currentDays = $this->daysBetween($days, $period['currentStart'], $today);
        $previousDays = $this->daysBetween($days, $period['previousStart'], $period['previousEnd']);
        $current = $this->amountBuckets($currentDays, $period['bucketSize']);
        $previous = $this->amountBuckets($previousDays, $period['bucketSize']);
        $peak = max(0, ...array_column($current, 'amount'), ...array_column($previous, 'amount'));

        return [
            'current' => $current,
            'previous' => $previous,
            'currentTotal' => array_sum(array_column($current, 'amount')),
            'previousTotal' => array_sum(array_column($previous, 'amount')),
            'axisTicks' => $this->amountAxisTicks($peak),
        ];
    }

    private function amountAxisTicks(int $peak): array
    {
        $minimumStep = max(1, (int) ceil($peak / 100 / 4));
        $magnitude = 10 ** (int) floor(log10($minimumStep));
        $normalizedStep = $minimumStep / $magnitude;
        $roundedStep = match (true) {
            $normalizedStep <= 1 => 1,
            $normalizedStep <= 2 => 2,
            $normalizedStep <= 2.5 => 2.5,
            $normalizedStep <= 5 => 5,
            default => 10,
        };
        $step = (int) ceil($roundedStep * $magnitude) * 100;

        return range($step * 4, 0, $step);
    }

    private function daysBetween(array $days, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $first = $start->toDateString();
        $last = $end->toDateString();

        return array_filter($days, fn (string $date) => $date >= $first && $date <= $last, ARRAY_FILTER_USE_KEY);
    }

    private function amountBuckets(array $days, int $size): array
    {
        $buckets = [];
        foreach (array_chunk($days, $size) as $chunk) {
            $first = $chunk[0];
            $last = $chunk[array_key_last($chunk)];
            $buckets[] = [
                'label' => $size === 1 ? $first['day'] : $first['date'],
                'date' => $first['date'].(count($chunk) > 1 ? ' – '.$last['date'] : ''),
                'amount' => array_sum(array_column($chunk, 'amount')),
            ];
        }

        return $buckets;
    }

    private function formatDateRange(CarbonImmutable $start, CarbonImmutable $end): string
    {
        return $start->locale(app()->getLocale())->translatedFormat('j M')
            .($start->eq($end) ? '' : ' – '.$end->locale(app()->getLocale())->translatedFormat('j M'));
    }

    private function governorateCodes(array $regions): array
    {
        $aliases = [
            'JO-AJ' => ['ajlun', 'عجلون'],
            'JO-AM' => ['al asimah', 'capital', 'عمان', 'عمّان', 'العاصمة'],
            'JO-AQ' => ['aqabah', 'al aqabah', 'العقبة'],
            'JO-BA' => ['al balqa', 'salt', 'al salt', 'البلقاء', 'السلط'],
            'JO-IR' => ['إربد', 'اربد'],
            'JO-JA' => ['jarash', 'جرش'],
            'JO-KA' => ['al karak', 'الكرك'],
            'JO-MN' => ['maan', 'معان'],
            'JO-MD' => ['مادبا', 'مأدبا'],
            'JO-MA' => ['al mafraq', 'المفرق'],
            'JO-AT' => ['at tafilah', 'tafileh', 'الطفيلة'],
            'JO-AZ' => ['az zarqa', 'الزرقاء'],
        ];

        $codes = [];
        foreach ($regions as $code => $region) {
            foreach ([$region['name'], ...$aliases[$code]] as $name) {
                $codes[Str::lower($name)] = $code;
            }
        }

        return $codes;
    }

    private function venueMap(array $map, array $codes, ?int $ownerId): array
    {
        foreach ($map['regions'] as &$region) {
            $region['total'] = 0;
            $region['pending'] = 0;
        }
        unset($region);
        $map['unassigned'] = 0;
        $venues = Venue::query()
            ->when($ownerId !== null, fn ($query) => $query->where('owner_id', $ownerId))
            ->selectRaw('address, status, COUNT(*) as total')
            ->groupBy('address', 'status')->cursor();

        foreach ($venues as $venue) {
            $code = $this->governorateCode($venue->address ?? '', $codes);
            if ($code === null) {
                $map['unassigned'] += $venue->total;
                continue;
            }

            $map['regions'][$code]['total'] += $venue->total;
            $map['regions'][$code]['pending'] += $venue->status === 'pending' ? $venue->total : 0;
        }

        return $map;
    }

    private function governorateCode(string $address, array $codes): ?string
    {
        $addressParts = preg_split('/[,،]/u', Str::lower($address));

        foreach (array_reverse($addressParts) as $part) {
            $name = trim(Str::replace(['’', '‘', '`', ' governorate', 'محافظة '], ["'", "'", "'", '', ''], $part));
            if (isset($codes[$name])) {
                return $codes[$name];
            }
        }

        return null;
    }
}
