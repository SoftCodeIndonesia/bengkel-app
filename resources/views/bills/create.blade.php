@extends('layouts.dashboard')

@section('title', 'Buat Tagihan Baru')
@section('content')
    @php
        $activeSource = old('source_type', $sourceType ?? 'purchase');
        $initialTotal = $activeSource === 'purchase' && $selectedPurchase ? (float) $selectedPurchase->total : 0;
    @endphp
    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <h2 class="text-xl font-semibold text-white">Buat Tagihan Baru (Utang PO / Sublet)</h2>
            <a href="{{ route('bills.index') }}"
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

            <form action="{{ route('bills.store') }}" method="POST" enctype="multipart/form-data" id="bill-create-form">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div>
                        <label for="source_type" class="block text-sm font-medium text-gray-300 mb-2">Sumber Tagihan</label>
                        <select name="source_type" id="source_type" required
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                            <option value="purchase" {{ $activeSource === 'purchase' ? 'selected' : '' }}>PO Sparepart</option>
                            <option value="sublet" {{ $activeSource === 'sublet' ? 'selected' : '' }}>Jasa Sublet (WO)</option>
                        </select>
                    </div>
                    <div>
                        <label for="bill_date" class="block text-sm font-medium text-gray-300 mb-2">Tanggal Tagihan</label>
                        <input type="date" name="bill_date" id="bill_date"
                            value="{{ old('bill_date', date('Y-m-d')) }}" required
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                    </div>
                    <div>
                        <label for="supplier_invoice_number" class="block text-sm font-medium text-gray-300 mb-2">No. Nota Supplier (Opsional)</label>
                        <input type="text" name="supplier_invoice_number" id="supplier_invoice_number"
                            value="{{ old('supplier_invoice_number') }}" placeholder="INV-SUP-001"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                    </div>
                </div>

                <!-- Source: PO -->
                <div id="source-purchase-section" class="{{ $activeSource === 'purchase' ? '' : 'hidden' }} bg-gray-700/50 border border-gray-600 rounded-lg p-4 mb-6">
                    <label for="purchase_id" class="block text-sm font-medium text-gray-300 mb-2">Pilih PO Sparepart</label>
                    <select name="purchase_id" id="purchase_id" {{ $activeSource === 'purchase' ? 'required' : 'disabled' }}
                        class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                        <option value="">-- Pilih PO yang belum ditagihkan --</option>
                        @foreach ($unbilledPurchases as $po)
                            <option value="{{ $po->id }}"
                                data-total="{{ (float) $po->total }}"
                                {{ (int) old('purchase_id', $selectedPurchase->id ?? 0) === (int) $po->id ? 'selected' : '' }}>
                                {{ $po->invoice_number ?: ('PO #' . $po->id) }} — {{ $po->supplier->name ?? '-' }} — Rp {{ number_format((float) $po->total, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Source: Sublet -->
                <div id="source-sublet-section" class="{{ $activeSource === 'sublet' ? '' : 'hidden' }} bg-gray-700/50 border border-gray-600 rounded-lg p-4 mb-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="sublet_supplier_id" class="block text-sm font-medium text-gray-300 mb-2">Pilih Vendor Sublet</label>
                            <select name="supplier_id" id="sublet_supplier_id" {{ $activeSource === 'sublet' ? 'required' : 'disabled' }}
                                class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                                <option value="">-- Pilih Vendor --</option>
                                @foreach ($subletVendors as $vendor)
                                    <option value="{{ $vendor->id }}"
                                        {{ (int) old('supplier_id', $selectedSupplierId ?? 0) === (int) $vendor->id ? 'selected' : '' }}>
                                        {{ $vendor->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-300">
                            <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                                <tr>
                                    <th class="px-3 py-2 w-10">Pilih</th>
                                    <th class="px-3 py-2">No. WO</th>
                                    <th class="px-3 py-2">Jasa Sublet</th>
                                    <th class="px-3 py-2 text-right">Qty</th>
                                    <th class="px-3 py-2 text-right">Modal Satuan</th>
                                    <th class="px-3 py-2 text-right">Total Tagihan Vendor</th>
                                </tr>
                            </thead>
                            <tbody id="sublet-checkbox-body" class="divide-y divide-gray-600">
                                @forelse ($unbilledSublets as $sublet)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <input type="checkbox" name="sublet_ids[]" value="{{ $sublet->id }}"
                                                data-amount="{{ (float) $sublet->vendor_total }}"
                                                class="sublet-pick rounded border-gray-500 bg-gray-700 text-blue-600"
                                                {{ in_array($sublet->id, old('sublet_ids', $jobOrderId ? $unbilledSublets->pluck('id')->all() : [])) ? 'checked' : '' }}>
                                        </td>
                                        <td class="px-3 py-2">{{ $sublet->jobOrder->unique_id ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ $sublet->service_name }}</td>
                                        <td class="px-3 py-2 text-right">{{ $sublet->quantity }}</td>
                                        <td class="px-3 py-2 text-right">Rp {{ number_format((float) $sublet->vendor_cost, 0, ',', '.') }}</td>
                                        <td class="px-3 py-2 text-right">Rp {{ number_format((float) $sublet->vendor_total, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-3 py-4 text-center text-gray-400">
                                            Pilih vendor untuk menampilkan item sublet yang belum ditagihkan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Total Tagihan -->
                <div class="bg-gray-700 rounded-md p-4 mb-6 flex justify-between items-center">
                    <span class="text-gray-300 font-medium">Total Tagihan (Rp)</span>
                    <input type="number" step="0.01" id="bill-total" value="{{ $initialTotal }}" readonly
                        class="w-64 bg-gray-800 border border-gray-600 rounded-md text-white text-right font-bold px-3 py-2">
                </div>

                <x-payment-terms-builder
                    :show-pay-now="true"
                    pay-now-label="Langsung catat Cash OUT (Lunas)"
                    total-input-selector="#bill-total"
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-300 mb-2">Catatan</label>
                        <textarea name="notes" id="notes" rows="3"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">{{ old('notes') }}</textarea>
                    </div>
                    <div>
                        <label for="attachment" class="block text-sm font-medium text-gray-300 mb-2">Lampiran Nota Supplier (Opsional)</label>
                        <input type="file" name="attachment" id="attachment"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-gray-300 text-sm px-3 py-2">
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('bills.index') }}" class="bg-gray-600 hover:bg-gray-500 text-white px-5 py-2 rounded-md">Batal</a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md">Simpan Tagihan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const sourceSelect = document.getElementById('source_type');
            const poSection = document.getElementById('source-purchase-section');
            const subletSection = document.getElementById('source-sublet-section');
            const poSelect = document.getElementById('purchase_id');
            const vendorSelect = document.getElementById('sublet_supplier_id');
            const subletBody = document.getElementById('sublet-checkbox-body');
            const totalInput = document.getElementById('bill-total');
            const jobOrderId = @json($jobOrderId);

            const formatRp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(val);

            const recalcTotal = () => {
                let total = 0;
                if (sourceSelect.value === 'purchase') {
                    const opt = poSelect.options[poSelect.selectedIndex];
                    total = parseFloat(opt?.dataset.total || 0) || 0;
                } else {
                    subletBody.querySelectorAll('.sublet-pick:checked').forEach(cb => {
                        total += parseFloat(cb.dataset.amount || 0) || 0;
                    });
                }
                totalInput.value = total.toFixed(2);
                document.dispatchEvent(new Event('payment-terms:total-updated'));
            };

            const syncSource = () => {
                const isPo = sourceSelect.value === 'purchase';
                poSection.classList.toggle('hidden', !isPo);
                subletSection.classList.toggle('hidden', isPo);
                poSelect.disabled = !isPo;
                poSelect.required = isPo;
                vendorSelect.disabled = isPo;
                vendorSelect.required = !isPo;
                recalcTotal();
            };

            vendorSelect.addEventListener('change', () => {
                const vendorId = vendorSelect.value;
                if (!vendorId) {
                    subletBody.innerHTML = '<tr><td colspan="6" class="px-3 py-4 text-center text-gray-400">Pilih vendor terlebih dahulu.</td></tr>';
                    recalcTotal();
                    return;
                }
                const params = jobOrderId ? `?job_order_id=${encodeURIComponent(jobOrderId)}` : '';
                fetch(`/bills/unbilled-sublets/${vendorId}${params}`)
                    .then(r => r.json())
                    .then(rows => {
                        if (!rows.length) {
                            subletBody.innerHTML = '<tr><td colspan="6" class="px-3 py-4 text-center text-gray-400">Tidak ada item sublet belum ditagihkan untuk vendor ini.</td></tr>';
                            recalcTotal();
                            return;
                        }
                        subletBody.innerHTML = rows.map(row => `
                            <tr>
                                <td class="px-3 py-2">
                                    <input type="checkbox" name="sublet_ids[]" value="${row.id}" data-amount="${row.vendor_total}"
                                        class="sublet-pick rounded border-gray-500 bg-gray-700 text-blue-600">
                                </td>
                                <td class="px-3 py-2">${row.wo_number}</td>
                                <td class="px-3 py-2">${String(row.service_name).replace(/</g, '&lt;')}</td>
                                <td class="px-3 py-2 text-right">${row.quantity}</td>
                                <td class="px-3 py-2 text-right">${formatRp(row.vendor_cost)}</td>
                                <td class="px-3 py-2 text-right">${formatRp(row.vendor_total)}</td>
                            </tr>
                        `).join('');
                        subletBody.querySelectorAll('.sublet-pick').forEach(cb => cb.addEventListener('change', recalcTotal));
                        recalcTotal();
                    });
            });

            sourceSelect.addEventListener('change', syncSource);
            poSelect.addEventListener('change', recalcTotal);
            subletBody.querySelectorAll('.sublet-pick').forEach(cb => cb.addEventListener('change', recalcTotal));

            syncSource();
        })();
    </script>
@endpush
