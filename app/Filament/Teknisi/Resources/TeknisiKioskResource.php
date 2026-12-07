<?php

namespace App\Filament\Teknisi\Resources;

use App\Filament\Teknisi\Resources\TeknisiKioskResource\Pages;
use App\Models\Kiosk;
use App\Models\KioskLog;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TeknisiKioskResource extends Resource
{
    protected static ?string $model = Kiosk::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'Monitoring Lapangan';

    protected static ?string $navigationLabel = 'Status Mesin Kiosk';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $attention = static::getEloquentQuery()->get()->filter(
            fn (Kiosk $k): bool => ! $k->isOnline() || (float) $k->paper_remaining_pct < 20.0
        )->count();

        return $attention > 0 ? (string) $attention : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['airport'])
            ->where('airport_id', auth()->user()?->airport_id ?? 0);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->columns([
                Tables\Columns\Layout\Split::make([
                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\TextColumn::make('device_code')
                            ->label('Kode Kiosk')
                            ->weight('bold')
                            ->size('md')
                            ->searchable()
                            ->sortable(),
                        Tables\Columns\TextColumn::make('terminal_zone')
                            ->label('Zona Terminal')
                            ->color('gray')
                            ->size('sm')
                            ->searchable(),
                    ])->space(1),

                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\TextColumn::make('online_status')
                            ->label('Status')
                            ->state(fn (Kiosk $record): string => $record->isOnline() ? 'Online' : 'Offline')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'danger'),
                        Tables\Columns\TextColumn::make('maintenance_badge')
                            ->state(fn (Kiosk $record): string => $record->is_maintenance ? 'Maintenance Aktif' : 'Operasional')
                            ->badge()
                            ->color(fn (Kiosk $record): string => $record->is_maintenance ? 'warning' : 'gray'),
                    ])->space(1),

                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\TextColumn::make('paper_remaining_pct')
                            ->label('Sisa Kertas')
                            ->formatStateUsing(fn ($state): string => 'Kertas '.((int) round((float) $state)).'%')
                            ->badge()
                            ->color(fn ($state): string => match (true) {
                                (float) $state < 20 => 'danger',
                                (float) $state < 40 => 'warning',
                                default => 'success',
                            }),
                        Tables\Columns\TextColumn::make('hardware_summary')
                            ->state(fn (Kiosk $record): string => 'Printer: '.strtoupper($record->printer_status).' • EDC: '.strtoupper($record->edc_status))
                            ->size('xs')
                            ->color('gray'),
                    ])->space(1),

                    Tables\Columns\TextColumn::make('last_heartbeat_at')
                        ->label('Heartbeat')
                        ->since()
                        ->placeholder('Belum ada heartbeat')
                        ->size('xs')
                        ->color('gray'),
                ])->from('md'),
            ])
            ->actions([
                Tables\Actions\Action::make('refill_paper')
                    ->label('Reset Roll Kertas')
                    ->button()
                    ->icon('heroicon-o-document-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Kiosk $record): void {
                        DB::transaction(function () use ($record): void {
                            $record->update([
                                'paper_remaining_pct' => 100.00,
                                'printer_status' => 'ok',
                            ]);

                            KioskLog::create([
                                'kiosk_id' => $record->id,
                                'user_id' => auth()->id(),
                                'action_type' => 'refill_paper',
                                'notes' => 'Reset roll kertas thermal 80mm baru dari portal teknisi.',
                            ]);
                        });

                        Notification::make()
                            ->title("Roll kertas {$record->device_code} direset ke 100%.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('toggle_maintenance')
                    ->label(fn (Kiosk $record): string => $record->is_maintenance ? 'Keluar Maintenance' : 'Maintenance')
                    ->button()
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color(fn (Kiosk $record): string => $record->is_maintenance ? 'success' : 'warning')
                    ->action(function (Kiosk $record): void {
                        $record->update([
                            'is_maintenance' => ! $record->is_maintenance,
                            'config_updated_at' => now(),
                        ]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeknisiKiosks::route('/'),
        ];
    }
}
