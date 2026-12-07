<x-filament-panels::page>
    @php
        $report = $this->getReportData();
        $summary = $report['summary'];
        $operatorRows = $report['operatorRows'];
        $bookings = $report['bookings'];
    @endphp

    <div class="space-y-6">
        {{-- Filter Bar --}}
        <div class="fi-section p-4 md:p-5">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                @if (! $report['isLocalAdmin'])
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Bandara</label>
                        <select
                            wire:model.live="airportId"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm"
                        >
                            <option value="">Semua Bandara</option>
                            @foreach ($report['airports'] as $airport)
                                <option value="{{ $airport->id }}">{{ $airport->code }} — {{ $airport->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Mitra PO</label>
                    <select
                        wire:model.live="busOperatorId"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm"
                    >
                        <option value="">Semua Mitra PO</option>
                        @foreach ($report['operators'] as $op)
                            <option value="{{ $op->id }}">{{ $op->code }} — {{ $op->name }}</option>
                        @endforeach
                    </select>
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

        {{-- KPI Financial Summary --}}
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
                <div class="text-xs font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">Komisi Platform KILATZ</div>
                <div class="text-2xl font-extrabold text-primary-600 dark:text-primary-400 mt-2">
                    Rp {{ number_format($summary['platform_fee'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Rata-rata efektif {{ $summary['effective_commission_pct'] }}% dari bruto
                </div>
            </div>

            <div class="fi-wi-stats-overview-stat p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Hak Bersih Mitra PO (Net PO)</div>
                <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-2">
                    Rp {{ number_format($summary['net_po_amount'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Tiket Rp {{ number_format($summary['ticket_subtotal'], 0, ',', '.') }} + Bagasi Rp {{ number_format($summary['baggage_subtotal'], 0, ',', '.') }}
                </div>
            </div>

            <div class="fi-wi-stats-overview-stat p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Status Pencairan PO</div>
                <div class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-2">
                    Rp {{ number_format($summary['unsettled_net_amount'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Belum settle &bull; Sudah settle: Rp {{ number_format($summary['settled_net_amount'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- Payment Method Breakdown --}}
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

        {{-- Per-PO Commission Table --}}
        <div class="fi-ta-ctn overflow-hidden">
            <div class="p-4 md:p-5 border-b border-gray-200 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Rekap Perhitungan Komisi per Mitra PO</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Dihitung otomatis berdasarkan skema komisi (persentase atau flat fee) tiap PO.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="fi-ta-header-cell text-xs uppercase text-gray-600 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3">Mitra PO</th>
                            <th class="px-4 py-3">Skema Komisi</th>
                            <th class="px-4 py-3 text-center">Transaksi / Pax</th>
                            <th class="px-4 py-3 text-right">Bruto</th>
                            <th class="px-4 py-3 text-right">Komisi Platform</th>
                            <th class="px-4 py-3 text-right">Net PO</th>
                            <th class="px-4 py-3 text-right">Settled</th>
                            <th class="px-4 py-3 text-right">Unsettled</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($operatorRows as $row)
                            <tr class="fi-ta-row">
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $row['operator_name'] }}
                                    <span class="klz-brand-badge ml-1">{{ $row['operator_code'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $row['commission_rule'] }}</td>
                                <td class="px-4 py-3 text-center">{{ $row['bookings_count'] }} / {{ $row['pax_count'] }} pax</td>
                                <td class="px-4 py-3 text-right font-medium">Rp {{ number_format($row['gross_amount'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-primary-600 dark:text-primary-400">Rp {{ number_format($row['platform_fee'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($row['net_po_amount'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">Rp {{ number_format($row['settled_net'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-amber-600 dark:text-amber-400">Rp {{ number_format($row['unsettled_net'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada transaksi terbayar pada periode dan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Itemized Recent Transactions --}}
        <div class="fi-ta-ctn overflow-hidden">
            <div class="p-4 md:p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Rincian Transaksi Terhitung ({{ $bookings->count() }})</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan maksimal 50 transaksi terbaru (gunakan Ekspor CSV untuk seluruh baris).</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="fi-ta-header-cell text-xs uppercase text-gray-600 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Bandara / PO</th>
                            <th class="px-4 py-3">Penumpang</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3 text-right">Bruto</th>
                            <th class="px-4 py-3 text-right">Komisi</th>
                            <th class="px-4 py-3 text-right">Net PO</th>
                            <th class="px-4 py-3">Settlement</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($bookings->take(50) as $booking)
                            <tr class="fi-ta-row">
                                <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">{{ $booking->booking_code }}</td>
                                <td class="px-4 py-3">{{ $booking->airport?->code }} &bull; {{ $booking->busOperator?->code }}</td>
                                <td class="px-4 py-3">{{ $booking->customer_name }} ({{ $booking->pax_count }} pax)</td>
                                <td class="px-4 py-3 uppercase text-xs font-bold">{{ $booking->payment_method }}</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-primary-600 dark:text-primary-400">Rp {{ number_format($booking->platform_fee, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-emerald-600 dark:text-emerald-400">Rp {{ number_format($booking->net_po_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-xs">{{ $booking->settlement?->settlement_code ?? 'Unsettled' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Tidak ada transaksi pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
