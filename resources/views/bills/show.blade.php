@extends('layouts.dashboard')

@section('title', 'Detail Tagihan')
@section('content')
    @php
        $paymentTypeLabels = [
            'cash' => 'Cash',
            'tempo' => 'Tempo',
            'installment' => 'Bertahap',
        ];
        $statusClass = match ($bill->status) {
            'paid' => 'text-green-500',
            'partial' => 'text-blue-400',
            default => 'text-yellow-500',
        };
        $canModify = $bill->status === 'unpaid' && !$bill->hasPayments();
    @endphp

    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 border-b border-gray-600">
            <div>
                <h2 class="text-xl font-semibold text-white">Tagihan #{{ $bill->bill_number }}</h2>
                <p class="text-gray-400 text-sm">
                    {{ $bill->bill_date ? $bill->bill_date->format('d M Y') : '-' }} |
                    Status: <span class="{{ $statusClass }} font-semibold">{{ strtoupper($bill->status) }}</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($bill->status !== 'paid' && Route::has('cash-transactions.create'))
                    <a href="{{ route('cash-transactions.create', ['type' => 'out', 'bill_id' => $bill->id]) }}"
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">
                        Catat Cash OUT
                    </a>
                @endif
                @if ($canModify)
                    <a href="{{ route('bills.edit', $bill->id) }}"
                        class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 text-sm">
                        Edit
                    </a>
                    <form action="{{ route('bills.destroy', $bill->id) }}" method="POST"
                        onsubmit="return confirm('Hapus tagihan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm">
                            Hapus
                        </button>
                    </form>
                @endif
                <a href="{{ route('bills.index') }}"
                    class="px-4 py-2 bg-gray-700 text-gray-300 border border-gray-600 rounded-lg hover:bg-gray-600 text-sm">
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-gray-700 p-4 rounded-lg text-sm space-y-2">
                    <h3 class="text-base font-medium text-white mb-2">Informasi Tagihan</h3>
                    <div><span class="text-gray-400">Nomor:</span> <span class="text-white ml-2">{{ $bill->bill_number }}</span></div>
                    <div><span class="text-gray-400">Sumber:</span> <span class="text-white ml-2">{{ $bill->source_type === 'sublet' ? 'Jasa Sublet (WO)' : 'PO Sparepart' }}</span></div>
                    <div><span class="text-gray-400">No. Nota Supplier:</span> <span class="text-white ml-2">{{ $bill->supplier_invoice_number ?: '-' }}</span></div>
                    @if ($bill->attachment)
                        <div>
                            <a href="{{ asset('storage/' . $bill->attachment) }}" target="_blank" class="text-blue-400 hover:underline">
                                Unduh Lampiran ({{ $bill->original_filename ?: 'file' }})
                            </a>
                        </div>
                    @endif
                </div>

                <div class="bg-gray-700 p-4 rounded-lg text-sm space-y-2">
                    <h3 class="text-base font-medium text-white mb-2">Supplier / Vendor</h3>
                    <div><span class="text-gray-400">Nama:</span> <span class="text-white ml-2">{{ $bill->supplier->name ?? '-' }}</span></div>
                    <div><span class="text-gray-400">Telepon:</span> <span class="text-white ml-2">{{ $bill->supplier->phone ?? '-' }}</span></div>
                    <div><span class="text-gray-400">Alamat:</span> <span class="text-white ml-2">{{ $bill->supplier->address ?? '-' }}</span></div>
                </div>

                <div class="bg-gray-700 p-4 rounded-lg text-sm space-y-1">
                    <h3 class="text-base font-medium text-white mb-2">Status Pembayaran</h3>
                    <div class="text-2xl font-bold {{ $statusClass }}">{{ strtoupper($bill->status) }}</div>
                    <div><span class="text-gray-400">Tipe Bayar:</span> <span class="text-white ml-2">{{ $paymentTypeLabels[$bill->payment_type] ?? 'Cash' }}</span></div>
                    @if ($bill->due_date)
                        <div><span class="text-gray-400">Jatuh Tempo:</span> <span class="text-white ml-2">{{ $bill->due_date->format('d M Y') }}</span></div>
                    @endif
                    <div><span class="text-gray-400">Total:</span> <span class="text-white ml-2">Rp {{ number_format((float) $bill->total, 0, ',', '.') }}</span></div>
                    <div><span class="text-gray-400">Sudah Dibayar:</span> <span class="text-green-400 ml-2">Rp {{ number_format((float) $bill->paid_amount, 0, ',', '.') }}</span></div>
                    <div><span class="text-gray-400">Sisa:</span> <span class="text-yellow-400 ml-2">Rp {{ number_format($bill->remaining_amount, 0, ',', '.') }}</span></div>
                </div>
            </div>

            <div>
                <h3 class="text-lg font-medium text-white mb-3">Rincian Item Tagihan</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-gray-700 rounded-lg overflow-hidden text-sm">
                        <thead class="bg-gray-600 text-gray-300">
                            <tr>
                                <th class="py-2 px-4 text-left">Tipe</th>
                                <th class="py-2 px-4 text-left">Deskripsi</th>
                                <th class="py-2 px-4 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-600 text-white">
                            @foreach ($bill->items as $item)
                                <tr>
                                    <td class="py-2 px-4">{{ strtoupper($item->item_type) }}</td>
                                    <td class="py-2 px-4">{{ $item->description }}</td>
                                    <td class="py-2 px-4 text-right">Rp {{ number_format((float) $item->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($bill->payment_type === 'installment' && $bill->paymentTerms->count() > 0)
                <div>
                    <h3 class="text-lg font-medium text-white mb-3">Jadwal Tahapan Pembayaran</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-gray-700 rounded-lg overflow-hidden text-sm">
                            <thead class="bg-gray-600 text-gray-300">
                                <tr>
                                    <th class="py-2 px-4 text-left">Tahap</th>
                                    <th class="py-2 px-4 text-left">Nama Pembayaran</th>
                                    <th class="py-2 px-4 text-left">Jatuh Tempo</th>
                                    <th class="py-2 px-4 text-right">Nominal</th>
                                    <th class="py-2 px-4 text-right">Terbayar</th>
                                    <th class="py-2 px-4 text-right">Sisa</th>
                                    <th class="py-2 px-4 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-600 text-white">
                                @foreach ($bill->paymentTerms as $term)
                                    <tr>
                                        <td class="py-2 px-4">{{ $term->sequence }}</td>
                                        <td class="py-2 px-4">{{ $term->name }}</td>
                                        <td class="py-2 px-4">{{ $term->due_date ? $term->due_date->format('d M Y') : '-' }}</td>
                                        <td class="py-2 px-4 text-right">Rp {{ number_format((float) $term->amount, 0, ',', '.') }}</td>
                                        <td class="py-2 px-4 text-right">Rp {{ number_format((float) $term->paid_amount, 0, ',', '.') }}</td>
                                        <td class="py-2 px-4 text-right">Rp {{ number_format($term->remaining_amount, 0, ',', '.') }}</td>
                                        <td class="py-2 px-4 text-center">
                                            <span class="px-2 py-0.5 text-xs rounded-full {{ $term->status === 'paid' ? 'bg-green-600' : ($term->status === 'partial' ? 'bg-blue-600' : 'bg-yellow-600') }}">
                                                {{ strtoupper($term->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($bill->cashTransactions->count() > 0)
                <div>
                    <h3 class="text-lg font-medium text-white mb-3">Riwayat Cash OUT</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-gray-700 rounded-lg overflow-hidden text-sm">
                            <thead class="bg-gray-600 text-gray-300">
                                <tr>
                                    <th class="py-2 px-4 text-left">No. Transaksi</th>
                                    <th class="py-2 px-4 text-left">Tanggal</th>
                                    <th class="py-2 px-4 text-left">Tahapan</th>
                                    <th class="py-2 px-4 text-left">Metode</th>
                                    <th class="py-2 px-4 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-600 text-white">
                                @foreach ($bill->cashTransactions as $tx)
                                    <tr>
                                        <td class="py-2 px-4">{{ $tx->transaction_number }}</td>
                                        <td class="py-2 px-4">{{ $tx->transaction_date ? $tx->transaction_date->format('d M Y') : '-' }}</td>
                                        <td class="py-2 px-4">{{ $tx->paymentTerm->name ?? '-' }}</td>
                                        <td class="py-2 px-4">{{ strtoupper(str_replace('_', ' ', $tx->payment_method)) }}</td>
                                        <td class="py-2 px-4 text-right">Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($bill->notes)
                <div class="bg-gray-700 p-4 rounded-lg text-sm">
                    <h3 class="text-base font-medium text-white mb-1">Catatan</h3>
                    <p class="text-gray-300">{{ $bill->notes }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection
