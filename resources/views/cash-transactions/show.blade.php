@extends('layouts.dashboard')

@section('title', 'Detail Transaksi Kas')
@section('content')
    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <div>
                <h2 class="text-xl font-semibold text-white">Transaksi #{{ $cashTransaction->transaction_number }}</h2>
                <p class="text-sm text-gray-400">
                    {{ $cashTransaction->transaction_date ? $cashTransaction->transaction_date->format('d M Y') : '-' }} |
                    <span class="{{ $cashTransaction->type === 'in' ? 'text-green-400' : 'text-red-400' }} font-semibold">
                        {{ $cashTransaction->type === 'in' ? 'CASH IN' : 'CASH OUT' }}
                    </span>
                </p>
            </div>
            <div class="flex gap-2">
                <form action="{{ route('cash-transactions.destroy', $cashTransaction->id) }}" method="POST"
                    onsubmit="return confirm('Batalkan/hapus transaksi kas ini? Status tagihan terkait akan dihitung ulang.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm">
                        Hapus / Batalkan
                    </button>
                </form>
                <a href="{{ route('cash-transactions.index') }}"
                    class="px-4 py-2 bg-gray-700 text-gray-300 border border-gray-600 rounded-lg hover:bg-gray-600 text-sm">
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
            <div class="bg-gray-700 p-4 rounded-lg space-y-2">
                <h3 class="text-base font-medium text-white mb-2">Informasi Transaksi</h3>
                <div><span class="text-gray-400">No. Transaksi:</span> <span class="text-white ml-2">{{ $cashTransaction->transaction_number }}</span></div>
                <div><span class="text-gray-400">Nominal:</span>
                    <span class="font-bold ml-2 {{ $cashTransaction->type === 'in' ? 'text-green-400' : 'text-red-400' }}">
                        Rp {{ number_format((float) $cashTransaction->amount, 0, ',', '.') }}
                    </span>
                </div>
                <div><span class="text-gray-400">Metode:</span> <span class="text-white ml-2">{{ strtoupper(str_replace('_', ' ', $cashTransaction->payment_method)) }}</span></div>
                <div><span class="text-gray-400">Dicatat Oleh:</span> <span class="text-white ml-2">{{ $cashTransaction->recorder->name ?? '-' }}</span></div>
                @if ($cashTransaction->attachment)
                    <div>
                        <a href="{{ asset('storage/' . $cashTransaction->attachment) }}" target="_blank" class="text-blue-400 hover:underline">
                            Unduh Bukti ({{ $cashTransaction->original_filename ?: 'file' }})
                        </a>
                    </div>
                @endif
            </div>

            <div class="bg-gray-700 p-4 rounded-lg space-y-2">
                <h3 class="text-base font-medium text-white mb-2">Referensi / Kategori</h3>
                @if ($cashTransaction->reference_type === 'invoice' && $cashTransaction->reference)
                    <div><span class="text-gray-400">Sumber:</span>
                        <a href="{{ route('invoices.show', $cashTransaction->reference_id) }}" class="text-blue-400 hover:underline ml-2">
                            Invoice {{ $cashTransaction->reference->unique_id }}
                        </a>
                    </div>
                    <div><span class="text-gray-400">Tahapan Termin:</span> <span class="text-white ml-2">{{ $cashTransaction->paymentTerm->name ?? '-' }}</span></div>
                @elseif ($cashTransaction->reference_type === 'bill' && $cashTransaction->reference)
                    <div><span class="text-gray-400">Sumber:</span>
                        <a href="{{ route('bills.show', $cashTransaction->reference_id) }}" class="text-blue-400 hover:underline ml-2">
                            Tagihan {{ $cashTransaction->reference->bill_number }}
                        </a>
                    </div>
                    <div><span class="text-gray-400">Tahapan Termin:</span> <span class="text-white ml-2">{{ $cashTransaction->paymentTerm->name ?? '-' }}</span></div>
                @else
                    <div><span class="text-gray-400">Jenis:</span> <span class="text-white ml-2">Pengeluaran Operasional (Tanpa Referensi)</span></div>
                    <div><span class="text-gray-400">Kategori:</span> <span class="text-white ml-2">{{ $cashTransaction->expenseCategory->name ?? '-' }}</span></div>
                @endif
                <div><span class="text-gray-400">Keterangan:</span> <span class="text-white ml-2">{{ $cashTransaction->description ?: '-' }}</span></div>
            </div>
        </div>
    </div>
@endsection
