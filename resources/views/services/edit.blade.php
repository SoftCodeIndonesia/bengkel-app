@extends('layouts.dashboard')

@section('title', 'Edit Jasa')

@section('content')
    <div class="bg-gray-800 rounded-lg shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <h2 class="text-xl font-semibold text-white">Edit Jasa</h2>
            <a href="{{ route('services.index') }}"
                class="text-gray-300 bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg flex items-center border border-gray-600">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali
            </a>
        </div>

        <div class="bg-gray-800 rounded-lg shadow p-6">
            @if ($errors->any())
                <div class="mb-4 p-3 rounded bg-red-900/40 border border-red-600 text-red-200 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $selectedTipe = old('tipe', $service->tipe);
                $existingVendors = $service->subletVendors->map(fn ($v) => [
                    'supplier_id' => $v->supplier_id,
                    'vendor_cost' => (float) $v->vendor_cost,
                    'frt' => (float) ($v->frt ?? 1),
                    'selling_price' => (float) $v->selling_price,
                    'notes' => $v->notes ?? '',
                ])->values()->all();
                $initialVendors = old('vendors', $existingVendors);
            @endphp

            <form action="{{ route('services.update', $service->id) }}" method="POST" id="form-edit">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label for="tipe" class="block text-sm font-medium text-gray-300 mb-2">Kategori Jasa <span
                                class="text-red-500">*</span></label>
                        <select name="tipe" id="tipe"
                            class="mt-1 block w-full bg-gray-700 border border-gray-600 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <option value="jasa" {{ $selectedTipe === 'jasa' ? 'selected' : '' }}>Jasa Reguler (FRT)</option>
                            <option value="sublet" {{ $selectedTipe === 'sublet' ? 'selected' : '' }}>Jasa Sublet (Multi-Vendor)</option>
                        </select>
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-300 mb-2">Nama Jasa <span
                                class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $service->name) }}"
                            class="mt-1 block w-full bg-gray-700 border {{ $errors->has('name') ? 'border-red-500' : 'border-gray-600' }} text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                            required>
                        @error('name')
                            <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Section Jasa Reguler -->
                    <div id="regular-service-fields" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="frt" class="block text-sm font-medium text-gray-300 mb-2">FRT <span
                                    class="text-red-500">*</span></label>
                            <input type="number" name="stok" id="frt" value="{{ old('stok', $service->stok) }}"
                                class="mt-1 block w-full bg-gray-700 border {{ $errors->has('stok') ? 'border-red-500' : 'border-gray-600' }} text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                required min="0" step="0.01">
                            @error('stok')
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="unit_price" class="block text-sm font-medium text-gray-300 mb-2">Harga <span
                                    class="text-red-500">*</span></label>
                            <input type="text" name="unit_price" id="unit_price"
                                value="{{ old('unit_price', $service->unit_price) }}"
                                class="mt-1 block w-full bg-gray-700 border {{ $errors->has('unit_price') ? 'border-red-500' : 'border-gray-600' }} text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                required placeholder="Rp 0" readonly>
                            @error('unit_price')
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Section Jasa Sublet Multi-Vendor -->
                    <div id="sublet-service-fields" class="hidden space-y-3">
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
                            <div>
                                <h3 class="text-base font-medium text-purple-300">Daftar Vendor &amp; Harga Sublet</h3>
                                <p class="text-xs text-gray-400">Satu jasa sublet dapat di-link ke banyak vendor dengan harga vendor dan harga jual masing-masing.</p>
                            </div>
                            <button type="button" id="add-vendor-row"
                                class="px-3 py-1.5 text-sm bg-purple-600 hover:bg-purple-700 text-white rounded-md whitespace-nowrap">
                                + Tambah Vendor
                            </button>
                        </div>

                        @if ($subletVendors->isEmpty())
                            <div class="p-3 rounded bg-yellow-900/30 border border-yellow-600/60 text-yellow-200 text-sm">
                                Belum ada vendor bertipe Sublet.
                                <a href="{{ route('suppliers.create') }}" class="underline font-semibold hover:text-white">Tambah Vendor Sublet terlebih dahulu</a>.
                            </div>
                        @endif

                        <div class="overflow-x-auto border border-gray-600 rounded-lg">
                            <table class="min-w-full divide-y divide-gray-600 bg-gray-700 text-white text-sm">
                                <thead class="uppercase bg-gray-700 text-gray-400 text-xs">
                                    <tr>
                                        <th class="p-2 text-left">Vendor Sublet</th>
                                        <th class="p-2 text-right">Harga Vendor (Modal)</th>
                                        <th class="p-2 text-right">FRT</th>
                                        <th class="p-2 text-right">Harga Jual</th>
                                        <th class="p-2 text-right">Profit</th>
                                        <th class="p-2 text-left">Catatan (Opsional)</th>
                                        <th class="p-2 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="vendor-rows-container">
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-300 mb-2">Deskripsi / Catatan</label>
                        <textarea name="description" id="description" rows="2"
                            class="mt-1 block w-full bg-gray-700 border border-gray-600 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">{{ old('description', $service->description) }}</textarea>
                    </div>
                </div>

                <div class="mt-8 flex justify-end space-x-4">
                    <a href="{{ route('services.index') }}"
                        class="px-4 py-2 text-gray-300 bg-gray-600 hover:bg-gray-500 rounded-lg transition duration-200">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition duration-200">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const base_price = 100000;
            const tipeSelect = document.getElementById('tipe');
            const regularSection = document.getElementById('regular-service-fields');
            const subletSection = document.getElementById('sublet-service-fields');
            const priceInput = document.getElementById('unit_price');
            const frtInput = document.getElementById('frt');
            const vendorContainer = document.getElementById('vendor-rows-container');
            const addVendorBtn = document.getElementById('add-vendor-row');
            const subletVendors = @json($subletVendors->map(fn($v) => ['id' => $v->id, 'name' => $v->name])->values());
            const initialVendors = @json(array_values($initialVendors));
            let vendorIndex = 0;

            function formatRupiah(angka) {
                if (angka === null || angka === undefined || angka === '') return '';
                const num = Math.round(Number(angka) || 0);
                const sign = num < 0 ? '-' : '';
                return sign + 'Rp ' + Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            function escapeHtml(str) {
                return String(str ?? '').replace(/[&<>"']/g, function(ch) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
                });
            }

            function buildVendorOptions(selectedId = '') {
                const opts = ['<option value="">Pilih Vendor...</option>'];
                subletVendors.forEach(v => {
                    const sel = String(v.id) === String(selectedId) ? 'selected' : '';
                    opts.push(`<option value="${v.id}" ${sel}>${escapeHtml(v.name)}</option>`);
                });
                return opts.join('');
            }

            function addVendorRow(data = {}) {
                const idx = vendorIndex++;
                const tr = document.createElement('tr');
                tr.className = 'border-b border-gray-600 vendor-row';
                const frtVal = data.frt ?? 1;
                const hasInitialSell = data.selling_price !== undefined && data.selling_price !== null && data.selling_price !== '';
                const sellVal = hasInitialSell ? Math.round(Number(data.selling_price) || 0) : Math.ceil(base_price * (parseFloat(frtVal) || 0));
                const costVal = data.vendor_cost !== undefined && data.vendor_cost !== null && data.vendor_cost !== ''
                    ? Math.round(Number(data.vendor_cost) || 0)
                    : 0;
                tr.innerHTML = `
                    <td class="p-2 min-w-[200px]">
                        <select name="vendors[${idx}][supplier_id]" required
                            class="vendor-input w-full bg-gray-800 border border-gray-600 text-white rounded-md py-1.5 px-2">
                            ${buildVendorOptions(data.supplier_id ?? '')}
                        </select>
                    </td>
                    <td class="p-2 min-w-[150px]">
                        <input type="text" inputmode="numeric" name="vendors[${idx}][vendor_cost]" value="${escapeHtml(costVal)}" data-allow-zero="1" placeholder="Rp 0" required
                            class="vendor-input vendor-cost rupiah-input w-full bg-gray-800 border border-gray-600 text-white rounded-md py-1.5 px-2 text-right">
                    </td>
                    <td class="p-2 min-w-[90px]">
                        <input type="number" step="0.01" min="0.01" name="vendors[${idx}][frt]" value="${escapeHtml(frtVal)}" required
                            class="vendor-input vendor-frt w-full bg-gray-800 border border-gray-600 text-white rounded-md py-1.5 px-2 text-right">
                    </td>
                    <td class="p-2 min-w-[150px]">
                        <input type="text" inputmode="numeric" name="vendors[${idx}][selling_price]" value="${escapeHtml(sellVal)}" data-allow-zero="1" placeholder="Rp 0" required
                            data-manual="${hasInitialSell ? '1' : '0'}"
                            class="vendor-input vendor-sell rupiah-input w-full bg-gray-800 border border-gray-600 text-white rounded-md py-1.5 px-2 text-right">
                    </td>
                    <td class="p-2 text-right whitespace-nowrap min-w-[120px]">
                        <span class="vendor-profit font-semibold text-green-400">Rp 0</span>
                    </td>
                    <td class="p-2 min-w-[160px]">
                        <input type="text" name="vendors[${idx}][notes]" value="${escapeHtml(data.notes ?? '')}" placeholder="Opsional"
                            class="vendor-input w-full bg-gray-800 border border-gray-600 text-white rounded-md py-1.5 px-2">
                    </td>
                    <td class="p-2 text-center">
                        <button type="button" class="remove-vendor text-red-400 hover:text-red-300 text-xs font-semibold">Hapus</button>
                    </td>
                `;

                const costEl = tr.querySelector('.vendor-cost');
                const frtEl = tr.querySelector('.vendor-frt');
                const sellEl = tr.querySelector('.vendor-sell');
                const profitEl = tr.querySelector('.vendor-profit');

                if (window.formatRupiahInput) {
                    window.formatRupiahInput(costEl);
                    window.formatRupiahInput(sellEl);
                }

                const parseNum = (v) => window.parseRupiah ? window.parseRupiah(v) : (parseFloat(v) || 0);

                const updateProfit = () => {
                    const cost = parseNum(costEl.value);
                    const sell = parseNum(sellEl.value);
                    const profit = sell - cost;
                    profitEl.textContent = formatRupiah(profit) || 'Rp 0';
                    profitEl.className = 'vendor-profit font-semibold ' + (profit >= 0 ? 'text-green-400' : 'text-red-400');
                };

                frtEl.addEventListener('input', () => {
                    if (sellEl.dataset.manual !== '1') {
                        sellEl.value = Math.ceil(base_price * (parseFloat(frtEl.value) || 0));
                        if (window.formatRupiahInput) window.formatRupiahInput(sellEl);
                    }
                    updateProfit();
                });

                sellEl.addEventListener('input', () => {
                    sellEl.dataset.manual = '1';
                    updateProfit();
                });

                costEl.addEventListener('input', updateProfit);
                tr.querySelector('.remove-vendor').addEventListener('click', () => tr.remove());

                vendorContainer.appendChild(tr);
                updateProfit();
                toggleMode();
            }

            function toggleMode() {
                const isSublet = tipeSelect.value === 'sublet';
                regularSection.classList.toggle('hidden', isSublet);
                subletSection.classList.toggle('hidden', !isSublet);

                frtInput.disabled = isSublet;
                priceInput.disabled = isSublet;

                vendorContainer.querySelectorAll('.vendor-input').forEach(el => {
                    el.disabled = !isSublet;
                });

                if (isSublet && vendorContainer.querySelectorAll('.vendor-row').length === 0) {
                    addVendorRow();
                }
            }

            priceInput.addEventListener('input', function() {
                let value = this.value.replace(/\D/g, '');
                this.value = formatRupiah(value);
            });

            frtInput.addEventListener('input', function() {
                priceInput.value = formatRupiah(Math.ceil(base_price * (parseFloat(this.value) || 0)));
            });

            if (priceInput.value && !isNaN(priceInput.value)) {
                priceInput.value = formatRupiah(priceInput.value);
            }

            addVendorBtn.addEventListener('click', () => addVendorRow());
            tipeSelect.addEventListener('change', toggleMode);

            if (initialVendors.length > 0) {
                initialVendors.forEach(v => addVendorRow(v));
            }
            toggleMode();

            document.getElementById('form-edit').addEventListener('submit', function() {
                if (!priceInput.disabled) {
                    priceInput.value = priceInput.value.replace(/\D/g, '');
                }
            });
        });
    </script>
@endpush
