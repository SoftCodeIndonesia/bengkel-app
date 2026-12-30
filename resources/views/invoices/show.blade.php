@extends('layouts.dashboard')

@section('title', 'Detail Invoice')
@section('content')
    @php
        $paymentTypeLabels = [
            'cash' => 'Cash',
            'tempo' => 'Tempo',
            'installment' => 'Bertahap',
        ];
        $statusClass = match ($invoice->status) {
            'paid' => 'text-green-500',
            'partial' => 'text-blue-400',
            default => 'text-yellow-500',
        };
        $canModify = $invoice->status === 'unpaid' && !$invoice->hasPayments();
        $ref = $reference ?? $invoice->reference;
    @endphp

    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <div>
                <h2 class="text-xl font-semibold text-white">Invoice #{{ $invoice->unique_id }}</h2>
                <p class="text-gray-400 text-sm">
                    {{ $invoice->created_at->format('d M Y H:i') }} |
                    Status:
                    <span class="{{ $statusClass }}">
                        {{ strtoupper($invoice->status) }}
                    </span>
                </p>
            </div>
            <div class="flex space-x-2">
                @if ($invoice->status !== 'paid' && Route::has('cash-transactions.create'))
                    <a href="{{ route('cash-transactions.create', ['type' => 'in', 'invoice_id' => $invoice->id]) }}"
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Catat Cash IN
                    </a>
                @endif
                @if ($canModify)
                    <a href="{{ route('invoices.edit', $invoice->id) }}"
                        class="text-white bg-yellow-600 hover:bg-yellow-700 px-4 py-2 rounded-lg flex items-center">
                        Edit
                    </a>
                @endif
                <a href="{{ route('invoice-print', $invoice->id) }}"
                    class="text-gray-300 bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg flex items-center border border-gray-600">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak
                </a>
                @if ($canModify)
                    <form action="{{ route('invoices.destroy', $invoice->id) }}" method="POST"
                        onsubmit="return confirm('Hapus invoice ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="text-white bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg flex items-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-gray-700 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-300 mb-3">Informasi Invoice</h3>
                    <div class="space-y-2">
                        <div>
                            <span class="text-gray-400">Nomor:</span>
                            <span class="text-white ml-2">{{ $invoice->unique_id }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400">Tanggal:</span>
                            <span class="text-white ml-2">{{ $invoice->date ? $invoice->date->format('d M Y') : $invoice->created_at->format('d M Y') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400">Referensi:</span>
                            <span class="text-white ml-2">{{ $ref->unique_id ?? 'Tidak ada referensi' }}
                                ({{ $invoice->tipe }})</span>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-700 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-300 mb-3">Informasi Pelanggan</h3>
                    <div class="space-y-2">
                        <div>
                            <span class="text-gray-400">Nama:</span>
                            <span class="text-white ml-2">{{ $invoice->customer_name }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400">Alamat:</span>
                            <span class="text-white ml-2">{{ $invoice->customer_address }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-700 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-300 mb-3">Status Pembayaran</h3>
                    <div class="space-y-1 text-sm">
                        <div class="text-2xl font-bold {{ $statusClass }}">
                            {{ strtoupper($invoice->status) }}
                        </div>
                        <div>
                            <span class="text-gray-400">Tipe Bayar:</span>
                            <span class="text-white ml-2">{{ $paymentTypeLabels[$invoice->payment_type] ?? 'Cash' }}</span>
                        </div>
                        @if ($invoice->due_date)
                            <div>
                                <span class="text-gray-400">Jatuh Tempo:</span>
                                <span class="text-white ml-2">{{ $invoice->due_date->format('d M Y') }}</span>
                            </div>
                        @endif
                        <div>
                            <span class="text-gray-400">Sudah Dibayar:</span>
                            <span class="text-green-400 ml-2">Rp {{ number_format((float) $invoice->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400">Sisa Tagihan:</span>
                            <span class="text-yellow-400 ml-2">Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if ($invoice->payment_type === 'installment' && $invoice->paymentTerms->count() > 0)
                <div class="my-6">
                    <h3 class="text-lg font-medium text-gray-300 mb-3">Jadwal Tahapan Pembayaran</h3>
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
                                @foreach ($invoice->paymentTerms as $term)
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

            @if ($invoice->cashTransactions->count() > 0)
                <div class="my-6">
                    <h3 class="text-lg font-medium text-gray-300 mb-3">Riwayat Cash IN</h3>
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
                                @foreach ($invoice->cashTransactions as $tx)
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

            <div class="my-6">
                <h3 class="text-lg font-medium text-gray-300 mb-3">Item Invoice</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-gray-700 rounded-lg overflow-hidden">
                        <thead class="bg-gray-600 text-gray-300">
                            <tr>
                                <th class="py-3 px-4 text-left">Produk/Jasa</th>
                                <th class="py-3 px-4 text-right">Grade</th>
                                <th class="py-3 px-4 text-right">Harga Satuan</th>
                                <th class="py-3 px-4 text-right">Jumlah</th>
                                <th class="py-3 px-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-600">
                            @if ($invoice->tipe === 'sales')
                                @foreach ($ref->items ?? [] as $item)
                                    <tr>
                                        <td class="py-3 px-4 text-white">{{ $item->product->name }}</td>
                                        <td class="py-3 px-4 text-right text-white">{{ $item->product->grade ?? '-' }}</td>
                                        <td class="py-3 px-4 text-right text-white">Rp
                                            {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right text-white">{{ $item->quantity }}</td>
                                        <td class="py-3 px-4 text-right text-white">Rp
                                            {{ number_format($item->total_price, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            @else
                                @foreach ($ref->orderItems ?? [] as $item)
                                    <tr>
                                        <td class="py-3 px-4 text-white">{{ $item->product->name }}
                                            ({{ $item->product->tipe === 'barang' ? 'Sparepart' : 'Jasa' }})
                                        </td>
                                        <td class="py-3 px-4 text-right text-white">
                                            @php
                                                $clases = [
                                                    'Genuine' => 'bg-green-500 text-white',
                                                    'OEM 1' => 'bg-yellow-500 text-white',
                                                    'OEM 2' => 'bg-red-500 text-white',
                                                    '-' => 'bg-blue-500 text-white',
                                                ];
                                            @endphp
                                            <span
                                                class="text-xs font-medium me-2 px-2.5 py-0.5 rounded-sm {{ $clases[$item->product->grade ?? '-'] ?? 'bg-blue-500 text-white' }}">{{ $item->product->grade ?? '-' }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-right text-white">Rp
                                            {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right text-white">{{ $item->quantity }}</td>
                                        <td class="py-3 px-4 text-right text-white">Rp
                                            {{ number_format($item->total_price, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                @foreach (($ref->sublets ?? collect())->where('status', '!=', 'cancelled') as $sublet)
                                    @php
                                        $subletUnitPrice = (float) $sublet->quantity > 0
                                            ? (float) $sublet->selling_price / (float) $sublet->quantity
                                            : (float) $sublet->selling_price;
                                    @endphp
                                    <tr>
                                        <td class="py-3 px-4 text-white">{{ $sublet->service_name }} (Jasa Sublet)</td>
                                        <td class="py-3 px-4 text-right text-white">-</td>
                                        <td class="py-3 px-4 text-right text-white">Rp {{ number_format($subletUnitPrice, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-right text-white">{{ $sublet->quantity }}</td>
                                        <td class="py-3 px-4 text-right text-white">Rp {{ number_format((float) $sublet->selling_price, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 my-6 gap-6">
                <div class="md:col-span-2"></div>
                <div class="bg-gray-700 p-4 rounded-lg">
                    <div class="flex justify-between py-2">
                        <span class="text-gray-300">Subtotal:</span>
                        <span class="text-white font-medium">Rp
                            {{ number_format($invoice->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ($invoice->diskon_unit)
                        <div class="flex justify-between py-2">
                            <span class="text-gray-300">Diskon
                                ({{ $invoice->diskon_unit === 'percentage' ? $invoice->diskon_value . '%' : 'Nominal' }}):</span>
                            <span class="text-white font-medium">
                                @if ($invoice->diskon_unit === 'percentage')
                                    -Rp
                                    {{ number_format($invoice->subtotal * ($invoice->diskon_value / 100), 0, ',', '.') }}
                                @else
                                    -Rp {{ number_format($invoice->diskon_value, 0, ',', '.') }}
                                @endif
                            </span>
                        </div>
                    @endif
                    <div class="flex justify-between py-2 border-t border-gray-600">
                        <span class="text-gray-300 font-semibold">Total:</span>
                        <span class="text-white font-bold">Rp {{ number_format($invoice->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

