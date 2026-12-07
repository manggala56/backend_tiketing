<?php

namespace App\Filament\Mitra\Pages;

use App\Models\BusOperator;
use App\Models\User;
use App\Services\FinancialReportService;
use Filament\Actions\Action;
use Filament\Pages\Page;

class MitraFinancialReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'Keuangan Mitra';

    protected static ?string $navigationLabel = 'Laporan Keuangan PO';

    protected static ?string $title = 'Laporan Keuangan & Potongan Komisi';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.mitra.pages.mitra-financial-report';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $paymentMethod = 'all';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->is_active
            && $user->isPoAdmin()
            && $user->bus_operator_id !== null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Ekspor CSV Laporan PO')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    public function exportCsv()
    {
        $data = $this->getReportData();
        $code = $data['operator']?->code ?? 'PO';
        $filename = "laporan-po-{$code}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['LAPORAN KEUANGAN MITRA PO', $data['operator']?->name ?? '-']);
            fputcsv($handle, ['Skema Komisi', $data['commissionRule']]);
            fputcsv($handle, ['Periode', $this->dateFrom.' s/d '.$this->dateTo]);
            fputcsv($handle, ['Bruto', $data['summary']['gross_amount'], 'Komisi Platform', $data['summary']['platform_fee'], 'Net PO', $data['summary']['net_po_amount']]);
            fputcsv($handle, []);

            fputcsv($handle, ['REKAP PER RUTE & KELAS']);
            fputcsv($handle, ['Bandara', 'Rute', 'Kelas', 'Transaksi', 'Pax', 'Bruto (IDR)', 'Komisi Platform (IDR)', 'Net PO (IDR)']);
            foreach ($data['routeRows'] as $row) {
                fputcsv($handle, [
                    $row['airport_code'],
                    $row['route_name'],
                    $row['bus_class'],
                    $row['bookings_count'],
                    $row['pax_count'],
                    $row['gross_amount'],
                    $row['platform_fee'],
                    $row['net_po_amount'],
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['RINCIAN TRANSAKSI']);
            fputcsv($handle, ['Kode Booking', 'Bandara', 'Rute', 'Penumpang', 'Metode', 'Total Bayar', 'Komisi Platform', 'Net PO', 'Settlement']);
            foreach ($data['bookings'] as $booking) {
                fputcsv($handle, [
                    $booking->booking_code,
                    $booking->airport?->code ?? '-',
                    $booking->schedule?->route?->destination_name ?? '-',
                    $booking->customer_name,
                    strtoupper($booking->payment_method),
                    $booking->total_amount,
                    $booking->platform_fee,
                    $booking->net_po_amount,
                    $booking->settlement?->settlement_code ?? 'Belum Dicairkan',
                ]);
            }

            fclose($handle);
        }, $filename);
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(): array
    {
        $operatorId = auth()->user()?->bus_operator_id ?? 0;
        $operator = BusOperator::query()->find($operatorId);

        $commissionRule = $operator
            ? ($operator->commission_type === 'percentage'
                ? rtrim(rtrim(number_format((float) $operator->commission_value, 2), '0'), '.').'% per transaksi'
                : 'Flat Rp '.number_format((float) $operator->commission_value, 0, ',', '.').' per transaksi')
            : '-';

        $service = app(FinancialReportService::class);
        $bookings = $service->filteredBookingsQuery(
            $this->dateFrom ?: now()->startOfMonth()->toDateString(),
            $this->dateTo ?: now()->toDateString(),
            null,
            $operatorId,
            $this->paymentMethod
        )->latest('created_at')->get();

        return [
            'operator' => $operator,
            'commissionRule' => $commissionRule,
            'summary' => $service->summarize($bookings),
            'routeRows' => $service->breakdownByRouteAndClass($bookings),
            'bookings' => $bookings,
        ];
    }
}
