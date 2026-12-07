<?php

namespace App\Filament\Mitra\Widgets;

use App\Models\Booking;
use Filament\Widgets\ChartWidget;

class MitraRevenueChart extends ChartWidget
{
    protected static ?string $heading = 'Pendapatan Bersih PO (7 Hari Terakhir)';

    protected static ?int $sort = 3;

    protected static ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $operatorId = auth()->user()?->bus_operator_id ?? 0;

        $bookings = Booking::query()
            ->where('bus_operator_id', $operatorId)
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at', 'net_po_amount']);

        $labels = [];
        $totals = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateKey = $day->toDateString();
            $labels[] = $day->format('d M');
            $totals[] = (int) $bookings
                ->filter(fn (Booking $b): bool => $b->created_at?->toDateString() === $dateKey)
                ->sum('net_po_amount');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Net PO (IDR)',
                    'data' => $totals,
                    'backgroundColor' => '#1D4ED8',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
