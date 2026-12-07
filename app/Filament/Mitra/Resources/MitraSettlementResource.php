<?php

namespace App\Filament\Mitra\Resources;

use App\Filament\Mitra\Resources\MitraSettlementResource\Pages;
use App\Models\Settlement;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MitraSettlementResource extends Resource
{
    protected static ?string $model = Settlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Keuangan Mitra';

    protected static ?string $navigationLabel = 'Riwayat Settlement';

    protected static ?int $navigationSort = 1;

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
            ->where('bus_operator_id', auth()->user()?->bus_operator_id ?? 0);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('settlement_code')->label('Kode Settlement')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->placeholder('Semua')->badge(),
                Tables\Columns\TextColumn::make('period_start')->label('Mulai')->date('d M Y'),
                Tables\Columns\TextColumn::make('period_end')->label('Selesai')->date('d M Y'),
                Tables\Columns\TextColumn::make('total_bookings')->label('Tiket')->alignCenter(),
                Tables\Columns\TextColumn::make('gross_amount')->label('Pendapatan Kotor')->money('IDR'),
                Tables\Columns\TextColumn::make('platform_fee_total')->label('Platform Fee')->money('IDR'),
                Tables\Columns\TextColumn::make('net_po_amount')->label('Pendapatan Bersih')->money('IDR'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('paid_at')->label('Tanggal Cair')->dateTime('d M Y H:i')->placeholder('-'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMitraSettlements::route('/'),
        ];
    }
}
