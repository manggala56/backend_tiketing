<?php

namespace App\Filament\Teknisi\Widgets;

use App\Models\Kiosk;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeknisiStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $airportId = auth()->user()?->airport_id ?? 0;

        $kiosks = Kiosk::query()->where('airport_id', $airportId)->get();
        $onlineCount = $kiosks->filter(fn (Kiosk $k): bool => $k->isOnline())->count();
        $lowPaperCount = $kiosks->filter(fn (Kiosk $k): bool => (float) $k->paper_remaining_pct < 20.0)->count();
        $maintenanceCount = $kiosks->filter(fn (Kiosk $k): bool => $k->is_maintenance)->count();

        return [
            Stat::make('Kiosk Online', "{$onlineCount} / {$kiosks->count()}")
                ->description('Heartbeat aktif di bandara tugas')
                ->descriptionIcon('heroicon-m-signal')
                ->color($onlineCount === $kiosks->count() && $kiosks->count() > 0 ? 'success' : 'warning'),
            Stat::make('Kertas Menipis (<20%)', (string) $lowPaperCount)
                ->description($lowPaperCount > 0 ? 'Perlu refill thermal 80mm segera' : 'Semua stok kertas aman')
                ->descriptionIcon($lowPaperCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-document-check')
                ->color($lowPaperCount > 0 ? 'danger' : 'success'),
            Stat::make('Mode Maintenance', (string) $maintenanceCount)
                ->description('Sedang dalam perawatan lapangan')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($maintenanceCount > 0 ? 'warning' : 'gray'),
        ];
    }
}
