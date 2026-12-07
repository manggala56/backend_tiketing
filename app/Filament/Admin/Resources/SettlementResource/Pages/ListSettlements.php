<?php

namespace App\Filament\Admin\Resources\SettlementResource\Pages;

use App\Filament\Admin\Resources\SettlementResource;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BusOperator;
use App\Models\Settlement;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ListSettlements extends ListRecords
{
    protected static string $resource = SettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate_settlement')
                ->label('Generate Settlement')
                ->icon('heroicon-o-calculator')
                ->color('primary')
                ->form([
                    Forms\Components\Select::make('bus_operator_id')
                        ->label('Mitra PO')
                        ->options(fn () => BusOperator::query()->pluck('name', 'id'))
                        ->required(),
                    Forms\Components\Select::make('airport_id')
                        ->label('Bandara (Opsional)')
                        ->options(fn () => Airport::query()->pluck('name', 'id'))
                        ->nullable(),
                    Forms\Components\DatePicker::make('period_start')
                        ->label('Periode Mulai')
                        ->required(),
                    Forms\Components\DatePicker::make('period_end')
                        ->label('Periode Selesai')
                        ->required(),
                    Forms\Components\Textarea::make('notes')->label('Catatan'),
                ])
                ->action(function (array $data): void {
                    $settlement = DB::transaction(function () use ($data): ?Settlement {
                        $query = Booking::query()
                            ->where('bus_operator_id', $data['bus_operator_id'])
                            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
                            ->whereNull('settlement_id')
                            ->whereDate('paid_at', '>=', $data['period_start'])
                            ->whereDate('paid_at', '<=', $data['period_end']);

                        if (! empty($data['airport_id'])) {
                            $query->where('airport_id', $data['airport_id']);
                        }

                        $bookings = $query->lockForUpdate()->get();
                        if ($bookings->isEmpty()) {
                            return null;
                        }

                        $settlement = Settlement::create([
                            'settlement_code' => 'STL-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                            'bus_operator_id' => $data['bus_operator_id'],
                            'airport_id' => $data['airport_id'] ?? null,
                            'period_start' => $data['period_start'],
                            'period_end' => $data['period_end'],
                            'total_bookings' => $bookings->count(),
                            'gross_amount' => (int) $bookings->sum('total_amount'),
                            'platform_fee_total' => (int) $bookings->sum('platform_fee'),
                            'net_po_amount' => (int) $bookings->sum('net_po_amount'),
                            'status' => 'pending',
                            'created_by' => auth()->id(),
                            'notes' => $data['notes'] ?? null,
                        ]);

                        Booking::query()
                            ->whereIn('id', $bookings->pluck('id'))
                            ->update(['settlement_id' => $settlement->id]);

                        return $settlement;
                    });

                    if (! $settlement) {
                        Notification::make()
                            ->title('Tidak ada transaksi unsettled pada periode tersebut.')
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title("Settlement {$settlement->settlement_code} berhasil dibuat ({$settlement->total_bookings} tiket).")
                        ->success()
                        ->send();
                }),
        ];
    }
}
