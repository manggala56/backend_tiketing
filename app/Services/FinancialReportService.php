<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BusOperator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FinancialReportService
{
    public function filteredBookingsQuery(
        string $dateFrom,
        string $dateTo,
        ?int $airportId = null,
        ?int $busOperatorId = null,
        string $paymentMethod = 'all'
    ): Builder {
        $from = Carbon::parse($dateFrom)->startOfDay();
        $to = Carbon::parse($dateTo)->endOfDay();

        return Booking::query()
            ->with(['airport', 'busOperator', 'schedule.route', 'schedule.busClass', 'settlement'])
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->where(function (Builder $query) use ($from, $to): void {
                $query->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function (Builder $fallback) use ($from, $to): void {
                        $fallback->whereNull('paid_at')
                            ->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->when($airportId !== null, fn (Builder $q) => $q->where('airport_id', $airportId))
            ->when($busOperatorId !== null, fn (Builder $q) => $q->where('bus_operator_id', $busOperatorId))
            ->when(in_array($paymentMethod, ['qris', 'edc'], true), fn (Builder $q) => $q->where('payment_method', $paymentMethod));
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, mixed>
     */
    public function summarize(Collection $bookings): array
    {
        $gross = (int) $bookings->sum('total_amount');
        $ticketSubtotal = (int) $bookings->sum('ticket_subtotal');
        $baggageSubtotal = (int) $bookings->sum('baggage_subtotal');
        $platformFee = (int) $bookings->sum('platform_fee');
        $netPo = (int) $bookings->sum('net_po_amount');
        $settledAmount = (int) $bookings->whereNotNull('settlement_id')->sum('net_po_amount');
        $unsettledAmount = (int) $bookings->whereNull('settlement_id')->sum('net_po_amount');

        $effectiveRate = $gross > 0 ? round(($platformFee / $gross) * 100, 2) : 0.0;

        $paymentMethods = ['qris', 'edc'];
        $paymentBreakdown = [];
        foreach ($paymentMethods as $method) {
            $subset = $bookings->where('payment_method', $method);
            $methodGross = (int) $subset->sum('total_amount');
            $paymentBreakdown[$method] = [
                'label' => strtoupper($method),
                'count' => $subset->count(),
                'pax' => (int) $subset->sum('pax_count'),
                'gross' => $methodGross,
                'share_pct' => $gross > 0 ? round(($methodGross / $gross) * 100, 1) : 0.0,
            ];
        }

        return [
            'total_bookings' => $bookings->count(),
            'total_pax' => (int) $bookings->sum('pax_count'),
            'gross_amount' => $gross,
            'ticket_subtotal' => $ticketSubtotal,
            'baggage_subtotal' => $baggageSubtotal,
            'platform_fee' => $platformFee,
            'effective_commission_pct' => $effectiveRate,
            'net_po_amount' => $netPo,
            'settled_net_amount' => $settledAmount,
            'unsettled_net_amount' => $unsettledAmount,
            'payment_breakdown' => $paymentBreakdown,
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    public function breakdownByOperator(Collection $bookings): array
    {
        return $bookings
            ->groupBy('bus_operator_id')
            ->map(function (Collection $group): array {
                /** @var BusOperator|null $operator */
                $operator = $group->first()?->busOperator;

                $commissionRule = $operator
                    ? ($operator->commission_type === 'percentage'
                        ? rtrim(rtrim(number_format((float) $operator->commission_value, 2), '0'), '.').'%'
                        : 'Flat Rp '.number_format((float) $operator->commission_value, 0, ',', '.'))
                    : '-';

                return [
                    'operator_id' => $operator?->id,
                    'operator_code' => $operator?->code ?? '-',
                    'operator_name' => $operator?->name ?? 'Unknown',
                    'commission_rule' => $commissionRule,
                    'bookings_count' => $group->count(),
                    'pax_count' => (int) $group->sum('pax_count'),
                    'gross_amount' => (int) $group->sum('total_amount'),
                    'platform_fee' => (int) $group->sum('platform_fee'),
                    'net_po_amount' => (int) $group->sum('net_po_amount'),
                    'settled_net' => (int) $group->whereNotNull('settlement_id')->sum('net_po_amount'),
                    'unsettled_net' => (int) $group->whereNull('settlement_id')->sum('net_po_amount'),
                ];
            })
            ->sortByDesc('gross_amount')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    public function breakdownByRouteAndClass(Collection $bookings): array
    {
        return $bookings
            ->groupBy(fn (Booking $b): string => ($b->schedule?->route_id ?? 0).'-'.($b->schedule?->bus_class_id ?? 0))
            ->map(function (Collection $group): array {
                /** @var Booking|null $sample */
                $sample = $group->first();

                return [
                    'airport_code' => $sample?->airport?->code ?? '-',
                    'route_name' => $sample?->schedule?->route?->destination_name ?? '-',
                    'bus_class' => $sample?->schedule?->busClass?->name ?? '-',
                    'bookings_count' => $group->count(),
                    'pax_count' => (int) $group->sum('pax_count'),
                    'gross_amount' => (int) $group->sum('total_amount'),
                    'platform_fee' => (int) $group->sum('platform_fee'),
                    'net_po_amount' => (int) $group->sum('net_po_amount'),
                ];
            })
            ->sortByDesc('gross_amount')
            ->values()
            ->all();
    }
}
