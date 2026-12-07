<x-filament-panels::page>
    @php
        $report = $this->getReportData();
        $summary = $report['summary'];
        $routeRows = $report['routeRows'];
    @endphp

    <div class="space-y-6">
        {{-- Commission Info & Filter Bar --}}
        <div class="fi-section p-4 md:p-5">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-4 mb-4 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <div class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Mitra PO Aktif</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">{{ $report['operator']?->name ?? '-' }}</div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="klz-brand-badge">Skema Komisi: {{ $report['commissionRule'] }}</span>
                    @if ($report['operator'])
                        <span class="klz-brand-badge">{{ $report['operator']->bank_name }} &bull; {{ $report['operator']->bank_account_number }}</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Dari Tanggal</label>
                    <input
                        type="date"
                        wire:model.live="dateFrom"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Sampai Tanggal</label>
                    <input
                        type="date"
                        wire:model.live="dateTo"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm"
                    >
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Metode Pembayaran</label>
                    <select
                        wire:model.live="paymentMethod"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm"
                    >
                        <option value="all">Semua (QRIS + EDC)</option>
                        <option value="qris">QRIS</option>
                        <option value="edc">EDC (Kartu)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="fi-wi-stats-overview-stat p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Pendapatan Kotor (Bruto)</div>
                <div class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">
                    Rp {{ number_format($summary['gross_amount'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    {{ $summary['total_bookings'] }} transaksi &bull; {{ $summary['total_pax'] }} penumpang
                </div>
            </div>

            <div class="fi-wi-stats-overview-stat p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">Potongan Komisi Platform</div>
                <div class="text-2xl font-extrabold text-primary-600 dark:text-primary-400 mt-2">
                    Rp {{ number_format($summary['platform_fee'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Efektif {{ $summary['effective_commission_pct'] }}% dari penjualan bruto
                </div>
            </div>

            <div class="fi-wi-stats-overview-stat p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pendapatan Bersih (Net PO)</div>
                <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-2">
                    Rp {{ number_format($summary['net_po_amount'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Tiket Rp {{ number_format($summary['ticket_subtotal'], 0, ',', '.') }} + Bagasi Rp {{ number_format($summary['baggage_subtotal'], 0, ',', '.') }}
                </div>
            </div>

            <div class="fi-wi-stats-overview-stat p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Belum Dicairkan (Unsettled)</div>
                <div class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-2">
                    Rp {{ number_format($summary['unsettled_net_amount'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Sudah settle: Rp {{ number_format($summary['settled_net_amount'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- Payment Breakdown --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($summary['payment_breakdown'] as $method)
                <div class="fi-section p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Pembayaran {{ $method['label'] }}</div>
                            <div class="text-xl font-bold text-gray-900 dark:text-white mt-1">
                                Rp {{ number_format($method['gross'], 0, ',', '.') }}
                            </div>
                        </div>
                        <span class="klz-brand-badge">{{ $method['share_pct'] }}% Share</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-800 rounded-full h-2 mt-3 overflow-hidden">
                        <div class="bg-primary-600 h-2 rounded-full" style="width: {{ min(100, $method['share_pct']) }}%"></div>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                        {{ $method['count'] }} transaksi &bull; {{ $method['pax'] }} penumpang
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Route & Bus Class Breakdown --}}
        <div class="fi-ta-ctn overflow-hidden">
            <div class="p-4 md:p-5 border-b border-gray-200 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Pendapatan & Komisi per Rute & Kelas Armada</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Rekap penjualan tiket terkonfirmasi berdasarkan rute asal bandara dan kelas bus.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="fi-ta-header-cell text-xs uppercase text-gray-600 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3">Bandara</th>
                            <th class="px-4 py-3">Rute Tujuan</th>
                            <th class="px-4 py-3">Kelas Armada</th>
                            <th class="px-4 py-3 text-center">Transaksi / Pax</th>
                            <th class="px-4 py-3 text-right">Bruto</th>
                            <th class="px-4 py-3 text-right">Komisi Platform</th>
                            <th class="px-4 py-3 text-right">Net PO</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($routeRows as $row)
                            <tr class="fi-ta-row">
                                <td class="px-4 py-3"><span class="klz-brand-badge">{{ $row['airport_code'] }}</span></td>
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $row['route_name'] }}</td>
                                <td class="px-4 py-3">{{ $row['bus_class'] }}</td>
                                <td class="px-4 py-3 text-center">{{ $row['bookings_count'] }} / {{ $row['pax_count'] }} pax</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($row['gross_amount'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-primary-600 dark:text-primary-400">Rp {{ number_format($row['platform_fee'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($row['net_po_amount'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada penjualan tiket terkonfirmasi pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
