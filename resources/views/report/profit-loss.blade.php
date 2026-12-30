@extends('layouts.dashboard')

@section('title', 'Laporan Keuangan (Arus Kas)')

@section('content')
    <div class="bg-gray-800 shadow overflow-hidden">
        <div
            class="p-4 flex flex-col sm:flex-row sm:justify-between justify-start sm:items-center items-start border-b border-gray-600 gap-3">
            <div>
                <h2 class="sm:text-xl text-sm font-semibold text-white">Laporan Keuangan (Cash IN / OUT)</h2>
                <p class="text-xs text-gray-400 mt-1">
                    Arus kas satu pintu berdasarkan transaksi aktual, monitoring Piutang/Utang, dan keuntungan Sublet.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row items-center sm:space-x-3 space-y-2 sm:space-y-0 w-full sm:w-fit">
                <form method="GET"
                    class="flex flex-col sm:flex-row items-center sm:space-x-2 space-y-2 sm:space-y-0 w-full sm:w-fit">
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="bg-gray-700 border border-gray-600 text-white rounded-md px-3 py-2 w-full sm:w-fit">
                    <span class="text-gray-400">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="bg-gray-700 border border-gray-600 text-white rounded-md px-3 py-2 w-full sm:w-fit">
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 w-full sm:w-fit rounded-md">
                        Filter
                    </button>
                </form>
                <a href="{{ route('reports.export-excel', request()->only(['start_date', 'end_date'])) }}"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md flex items-center w-full sm:w-fit justify-center whitespace-nowrap">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                    Download Excel
                </a>
            </div>
        </div>

        <div class="p-4 space-y-6">
            <!-- Row 1: Ringkasan Arus Kas -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 uppercase tracking-wide mb-1">Total Cash IN</h3>
                    <p class="text-2xl font-bold text-green-400">Rp {{ number_format($totalIncome, 0, ',', '.') }}</p>
                    <div class="mt-2 text-xs text-gray-300 space-y-1">
                        <p class="flex justify-between"><span>Invoice WO (Servis):</span><span>Rp {{ number_format($cashInWo, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between"><span>Invoice SO (Penjualan):</span><span>Rp {{ number_format($cashInSo, 0, ',', '.') }}</span></p>
                    </div>
                </div>

                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 uppercase tracking-wide mb-1">Total Cash OUT</h3>
                    <p class="text-2xl font-bold text-red-400">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</p>
                    <div class="mt-2 text-xs text-gray-300 space-y-1">
                        <p class="flex justify-between"><span>Tagihan PO:</span><span>Rp {{ number_format($cashOutPurchase, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between"><span>Tagihan Sublet:</span><span>Rp {{ number_format($cashOutSublet, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between"><span>Operasional:</span><span>Rp {{ number_format($cashOutOperational, 0, ',', '.') }}</span></p>
                    </div>
                </div>

                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 uppercase tracking-wide mb-1">Arus Kas Bersih</h3>
                    <p class="text-2xl font-bold {{ $profitLoss >= 0 ? 'text-green-400' : 'text-red-400' }}">
                        {{ $profitLoss < 0 ? '-' : '' }}Rp {{ number_format(abs($profitLoss), 0, ',', '.') }}
                    </p>
                    <p class="text-xs text-gray-400 mt-2">
                        Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} -
                        {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                    </p>
                </div>
            </div>

            <!-- Row 2: Piutang, Utang & Profit Sublet -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-medium text-gray-300 uppercase tracking-wide">Piutang / AR</h3>
                        @if ($overdueReceivablesCount > 0)
                            <span class="px-2 py-0.5 text-xs rounded-full bg-red-600 text-white font-semibold">
                                {{ $overdueReceivablesCount }} Overdue
                            </span>
                        @endif
                    </div>
                    <p class="text-2xl font-bold text-blue-400">Rp {{ number_format($totalReceivable, 0, ',', '.') }}</p>
                    <p class="text-xs text-gray-400 mt-2">
                        {{ $receivables->count() }} invoice belum lunas / sebagian
                    </p>
                </div>

                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-medium text-gray-300 uppercase tracking-wide">Utang / AP</h3>
                        @if ($overduePayablesCount > 0)
                            <span class="px-2 py-0.5 text-xs rounded-full bg-red-600 text-white font-semibold">
                                {{ $overduePayablesCount }} Overdue
                            </span>
                        @endif
                    </div>
                    <p class="text-2xl font-bold text-amber-400">Rp {{ number_format($totalPayable, 0, ',', '.') }}</p>
                    <div class="mt-2 text-xs text-gray-300 space-y-1">
                        <p class="flex justify-between"><span>PO:</span><span>Rp {{ number_format($payablePo, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between"><span>Sublet:</span><span>Rp {{ number_format($payableSublet, 0, ',', '.') }}</span></p>
                    </div>
                </div>

                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 uppercase tracking-wide mb-1">Profit Sublet</h3>
                    <p class="text-2xl font-bold {{ $subletProfit >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                        Rp {{ number_format($subletProfit, 0, ',', '.') }}
                    </p>
                    <div class="mt-2 text-xs text-gray-300 space-y-1">
                        <p class="flex justify-between"><span>Omzet Jual:</span><span>Rp {{ number_format($subletRevenue, 0, ',', '.') }}</span></p>
                        <p class="flex justify-between"><span>Modal Vendor:</span><span>Rp {{ number_format($subletVendorCost, 0, ',', '.') }}</span></p>
                    </div>
                </div>
            </div>

            <!-- Grafik Tren Arus Kas 30 Hari -->
            <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                <h3 class="text-lg font-medium text-gray-200 mb-4">Trend Arus Kas 30 Hari Terakhir</h3>
                <canvas id="profitLossChart" height="90"></canvas>
            </div>

            <!-- Komposisi Cash IN & Cash OUT -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-base font-medium text-gray-200 mb-3">Komposisi Cash IN</h3>
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-2">Sumber</th>
                                <th class="px-4 py-2 text-right">Jumlah</th>
                                <th class="px-4 py-2">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-gray-600">
                                <td class="px-4 py-3">Invoice WO (Servis)</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($cashInWo, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 w-36">
                                    @php $pctWo = $totalIncome > 0 ? ($cashInWo / $totalIncome) * 100 : 0; @endphp
                                    <div class="w-full bg-gray-600 rounded-full h-2">
                                        <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $pctWo }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ number_format($pctWo, 1) }}%</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3">Invoice SO (Penjualan)</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($cashInSo, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 w-36">
                                    @php $pctSo = $totalIncome > 0 ? ($cashInSo / $totalIncome) * 100 : 0; @endphp
                                    <div class="w-full bg-gray-600 rounded-full h-2">
                                        <div class="bg-green-500 h-2 rounded-full" style="width: {{ $pctSo }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ number_format($pctSo, 1) }}%</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-base font-medium text-gray-200 mb-3">Komposisi Cash OUT</h3>
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-2">Kategori</th>
                                <th class="px-4 py-2 text-right">Jumlah</th>
                                <th class="px-4 py-2">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-gray-600">
                                <td class="px-4 py-3">Tagihan PO Sparepart</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($cashOutPurchase, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 w-36">
                                    @php $pctPo = $totalExpenses > 0 ? ($cashOutPurchase / $totalExpenses) * 100 : 0; @endphp
                                    <div class="w-full bg-gray-600 rounded-full h-2">
                                        <div class="bg-yellow-500 h-2 rounded-full" style="width: {{ $pctPo }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ number_format($pctPo, 1) }}%</span>
                                </td>
                            </tr>
                            <tr class="border-b border-gray-600">
                                <td class="px-4 py-3">Tagihan Sublet</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($cashOutSublet, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 w-36">
                                    @php $pctSub = $totalExpenses > 0 ? ($cashOutSublet / $totalExpenses) * 100 : 0; @endphp
                                    <div class="w-full bg-gray-600 rounded-full h-2">
                                        <div class="bg-purple-500 h-2 rounded-full" style="width: {{ $pctSub }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ number_format($pctSub, 1) }}%</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3">Operasional (Non-Tagihan)</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($cashOutOperational, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 w-36">
                                    @php $pctOps = $totalExpenses > 0 ? ($cashOutOperational / $totalExpenses) * 100 : 0; @endphp
                                    <div class="w-full bg-gray-600 rounded-full h-2">
                                        <div class="bg-red-500 h-2 rounded-full" style="width: {{ $pctOps }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ number_format($pctOps, 1) }}%</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    @if ($operationalByCategory->isNotEmpty())
                        <h4 class="text-xs font-semibold text-gray-300 uppercase mt-4 mb-2">Rincian Operasional per Kategori</h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left text-gray-300">
                                <thead class="bg-gray-800 text-gray-400 uppercase">
                                    <tr>
                                        <th class="px-3 py-2">Kategori</th>
                                        <th class="px-3 py-2 text-center">Transaksi</th>
                                        <th class="px-3 py-2 text-right">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($operationalByCategory as $cat)
                                        <tr class="border-b border-gray-600">
                                            <td class="px-3 py-2">{{ $cat['name'] }}</td>
                                            <td class="px-3 py-2 text-center">{{ $cat['count'] }}</td>
                                            <td class="px-3 py-2 text-right">Rp {{ number_format($cat['total'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tabel Detail Cash IN -->
            <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                <h3 class="text-base font-medium text-gray-200 mb-3">Detail Transaksi Cash IN ({{ $cashInRows->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-2">No. Transaksi</th>
                                <th class="px-4 py-2">Tanggal</th>
                                <th class="px-4 py-2">Invoice</th>
                                <th class="px-4 py-2">Sumber</th>
                                <th class="px-4 py-2">Termin</th>
                                <th class="px-4 py-2">Pelanggan</th>
                                <th class="px-4 py-2">Metode</th>
                                <th class="px-4 py-2 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cashInRows as $tx)
                                @php $invoice = $tx->reference; @endphp
                                <tr class="border-b border-gray-600">
                                    <td class="px-4 py-2 font-mono text-xs">{{ $tx->transaction_number }}</td>
                                    <td class="px-4 py-2">{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2">{{ $invoice->unique_id ?? '-' }}</td>
                                    <td class="px-4 py-2">
                                        @if (($invoice->tipe ?? null) === 'sales')
                                            <span class="px-2 py-0.5 text-xs rounded bg-green-700 text-white">SO</span>
                                        @else
                                            <span class="px-2 py-0.5 text-xs rounded bg-blue-700 text-white">WO</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2">{{ $tx->paymentTerm->name ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $invoice->customer_name ?? ($invoice->customer->name ?? '-') }}</td>
                                    <td class="px-4 py-2 uppercase text-xs">{{ str_replace('_', ' ', $tx->payment_method) }}</td>
                                    <td class="px-4 py-2 text-right text-green-400 font-semibold">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-4 text-center text-gray-400">Tidak ada transaksi Cash IN pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabel Detail Cash OUT -->
            <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                <h3 class="text-base font-medium text-gray-200 mb-3">Detail Transaksi Cash OUT ({{ $cashOutRows->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-2">No. Transaksi</th>
                                <th class="px-4 py-2">Tanggal</th>
                                <th class="px-4 py-2">Jenis</th>
                                <th class="px-4 py-2">Referensi / Kategori</th>
                                <th class="px-4 py-2">Supplier / Vendor</th>
                                <th class="px-4 py-2">Termin</th>
                                <th class="px-4 py-2">Metode</th>
                                <th class="px-4 py-2 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cashOutRows as $tx)
                                @php $bill = $tx->reference_type === 'bill' ? $tx->reference : null; @endphp
                                <tr class="border-b border-gray-600">
                                    <td class="px-4 py-2 font-mono text-xs">{{ $tx->transaction_number }}</td>
                                    <td class="px-4 py-2">{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2">
                                        @if ($bill)
                                            @if ($bill->source_type === 'sublet')
                                                <span class="px-2 py-0.5 text-xs rounded bg-purple-700 text-white">Sublet</span>
                                            @else
                                                <span class="px-2 py-0.5 text-xs rounded bg-yellow-700 text-white">PO</span>
                                            @endif
                                        @else
                                            <span class="px-2 py-0.5 text-xs rounded bg-red-700 text-white">Operasional</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2">
                                        @if ($bill)
                                            {{ $bill->bill_number }}
                                        @else
                                            {{ $tx->expenseCategory->name ?? 'Tanpa Kategori' }}
                                            @if ($tx->description)
                                                <div class="text-xs text-gray-400">{{ $tx->description }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-2">{{ $bill->supplier->name ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $tx->paymentTerm->name ?? '-' }}</td>
                                    <td class="px-4 py-2 uppercase text-xs">{{ str_replace('_', ' ', $tx->payment_method) }}</td>
                                    <td class="px-4 py-2 text-right text-red-400 font-semibold">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-4 text-center text-gray-400">Tidak ada transaksi Cash OUT pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabel Monitoring Piutang & Utang -->
            <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                <h3 class="text-base font-medium text-gray-200 mb-3">Monitoring Piutang (AR) & Utang (AP) Belum Lunas</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-2">Jenis</th>
                                <th class="px-4 py-2">No. Dokumen</th>
                                <th class="px-4 py-2">Sumber</th>
                                <th class="px-4 py-2">Pihak Terkait</th>
                                <th class="px-4 py-2">Tipe</th>
                                <th class="px-4 py-2">Jatuh Tempo</th>
                                <th class="px-4 py-2 text-right">Total</th>
                                <th class="px-4 py-2 text-right">Terbayar</th>
                                <th class="px-4 py-2 text-right">Sisa</th>
                                <th class="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($receivables as $inv)
                                <tr class="border-b border-gray-600">
                                    <td class="px-4 py-2"><span class="px-2 py-0.5 text-xs rounded bg-blue-700 text-white">Piutang</span></td>
                                    <td class="px-4 py-2 font-mono text-xs">
                                        <a href="{{ route('invoices.show', $inv->id) }}" class="text-blue-300 hover:underline">{{ $inv->unique_id }}</a>
                                    </td>
                                    <td class="px-4 py-2">{{ $inv->tipe === 'sales' ? 'SO' : 'WO' }}</td>
                                    <td class="px-4 py-2">{{ $inv->customer_name ?? ($inv->customer->name ?? '-') }}</td>
                                    <td class="px-4 py-2 capitalize">{{ $inv->payment_type ?? 'cash' }}</td>
                                    <td class="px-4 py-2">
                                        {{ $inv->effective_due_date ? \Carbon\Carbon::parse($inv->effective_due_date)->format('d/m/Y') : '-' }}
                                        @if ($inv->is_overdue)
                                            <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-red-600 text-white font-semibold">Overdue</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right font-semibold text-blue-300">Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 uppercase text-xs">{{ $inv->status }}</td>
                                </tr>
                            @endforeach

                            @foreach ($payables as $bill)
                                <tr class="border-b border-gray-600">
                                    <td class="px-4 py-2"><span class="px-2 py-0.5 text-xs rounded bg-amber-700 text-white">Utang</span></td>
                                    <td class="px-4 py-2 font-mono text-xs">
                                        <a href="{{ route('bills.show', $bill->id) }}" class="text-amber-300 hover:underline">{{ $bill->bill_number }}</a>
                                    </td>
                                    <td class="px-4 py-2">{{ $bill->source_type === 'sublet' ? 'Sublet' : 'PO' }}</td>
                                    <td class="px-4 py-2">{{ $bill->supplier->name ?? '-' }}</td>
                                    <td class="px-4 py-2 capitalize">{{ $bill->payment_type ?? 'cash' }}</td>
                                    <td class="px-4 py-2">
                                        {{ $bill->effective_due_date ? \Carbon\Carbon::parse($bill->effective_due_date)->format('d/m/Y') : '-' }}
                                        @if ($bill->is_overdue)
                                            <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-red-600 text-white font-semibold">Overdue</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($bill->total, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($bill->paid_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right font-semibold text-amber-300">Rp {{ number_format($bill->remaining_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 uppercase text-xs">{{ $bill->status }}</td>
                                </tr>
                            @endforeach

                            @if ($receivables->isEmpty() && $payables->isEmpty())
                                <tr>
                                    <td colspan="10" class="px-4 py-4 text-center text-gray-400">Tidak ada piutang maupun utang yang belum lunas.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabel Rekap Keuntungan Sublet -->
            <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                <h3 class="text-base font-medium text-gray-200 mb-3">Rekap Keuntungan Sublet ({{ $sublets->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-300">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-2">No. WO</th>
                                <th class="px-4 py-2">Tanggal WO</th>
                                <th class="px-4 py-2">Vendor Sublet</th>
                                <th class="px-4 py-2">Jasa Sublet</th>
                                <th class="px-4 py-2 text-center">Qty</th>
                                <th class="px-4 py-2 text-right">Modal Vendor</th>
                                <th class="px-4 py-2 text-right">Harga Jual</th>
                                <th class="px-4 py-2 text-right">Profit Bengkel</th>
                                <th class="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sublets as $sublet)
                                <tr class="border-b border-gray-600">
                                    <td class="px-4 py-2 font-mono text-xs">{{ $sublet->jobOrder->unique_id ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $sublet->jobOrder?->service_at?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $sublet->supplier->name ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $sublet->service_name }}</td>
                                    <td class="px-4 py-2 text-center">{{ rtrim(rtrim(number_format($sublet->quantity, 2, '.', ''), '0'), '.') }}</td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($sublet->vendor_total, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($sublet->selling_price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right font-semibold text-emerald-400">Rp {{ number_format($sublet->profit, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 uppercase text-xs">{{ $sublet->status }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-4 text-center text-gray-400">Tidak ada jasa sublet pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($sublets->isNotEmpty())
                            <tfoot class="bg-gray-800 text-gray-200 font-semibold">
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-right">TOTAL</td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($subletVendorCost, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right">Rp {{ number_format($subletRevenue, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right text-emerald-400">Rp {{ number_format($subletProfit, 0, ',', '.') }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('profitLossChart').getContext('2d');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($chartLabels ?? []) !!},
                    datasets: [{
                            label: 'Cash IN',
                            data: {!! json_encode($incomeData ?? []) !!},
                            borderColor: 'rgba(34, 197, 94, 1)',
                            backgroundColor: 'rgba(34, 197, 94, 0.1)',
                            tension: 0.3,
                            fill: true
                        },
                        {
                            label: 'Cash OUT',
                            data: {!! json_encode($expenseData ?? []) !!},
                            borderColor: 'rgba(239, 68, 68, 1)',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            tension: 0.3,
                            fill: true
                        },
                        {
                            label: 'Arus Kas Bersih',
                            data: {!! json_encode($profitData ?? []) !!},
                            borderColor: 'rgba(59, 130, 246, 1)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            tension: 0.3,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#f3f4f6'
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': Rp ' + context.raw
                                        .toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: 'rgba(75, 85, 99, 0.5)'
                            },
                            ticks: {
                                color: '#9ca3af'
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(75, 85, 99, 0.5)'
                            },
                            ticks: {
                                color: '#9ca3af',
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });
        });
    </script>
@endpush
