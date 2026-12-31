@extends('layouts.dashboard')

@section('title', 'Catat Cash IN / OUT')
@section('content')
    @php
        $activeType = old('type', $type ?? 'in');
        $activeMode = old('out_mode', $mode ?? 'bill');
    @endphp
    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <h2 class="text-xl font-semibold text-white">Catat Transaksi Kas (Cash IN / OUT)</h2>
            <a href="{{ route('cash-transactions.index') }}"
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

            <form action="{{ route('cash-transactions.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-300 mb-2">Arah Transaksi</label>
                        <select name="type" id="type" required
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                            <option value="in" {{ $activeType === 'in' ? 'selected' : '' }}>Cash IN (Uang Masuk — Invoice SO/WO)</option>
                            <option value="out" {{ $activeType === 'out' ? 'selected' : '' }}>Cash OUT (Uang Keluar — Tagihan / Operasional)</option>
                        </select>
                    </div>
                    <div>
                        <label for="transaction_date" class="block text-sm font-medium text-gray-300 mb-2">Tanggal Transaksi</label>
                        <input type="date" name="transaction_date" id="transaction_date"
                            value="{{ old('transaction_date', date('Y-m-d')) }}" required
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                    </div>
                    <div>
                        <label for="payment_method" class="block text-sm font-medium text-gray-300 mb-2">Metode Pembayaran</label>
                        <select name="payment_method" id="payment_method" required
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                            <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Transfer Bank</option>
                            <option value="qris" {{ old('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                            <option value="other" {{ old('payment_method') === 'other' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>
                </div>

                <!-- CASH IN: Invoice selector -->
                <div id="cash-in-section" class="{{ $activeType === 'in' ? '' : 'hidden' }} bg-gray-700/50 border border-gray-600 rounded-lg p-4 space-y-4">
                    <div>
                        <label for="invoice_id" class="block text-sm font-medium text-gray-300 mb-2">Pilih Invoice (SO / WO)</label>
                        <select name="invoice_id" id="invoice_id"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                            <option value="">-- Pilih Invoice belum lunas --</option>
                            @foreach ($unpaidInvoices as $inv)
                                <option value="{{ $inv['id'] }}"
                                    {{ (int) old('invoice_id', $selectedInvoiceId ?? 0) === (int) $inv['id'] ? 'selected' : '' }}>
                                    {{ $inv['number'] }} ({{ $inv['tipe'] === 'sales' ? 'SO' : 'WO' }}) — {{ $inv['customer_name'] }} — Sisa Rp {{ number_format($inv['remaining_amount'], 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="in-term-box" class="hidden">
                        <label for="in_payment_term_id" class="block text-sm font-medium text-gray-300 mb-2">Pilih Tahapan Pembayaran</label>
                        <select name="payment_term_id" id="in_payment_term_id"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2"></select>
                    </div>
                </div>

                <!-- CASH OUT: Bill or Operational -->
                <div id="cash-out-section" class="{{ $activeType === 'out' ? '' : 'hidden' }} bg-gray-700/50 border border-gray-600 rounded-lg p-4 space-y-4">
                    <div class="flex gap-6">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-200 cursor-pointer">
                            <input type="radio" name="out_mode" value="bill" {{ $activeMode === 'bill' ? 'checked' : '' }} class="out-mode-radio text-blue-600">
                            <span>Bayar Tagihan (PO / Sublet)</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-gray-200 cursor-pointer">
                            <input type="radio" name="out_mode" value="operational" {{ $activeMode === 'operational' ? 'checked' : '' }} class="out-mode-radio text-blue-600">
                            <span>Pengeluaran Operasional (Tanpa Referensi)</span>
                        </label>
                    </div>

                    <div id="out-bill-box" class="space-y-4">
                        <div>
                            <label for="bill_id" class="block text-sm font-medium text-gray-300 mb-2">Pilih Tagihan (PO / Sublet)</label>
                            <select name="bill_id" id="bill_id"
                                class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                                <option value="">-- Pilih Tagihan belum lunas --</option>
                                @foreach ($unpaidBills as $bill)
                                    <option value="{{ $bill['id'] }}"
                                        {{ (int) old('bill_id', $selectedBillId ?? 0) === (int) $bill['id'] ? 'selected' : '' }}>
                                        {{ $bill['number'] }} ({{ $bill['source_type'] === 'sublet' ? 'Sublet' : 'PO' }}) — {{ $bill['supplier_name'] }} — Sisa Rp {{ number_format($bill['remaining_amount'], 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div id="out-term-box" class="hidden">
                            <label for="out_payment_term_id" class="block text-sm font-medium text-gray-300 mb-2">Pilih Tahapan Pembayaran</label>
                            <select name="payment_term_id" id="out_payment_term_id"
                                class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2"></select>
                        </div>
                    </div>

                    <div id="out-operational-box" class="hidden">
                        <label for="expense_category_id" class="block text-sm font-medium text-gray-300 mb-2">Kategori Pengeluaran</label>
                        <select name="expense_category_id" id="expense_category_id"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ (int) old('expense_category_id') === (int) $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-300 mb-2">Nominal (Rp)</label>
                        <input type="text" inputmode="numeric" name="amount" id="amount"
                            value="{{ old('amount') }}" placeholder="Rp 0" required
                            class="rupiah-input w-full bg-gray-700 border border-gray-600 rounded-md text-white text-right font-semibold px-3 py-2">
                        <p id="amount-allocation-hint" class="hidden mt-1.5 text-xs"></p>
                    </div>
                    <div>
                        <label for="attachment" class="block text-sm font-medium text-gray-300 mb-2">Bukti Transfer / Nota (Opsional)</label>
                        <input type="file" name="attachment" id="attachment"
                            class="w-full bg-gray-700 border border-gray-600 rounded-md text-gray-300 text-sm px-3 py-2">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-300 mb-2">Keterangan</label>
                    <textarea name="description" id="description" rows="3"
                        placeholder="Wajib untuk pengeluaran operasional, contoh: Pembelian makan siang karyawan"
                        class="w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2">{{ old('description') }}</textarea>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('cash-transactions.index') }}" class="bg-gray-600 hover:bg-gray-500 text-white px-5 py-2 rounded-md">Batal</a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md">Simpan Transaksi Kas</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const invoices = @json($unpaidInvoices);
            const bills = @json($unpaidBills);

            const typeSelect = document.getElementById('type');
            const inSection = document.getElementById('cash-in-section');
            const outSection = document.getElementById('cash-out-section');
            const invoiceSelect = document.getElementById('invoice_id');
            const inTermBox = document.getElementById('in-term-box');
            const inTermSelect = document.getElementById('in_payment_term_id');
            const billSelect = document.getElementById('bill_id');
            const outTermBox = document.getElementById('out-term-box');
            const outTermSelect = document.getElementById('out_payment_term_id');
            const outBillBox = document.getElementById('out-bill-box');
            const outOpBox = document.getElementById('out-operational-box');
            const categorySelect = document.getElementById('expense_category_id');
            const amountInput = document.getElementById('amount');

            const amountHint = document.getElementById('amount-allocation-hint');

            const fmtRp = (v) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(v) || 0));
            const parseAmount = (v) => window.parseRupiah ? window.parseRupiah(v) : (parseFloat(String(v || '').replace(/[^\d.-]/g, '')) || 0);
            const setAmountValue = (v) => {
                amountInput.value = v !== '' && v !== null && v !== undefined ? Math.round(Number(v) || 0) : '';
                if (window.formatRupiahInput) window.formatRupiahInput(amountInput);
                updateAllocationHint();
            };
            const selectedOutMode = () => document.querySelector('.out-mode-radio:checked')?.value || 'bill';

            const updateAllocationHint = () => {
                if (!amountHint) return;
                const val = parseAmount(amountInput.value);
                const isIn = typeSelect.value === 'in';
                const mode = selectedOutMode();

                amountHint.className = 'hidden mt-1.5 text-xs';
                amountHint.textContent = '';

                if (val <= 0) return;

                let doc = null;
                let termSel = null;
                if (isIn) {
                    doc = invoices.find(x => String(x.id) === String(invoiceSelect.value));
                    termSel = inTermSelect;
                } else if (mode === 'bill') {
                    doc = bills.find(x => String(x.id) === String(billSelect.value));
                    termSel = outTermSelect;
                }
                if (!doc) return;

                const docRem = Number(doc.remaining_amount) || 0;
                if (val > docRem + 0.01) {
                    amountHint.textContent = `Nominal melebihi sisa total tagihan (${fmtRp(docRem)}).`;
                    amountHint.className = 'mt-1.5 text-xs text-red-400';
                    return;
                }

                if (doc.payment_type === 'installment' && termSel && !termSel.disabled) {
                    const opt = termSel.options[termSel.selectedIndex];
                    const termRem = Number(opt?.dataset.remaining || 0);
                    if (termRem > 0 && val > termRem + 0.01) {
                        amountHint.textContent = `Kelebihan ${fmtRp(val - termRem)} akan otomatis dialokasikan ke tahapan berikutnya.`;
                        amountHint.className = 'mt-1.5 text-xs text-blue-400';
                    } else if (termRem > 0 && val < termRem - 0.01) {
                        amountHint.textContent = `Pembayaran sebagian — sisa tahapan setelah ini: ${fmtRp(termRem - val)}.`;
                        amountHint.className = 'mt-1.5 text-xs text-yellow-400';
                    }
                }
            };

            const syncInvoiceTerms = (autofill = true) => {
                const inv = invoices.find(x => String(x.id) === String(invoiceSelect.value));
                if (!inv) {
                    inTermBox.classList.add('hidden');
                    inTermSelect.disabled = true;
                    inTermSelect.innerHTML = '';
                    updateAllocationHint();
                    return;
                }
                if (inv.payment_type === 'installment' && inv.terms.length) {
                    inTermBox.classList.remove('hidden');
                    inTermSelect.disabled = false;
                    inTermSelect.innerHTML = inv.terms.map(t =>
                        `<option value="${t.id}" data-remaining="${t.remaining_amount}">${t.sequence}. ${t.name} — Sisa ${fmtRp(t.remaining_amount)}</option>`
                    ).join('');
                    if (autofill) setAmountValue(inv.terms[0].remaining_amount);
                } else {
                    inTermBox.classList.add('hidden');
                    inTermSelect.disabled = true;
                    inTermSelect.innerHTML = '';
                    if (autofill) setAmountValue(inv.remaining_amount);
                }
                updateAllocationHint();
            };

            const syncBillTerms = (autofill = true) => {
                const bill = bills.find(x => String(x.id) === String(billSelect.value));
                if (!bill) {
                    outTermBox.classList.add('hidden');
                    outTermSelect.disabled = true;
                    outTermSelect.innerHTML = '';
                    updateAllocationHint();
                    return;
                }
                if (bill.payment_type === 'installment' && bill.terms.length) {
                    outTermBox.classList.remove('hidden');
                    outTermSelect.disabled = false;
                    outTermSelect.innerHTML = bill.terms.map(t =>
                        `<option value="${t.id}" data-remaining="${t.remaining_amount}">${t.sequence}. ${t.name} — Sisa ${fmtRp(t.remaining_amount)}</option>`
                    ).join('');
                    if (autofill) setAmountValue(bill.terms[0].remaining_amount);
                } else {
                    outTermBox.classList.add('hidden');
                    outTermSelect.disabled = true;
                    outTermSelect.innerHTML = '';
                    if (autofill) setAmountValue(bill.remaining_amount);
                }
                updateAllocationHint();
            };

            const syncMode = (autofill = false) => {
                const isIn = typeSelect.value === 'in';
                const mode = selectedOutMode();

                inSection.classList.toggle('hidden', !isIn);
                outSection.classList.toggle('hidden', isIn);

                invoiceSelect.disabled = !isIn;
                invoiceSelect.required = isIn;

                if (isIn) {
                    billSelect.disabled = true;
                    billSelect.required = false;
                    outTermSelect.disabled = true;
                    categorySelect.disabled = true;
                    categorySelect.required = false;
                    syncInvoiceTerms(autofill);
                } else {
                    inTermSelect.disabled = true;
                    const isBill = mode === 'bill';
                    outBillBox.classList.toggle('hidden', !isBill);
                    outOpBox.classList.toggle('hidden', isBill);
                    billSelect.disabled = !isBill;
                    billSelect.required = isBill;
                    categorySelect.disabled = isBill;
                    categorySelect.required = !isBill;
                    if (isBill) {
                        syncBillTerms(autofill);
                    } else {
                        outTermSelect.disabled = true;
                    }
                }
            };

            typeSelect.addEventListener('change', () => syncMode(true));
            document.querySelectorAll('.out-mode-radio').forEach(r => r.addEventListener('change', () => syncMode(true)));
            invoiceSelect.addEventListener('change', () => syncInvoiceTerms(true));
            billSelect.addEventListener('change', () => syncBillTerms(true));
            inTermSelect.addEventListener('change', () => {
                const opt = inTermSelect.options[inTermSelect.selectedIndex];
                if (opt?.dataset.remaining) setAmountValue(opt.dataset.remaining);
            });
            outTermSelect.addEventListener('change', () => {
                const opt = outTermSelect.options[outTermSelect.selectedIndex];
                if (opt?.dataset.remaining) setAmountValue(opt.dataset.remaining);
            });
            amountInput.addEventListener('input', updateAllocationHint);

            syncMode(!amountInput.value);
            if (window.formatRupiahInput) window.formatRupiahInput(amountInput);
            updateAllocationHint();
        })();
    </script>
@endpush
