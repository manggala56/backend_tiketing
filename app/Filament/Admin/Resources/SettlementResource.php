<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SettlementResource\Pages;
use App\Models\Settlement;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SettlementResource extends Resource
{
    protected static ?string $model = Settlement::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Mitra & Keuangan';

    protected static ?string $navigationLabel = 'Settlement PO';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()->where('status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('settlement_code')->disabled(),
            Forms\Components\Select::make('status')
                ->options([
                    'draft' => 'Draft',
                    'pending' => 'Pending',
                    'paid' => 'Paid',
                ])
                ->required(),
            Forms\Components\FileUpload::make('transfer_proof_path')
                ->label('Bukti Transfer')
                ->disk('public')
                ->directory('settlement-proofs')
                ->image(),
            Forms\Components\Textarea::make('notes')->label('Catatan'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('settlement_code')->label('Kode')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('busOperator.name')->label('Mitra PO')->searchable(),
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->placeholder('Semua')->badge(),
                Tables\Columns\TextColumn::make('period_start')->label('Mulai')->date('d M Y'),
                Tables\Columns\TextColumn::make('period_end')->label('Selesai')->date('d M Y'),
                Tables\Columns\TextColumn::make('total_bookings')->label('Tiket')->alignCenter(),
                Tables\Columns\TextColumn::make('gross_amount')->label('Bruto')->money('IDR'),
                Tables\Columns\TextColumn::make('platform_fee_total')->label('Fee')->money('IDR'),
                Tables\Columns\TextColumn::make('net_po_amount')->label('Net PO')->money('IDR'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_paid')
                    ->label('Mark as Paid')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Settlement $record): bool => $record->status !== 'paid')
                    ->form([
                        Forms\Components\FileUpload::make('transfer_proof_path')
                            ->label('Unggah Bukti Transfer')
                            ->disk('public')
                            ->directory('settlement-proofs')
                            ->required(),
                        Forms\Components\Textarea::make('notes')->label('Catatan Transfer'),
                    ])
                    ->action(function (Settlement $record, array $data): void {
                        $record->update([
                            'status' => 'paid',
                            'transfer_proof_path' => $data['transfer_proof_path'],
                            'paid_at' => now(),
                            'notes' => $data['notes'] ?? $record->notes,
                        ]);

                        Notification::make()
                            ->title("Settlement {$record->settlement_code} ditandai lunas.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettlements::route('/'),
            'edit' => Pages\EditSettlement::route('/{record}/edit'),
        ];
    }
}
