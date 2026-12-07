<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Booking;
use App\Models\Kiosk;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = auth()->user();
        $airportId = ($user instanceof User && $user->isLocalAdmin()) ? $user->airport_id : null;

        $bookingQuery = Booking::query()
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->whereDate('created_at', today());

        $kioskQuery = Kiosk::query();

        if ($airportId !== null) {
            $bookingQuery->where('airport_id', $airportId);
            $kioskQuery->where('airport_id', $airportId);
        }

        $todayCount = (clone $bookingQuery)->count();
        $todayRevenue = (int) (clone $bookingQuery)->sum('total_amount');

        $kiosks = $kioskQuery->get();
        $onlineCount = $kiosks->filter(fn (Kiosk $k): bool => $k->isOnline())->count();
        $lowPaperCount = $kiosks->filter(fn (Kiosk $k): bool => (float) $k->paper_remaining_pct < 20.0)->count();

        $sparkCounts = [];
        $sparkRevenue = [];
        $recentBookings = Booking::query()
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->when($airportId !== null, fn ($q) => $q->where('airport_id', $airportId))
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at', 'total_amount']);

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $dayRows = $recentBookings->filter(fn (Booking $b): bool => $b->created_at?->toDateString() === $date);
            $sparkCounts[] = $dayRows->count();
            $sparkRevenue[] = (int) round($dayRows->sum('total_amount') / 1000);
        }

        return [
            Stat::make('Tiket Terjual Hari Ini', number_format($todayCount))
                ->description('Status paid & printed hari ini')
                ->descriptionIcon('heroicon-m-ticket')
                ->chart($sparkCounts)
                ->color('primary'),
            Stat::make('Omzet Hari Ini', 'Rp '.number_format($todayRevenue, 0, ',', '.'))
                ->description('Akumulasi transaksi terkonfirmasi')
                ->descriptionIcon('heroicon-m-banknotes')
                ->chart($sparkRevenue)
                ->color('success'),
            Stat::make('Kiosk Online', "{$onlineCount} / {$kiosks->count()}")
                ->description('Heartbeat aktif dalam 3 menit')
                ->descriptionIcon('heroicon-m-signal')
                ->color($onlineCount === $kiosks->count() && $kiosks->count() > 0 ? 'success' : 'warning'),
            Stat::make('Alert Kertas (<20%)', (string) $lowPaperCount)
                ->description($lowPaperCount > 0 ? 'Segera refill thermal 80mm' : 'Semua roll kertas aman')
                ->descriptionIcon($lowPaperCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-badge')
                ->color($lowPaperCount > 0 ? 'danger' : 'success'),
        ];
    }
}
