@extends('layouts.dashboard')

@section('title', 'Edit Tagihan')
@section('content')
    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <h2 class="text-xl font-semibold text-white">Edit Tagihan #{{ $bill->bill_number }}</h2>
            <a href="{{ route('bills.show', $bill->id) }}"
                class="text-gray-300 bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg border border-gray-600 text-sm">
                Kembali
            </a>
        </div>

        <div class="p-6">
            @if ($errors->any())
                <div class="p-4 mb-4 text-sm text-red-300 rounded-lg bg-red-900/40 border border-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('bills.update', $bill->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Sumber / Supplier</label>
                        <input type="text" readonly
                            value="{{ ($bill->source_type === 'sublet' ? 'Sublet (WO)' : 'PO Sparepart') . ' — ' . ($bill->supplier->name ?? '-') }}"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-gray-300 px-3 py-2">
                    </div>
                    <div>
                        <label for="bill_date" class="block text-sm font-medium text-gray-300 mb-2">Tanggal Tagihan</label>
                        <input type="date" name="bill_date" id="bill_date"
                            value="{{ old('bill_date', optional($bill->bill_date)->format('Y-m-d')) }}" required
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                    </div>
                    <div>
                        <label for="supplier_invoice_number" class="block text-sm font-medium text-gray-300 mb-2">No. Nota Supplier</label>
                        <input type="text" name="supplier_invoice_number" id="supplier_invoice_number"
                            value="{{ old('supplier_invoice_number', $bill->supplier_invoice_number) }}"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                    </div>
                </div>

                <div class="bg-gray-700 rounded-md p-4 mb-6 flex justify-between items-center">
                    <span class="text-gray-300 font-medium">Total Tagihan (Rp)</span>
                    <input type="number" step="0.01" id="bill-total" value="{{ (float) $bill->total }}" readonly
                        class="w-64 bg-gray-800 border border-gray-600 rounded-md text-white text-right font-bold px-3 py-2">
                </div>

                <x-payment-terms-builder
                    :payment-type="$bill->payment_type"
                    :due-date="optional($bill->due_date)->format('Y-m-d')"
                    :terms="$bill->paymentTerms"
                    :show-pay-now="false"
                    total-input-selector="#bill-total"
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-300 mb-2">Catatan</label>
                        <textarea name="notes" id="notes" rows="3"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">{{ old('notes', $bill->notes) }}</textarea>
                    </div>
                    <div>
                        <label for="attachment" class="block text-sm font-medium text-gray-300 mb-2">Ganti Lampiran (Opsional)</label>
                        <input type="file" name="attachment" id="attachment"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-gray-300 text-sm px-3 py-2">
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('bills.show', $bill->id) }}" class="bg-gray-600 hover:bg-gray-500 text-white px-5 py-2 rounded-md">Batal</a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
