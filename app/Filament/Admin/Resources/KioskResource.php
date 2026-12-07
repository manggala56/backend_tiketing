<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\KioskResource\Pages;
use App\Models\Kiosk;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KioskResource extends Resource
{
    protected static ?string $model = Kiosk::class;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected static ?string $navigationGroup = 'Operasional Kiosk';

    protected static ?string $navigationLabel = 'Mesin Kiosk';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $kiosks = static::getEloquentQuery()->get();
        if ($kiosks->isEmpty()) {
            return null;
        }

        $alertCount = $kiosks->filter(
            fn (Kiosk $k): bool => ! $k->isOnline() || (float) $k->paper_remaining_pct < 20.0
        )->count();

        if ($alertCount > 0) {
            return (string) $alertCount.' alert';
        }

        return $kiosks->count().' ok';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $hasAlert = static::getEloquentQuery()->get()->contains(
            fn (Kiosk $k): bool => ! $k->isOnline() || (float) $k->paper_remaining_pct < 20.0
        );

        return $hasAlert ? 'danger' : 'success';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && $user->isLocalAdmin()) {
            $query->where('airport_id', $user->airport_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = auth()->user();
        $isLocalAdmin = $user instanceof User && $user->isLocalAdmin();

        return $form->schema([
            Forms\Components\Section::make('Identitas Perangkat')->columns(2)->schema([
                Forms\Components\Select::make('airport_id')
                    ->label('Bandara')
                    ->relationship('airport', 'name')
                    ->default(fn () => $isLocalAdmin ? $user->airport_id : null)
                    ->disabled($isLocalAdmin)
                    ->dehydrated()
                    ->required(),
                Forms\Components\TextInput::make('device_code')
                    ->label('Kode Perangkat (X-Kiosk-Code)')
                    ->required()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('terminal_zone')
                    ->label('Zona Terminal')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_maintenance')
                    ->label('Mode Perawatan')
                    ->default(false),
            ]),
            Forms\Components\Section::make('Display Config')->columns(2)->schema([
                Forms\Components\Select::make('display_config.aspect_ratio')
                    ->label('Aspect Ratio')
                    ->options([
                        '9:16' => '9:16 (Portrait Full)',
                        '4:5' => '4:5 (Compact Portrait)',
                        'custom' => 'Custom',
                    ])
                    ->default('9:16')
                    ->required(),
                Forms\Components\TextInput::make('display_config.ui_scale')
                    ->label('UI Scale')
                    ->numeric()
                    ->step('0.05')
                    ->minValue(0.85)
                    ->maxValue(1.25)
                    ->default(1.0)
                    ->required(),
                Forms\Components\TextInput::make('display_config.safe_top_offset')
                    ->label('Safe Top Offset (px)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(200)
                    ->default(0)
                    ->required(),
                Forms\Components\Select::make('display_config.default_locale')
                    ->label('Bahasa Default')
                    ->options([
                        'id' => 'Bahasa Indonesia',
                        'en' => 'English',
                    ])
                    ->default('id')
                    ->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('30s')
            ->columns([
                Tables\Columns\TextColumn::make('device_code')->label('Kode Kiosk')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->badge()->sortable(),
                Tables\Columns\TextColumn::make('terminal_zone')->label('Zona')->searchable()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('online_status')
                    ->label('Koneksi')
                    ->state(fn (Kiosk $record): string => $record->isOnline() ? 'Online' : 'Offline')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('paper_remaining_pct')
                    ->label('Kertas')
                    ->formatStateUsing(fn ($state): string => ((int) round((float) $state)).'%')
                    ->badge()
                    ->color(fn ($state): string => match (true) {
                        (float) $state < 20 => 'danger',
                        (float) $state < 40 => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('printer_status')->label('Printer')->badge()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('edc_status')->label('EDC')->badge()->visibleFrom('md'),
                Tables\Columns\IconColumn::make('is_maintenance')->label('Maintenance')->boolean()->visibleFrom('md'),
            ])
            ->actions([
                Tables\Actions\Action::make('rotate_token')
                    ->label('Rotate API Token')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Kiosk $record): void {
                        $generated = Kiosk::generateToken();
                        $record->update(['api_token_hash' => $generated['hash']]);

                        Notification::make()
                            ->title("API Token Baru ({$record->device_code})")
                            ->body("Simpan token ini sekarang (hanya tampil sekali): {$generated['plain']}")
                            ->warning()
                            ->persistent()
                            ->send();
                    }),
                Tables\Actions\Action::make('toggle_maintenance')
                    ->label(fn (Kiosk $record): string => $record->is_maintenance ? 'Aktifkan' : 'Maintenance')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color(fn (Kiosk $record): string => $record->is_maintenance ? 'success' : 'danger')
                    ->action(function (Kiosk $record): void {
                        $record->update([
                            'is_maintenance' => ! $record->is_maintenance,
                            'config_updated_at' => now(),
                        ]);
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKiosks::route('/'),
            'create' => Pages\CreateKiosk::route('/create'),
            'edit' => Pages\EditKiosk::route('/{record}/edit'),
        ];
    }
}
