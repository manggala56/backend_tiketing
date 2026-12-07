<?php

namespace App\Filament\Mitra\Widgets;

use App\Models\Booking;
use App\Models\Schedule;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MitraStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $operatorId = auth()->user()?->bus_operator_id ?? 0;

        $todayBookings = Booking::query()
            ->where('bus_operator_id', $operatorId)
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->whereDate('created_at', today());

        $totalPaxToday = (int) (clone $todayBookings)->sum('pax_count');
        $grossRevenueToday = (int) (clone $todayBookings)->sum('total_amount');
        $netRevenueToday = (int) (clone $todayBookings)->sum('net_po_amount');
        $upcomingSchedules = Schedule::query()
            ->where('bus_operator_id', $operatorId)
            ->where('status', 'scheduled')
            ->where('departure_time', '>', now())
            ->count();

        $recentBookings = Booking::query()
            ->where('bus_operator_id', $operatorId)
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at', 'pax_count', 'net_po_amount']);

        $sparkPax = [];
        $sparkNet = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $dayRows = $recentBookings->filter(fn (Booking $b): bool => $b->created_at?->toDateString() === $date);
            $sparkPax[] = (int) $dayRows->sum('pax_count');
            $sparkNet[] = (int) round($dayRows->sum('net_po_amount') / 1000);
        }

        return [
            Stat::make('Penumpang Hari Ini', number_format($totalPaxToday))
                ->description('Tiket terbayar & tercetak')
                ->descriptionIcon('heroicon-m-users')
                ->chart($sparkPax)
                ->color('primary'),
            Stat::make('Pendapatan Kotor', 'Rp '.number_format($grossRevenueToday, 0, ',', '.'))
                ->description('Omzet tiket & bagasi hari ini')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('info'),
            Stat::make('Pendapatan Bersih (Net PO)', 'Rp '.number_format($netRevenueToday, 0, ',', '.'))
                ->description('Setelah komisi platform')
                ->descriptionIcon('heroicon-m-banknotes')
                ->chart($sparkNet)
                ->color('success'),
            Stat::make('Jadwal Aktif Mendatang', (string) $upcomingSchedules)
                ->description('Keberangkatan terjadwal')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('warning'),
        ];
    }
}
