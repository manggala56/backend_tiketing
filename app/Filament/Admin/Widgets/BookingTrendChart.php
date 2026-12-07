<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Booking;
use App\Models\User;
use Filament\Widgets\ChartWidget;

class BookingTrendChart extends ChartWidget
{
    protected static ?string $heading = 'Tren Penjualan Tiket (7 Hari Terakhir)';

    protected static ?int $sort = 3;

    protected static ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $airportId = ($user instanceof User && $user->isLocalAdmin()) ? $user->airport_id : null;

        $bookings = Booking::query()
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->when($airportId !== null, fn ($q) => $q->where('airport_id', $airportId))
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at']);

        $labels = [];
        $counts = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateKey = $day->toDateString();
            $labels[] = $day->format('d M');
            $counts[] = $bookings->filter(fn (Booking $b): bool => $b->created_at?->toDateString() === $dateKey)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Tiket Terjual',
                    'data' => $counts,
                    'borderColor' => '#1D4ED8',
                    'backgroundColor' => 'rgba(29, 78, 216, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
