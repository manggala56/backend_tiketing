<?php

namespace App\Filament\Admin\Pages;

use App\Models\Airport;
use App\Models\BusOperator;
use App\Models\User;
use App\Services\FinancialReportService;
use Filament\Actions\Action;
use Filament\Pages\Page;

class FinancialReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'Mitra & Keuangan';

    protected static ?string $navigationLabel = 'Laporan Keuangan';

    protected static ?string $title = 'Laporan Keuangan & Komisi Platform';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.admin.pages.financial-report';

    public string $dateFrom = '';

    public string $dateTo = '';

    public ?int $airportId = null;

    public ?int $busOperatorId = null;

    public string $paymentMethod = 'all';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();

        $user = auth()->user();
        if ($user instanceof User && $user->isLocalAdmin()) {
            $this->airportId = $user->airport_id;
        }
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->is_active
            && in_array($user->role, [User::ROLE_SUPER_ADMIN, User::ROLE_LOCAL_ADMIN], true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Ekspor CSV Laporan')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    public function exportCsv()
    {
        $data = $this->getReportData();
        $filename = 'laporan-keuangan-kilatz-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['LAPORAN KEUANGAN & KOMISI PLATFORM KILATZ']);
            fputcsv($handle, ['Periode', $this->dateFrom.' s/d '.$this->dateTo]);
            fputcsv($handle, ['Total Tiket', $data['summary']['total_bookings'], 'Total Pax', $data['summary']['total_pax']]);
            fputcsv($handle, ['Gross Revenue', $data['summary']['gross_amount'], 'Komisi Platform', $data['summary']['platform_fee'], 'Net PO', $data['summary']['net_po_amount']]);
            fputcsv($handle, []);

            fputcsv($handle, ['REKAP KOMISI PER MITRA PO']);
            fputcsv($handle, ['Kode PO', 'Nama PO', 'Skema Komisi', 'Transaksi', 'Pax', 'Bruto (IDR)', 'Komisi Platform (IDR)', 'Net PO (IDR)', 'Settled (IDR)', 'Unsettled (IDR)']);
            foreach ($data['operatorRows'] as $row) {
                fputcsv($handle, [
                    $row['operator_code'],
                    $row['operator_name'],
                    $row['commission_rule'],
                    $row['bookings_count'],
                    $row['pax_count'],
                    $row['gross_amount'],
                    $row['platform_fee'],
                    $row['net_po_amount'],
                    $row['settled_net'],
                    $row['unsettled_net'],
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['RINCIAN TRANSAKSI']);
            fputcsv($handle, ['Kode Booking', 'Bandara', 'PO', 'Penumpang', 'Metode', 'Status', 'Tiket Subtotal', 'Bagasi Subtotal', 'Total Bayar', 'Komisi Platform', 'Net PO', 'Settlement']);
            foreach ($data['bookings'] as $booking) {
                fputcsv($handle, [
                    $booking->booking_code,
                    $booking->airport?->code ?? '-',
                    $booking->busOperator?->code ?? '-',
                    $booking->customer_name,
                    strtoupper($booking->payment_method),
                    $booking->status,
                    $booking->ticket_subtotal,
                    $booking->baggage_subtotal,
                    $booking->total_amount,
                    $booking->platform_fee,
                    $booking->net_po_amount,
                    $booking->settlement?->settlement_code ?? 'Unsettled',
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
        $user = auth()->user();
        $isLocalAdmin = $user instanceof User && $user->isLocalAdmin();
        $effectiveAirportId = $isLocalAdmin ? $user->airport_id : ($this->airportId ?: null);

        $service = app(FinancialReportService::class);

        $bookings = $service->filteredBookingsQuery(
            $this->dateFrom ?: now()->startOfMonth()->toDateString(),
            $this->dateTo ?: now()->toDateString(),
            $effectiveAirportId,
            $this->busOperatorId ?: null,
            $this->paymentMethod
        )->latest('created_at')->get();

        return [
            'isLocalAdmin' => $isLocalAdmin,
            'airports' => Airport::query()->where('is_active', true)->orderBy('code')->get(),
            'operators' => BusOperator::query()->where('is_active', true)->orderBy('name')->get(),
            'summary' => $service->summarize($bookings),
            'operatorRows' => $service->breakdownByOperator($bookings),
            'bookings' => $bookings,
        ];
    }
}
