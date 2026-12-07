<?php

namespace App\Filament\Teknisi\Resources;

use App\Filament\Teknisi\Resources\TeknisiKioskLogResource\Pages;
use App\Models\Kiosk;
use App\Models\KioskLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeknisiKioskLogResource extends Resource
{
    protected static ?string $model = KioskLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench';

    protected static ?string $navigationGroup = 'Monitoring Lapangan';

    protected static ?string $navigationLabel = 'Laporan Perbaikan';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $airportId = auth()->user()?->airport_id ?? 0;

        return parent::getEloquentQuery()
            ->with(['kiosk', 'user'])
            ->whereHas('kiosk', fn (Builder $query) => $query->where('airport_id', $airportId));
    }

    public static function form(Form $form): Form
    {
        $airportId = auth()->user()?->airport_id ?? 0;

        return $form->schema([
            Forms\Components\Section::make('Detail Laporan Lapangan')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Forms\Components\Select::make('kiosk_id')
                        ->label('Mesin Kiosk')
                        ->options(fn () => Kiosk::query()
                            ->where('airport_id', $airportId)
                            ->pluck('device_code', 'id'))
                        ->required(),
                    Forms\Components\Select::make('action_type')
                        ->label('Jenis Aksi')
                        ->options([
                            'refill_paper' => 'Isi Ulang Kertas (Refill Paper)',
                            'calibration' => 'Kalibrasi Layar / Bahasa',
                            'repair' => 'Perbaikan Hardware',
                            'error' => 'Laporan Kerusakan / Error',
                        ])
                        ->required(),
                    Forms\Components\Textarea::make('notes')
                        ->label('Catatan Perbaikan')
                        ->rows(4)
                        ->columnSpanFull()
                        ->required(),
                    Forms\Components\FileUpload::make('photo_path')
                        ->label('Foto Dokumentasi')
                        ->disk('public')
                        ->directory('kiosk-maintenance-photos')
                        ->image()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('kiosk.device_code')->label('Kode Kiosk')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('action_type')->label('Aksi')->badge(),
                Tables\Columns\TextColumn::make('notes')->label('Catatan')->limit(45)->wrap(),
                Tables\Columns\TextColumn::make('user.name')->label('Teknisi')->placeholder('Sistem')->visibleFrom('md'),
                Tables\Columns\ImageColumn::make('photo_path')->label('Foto')->disk('public')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable()->visibleFrom('md'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->button(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeknisiKioskLogs::route('/'),
            'create' => Pages\CreateTeknisiKioskLog::route('/create'),
            'edit' => Pages\EditTeknisiKioskLog::route('/{record}/edit'),
        ];
    }
}
