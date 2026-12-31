@props([
    'paymentType' => 'cash',
    'dueDate' => null,
    'terms' => [],
    'totalInputSelector' => '#total',
    'showPayNow' => false,
    'payNowLabel' => 'Langsung catat Cash IN (Lunas)',
])

@php
    $selectedPaymentType = old('payment_type', $paymentType ?: 'cash');
    $selectedDueDate = old('due_date', $dueDate);
    $rawTerms = old('terms');

    if ($rawTerms === null) {
        $rawTerms = collect($terms)->map(function ($term) {
            return [
                'name' => is_array($term) ? ($term['name'] ?? '') : ($term->name ?? ''),
                'amount' => is_array($term) ? ($term['amount'] ?? '') : ($term->amount ?? ''),
                'due_date' => is_array($term)
                    ? ($term['due_date'] ?? '')
                    : ($term->due_date ? $term->due_date->format('Y-m-d') : ''),
            ];
        })->values()->all();
    } else {
        $rawTerms = array_values($rawTerms);
    }

    $initialTermCount = max(2, count($rawTerms));
    $componentId = 'ptb-' . substr(md5($totalInputSelector . uniqid('', true)), 0, 8);
@endphp

<div id="{{ $componentId }}" class="bg-gray-700/60 border border-gray-600 rounded-lg p-4 mb-6 space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        <div>
            <label for="{{ $componentId }}-payment-type" class="block text-sm font-medium text-gray-300 mb-2">
                Tipe Pembayaran <span class="text-red-500">*</span>
            </label>
            <select name="payment_type" id="{{ $componentId }}-payment-type"
                class="ptb-payment-type w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                required>
                <option value="cash" {{ $selectedPaymentType === 'cash' ? 'selected' : '' }}>Cash</option>
                <option value="tempo" {{ $selectedPaymentType === 'tempo' ? 'selected' : '' }}>Tempo</option>
                <option value="installment" {{ $selectedPaymentType === 'installment' ? 'selected' : '' }}>Bertahap</option>
            </select>
            @error('payment_type')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="ptb-tempo-box {{ $selectedPaymentType === 'tempo' ? '' : 'hidden' }}">
            <label for="{{ $componentId }}-due-date" class="block text-sm font-medium text-gray-300 mb-2">
                Tanggal Jatuh Tempo <span class="text-red-500">*</span>
            </label>
            <input type="date" name="due_date" id="{{ $componentId }}-due-date"
                value="{{ $selectedDueDate }}"
                {{ $selectedPaymentType === 'tempo' ? 'required' : 'disabled' }}
                class="ptb-due-date w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            @error('due_date')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="ptb-installment-count-box {{ $selectedPaymentType === 'installment' ? '' : 'hidden' }}">
            <label for="{{ $componentId }}-count" class="block text-sm font-medium text-gray-300 mb-2">
                Jumlah Tahapan <span class="text-red-500">*</span>
            </label>
            <input type="number" id="{{ $componentId }}-count" min="2" max="24"
                value="{{ $initialTermCount }}"
                class="ptb-term-count w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
    </div>

    @if ($showPayNow)
        <div class="ptb-cash-box {{ $selectedPaymentType === 'cash' ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-2 gap-4 items-center bg-gray-800/60 border border-gray-600 rounded-md p-3">
            <label class="inline-flex items-center gap-2 text-sm text-gray-200 cursor-pointer">
                <input type="checkbox" name="pay_now" value="1"
                    {{ old('pay_now') ? 'checked' : '' }}
                    class="ptb-pay-now rounded border-gray-500 bg-gray-700 text-blue-600 focus:ring-blue-500">
                <span>{{ $payNowLabel }}</span>
            </label>
            <div class="ptb-method-box {{ old('pay_now') ? '' : 'hidden' }}">
                <label class="block text-xs text-gray-400 mb-1">Metode Pembayaran</label>
                <select name="payment_method"
                    class="ptb-payment-method w-full bg-gray-700 border border-gray-600 rounded-md text-white px-3 py-2 text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ old('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="other" {{ old('payment_method') === 'other' ? 'selected' : '' }}>Lainnya</option>
                </select>
                @error('payment_method')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endif

    <div class="ptb-terms-wrapper {{ $selectedPaymentType === 'installment' ? '' : 'hidden' }} space-y-3">
        <div class="flex items-center justify-between">
            <h4 class="text-sm font-semibold text-white">Jadwal Tahapan Pembayaran</h4>
            <span class="text-xs text-gray-400">Contoh: DP, Progress 50%, Pelunasan</span>
        </div>

        @error('terms')
            <p class="text-xs text-red-400">{{ $message }}</p>
        @enderror

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-300">
                <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                    <tr>
                        <th class="px-3 py-2 w-12">Tahap</th>
                        <th class="px-3 py-2">Nama Pembayaran <span class="text-red-500">*</span></th>
                        <th class="px-3 py-2 text-right">Nominal (Rp) <span class="text-red-500">*</span></th>
                        <th class="px-3 py-2">Jatuh Tempo (Opsional)</th>
                    </tr>
                </thead>
                <tbody class="ptb-terms-body divide-y divide-gray-600"></tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-gray-800 border border-gray-600 rounded-md p-3 text-sm">
            <div class="flex justify-between">
                <span class="text-gray-400">Total Tagihan:</span>
                <span class="ptb-summary-total font-semibold text-white">Rp 0</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-400">Total Tahapan:</span>
                <span class="ptb-summary-sum font-semibold text-white">Rp 0</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-400">Selisih:</span>
                <span class="ptb-summary-diff font-semibold text-green-400">Rp 0</span>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const root = document.getElementById(@json($componentId));
            if (!root) return;

            const typeSelect = root.querySelector('.ptb-payment-type');
            const tempoBox = root.querySelector('.ptb-tempo-box');
            const dueDateInput = root.querySelector('.ptb-due-date');
            const cashBox = root.querySelector('.ptb-cash-box');
            const payNowCheckbox = root.querySelector('.ptb-pay-now');
            const methodBox = root.querySelector('.ptb-method-box');
            const countBox = root.querySelector('.ptb-installment-count-box');
            const countInput = root.querySelector('.ptb-term-count');
            const termsWrapper = root.querySelector('.ptb-terms-wrapper');
            const termsBody = root.querySelector('.ptb-terms-body');
            const summaryTotal = root.querySelector('.ptb-summary-total');
            const summarySum = root.querySelector('.ptb-summary-sum');
            const summaryDiff = root.querySelector('.ptb-summary-diff');
            const totalSelector = @json($totalInputSelector);

            let termsState = @json($rawTerms);

            const formatRp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            }).format(Math.round(Number(val) || 0));

            const parseTotal = () => {
                const el = document.querySelector(totalSelector);
                if (!el) return 0;
                const raw = String(el.value ?? el.textContent ?? '').trim();
                if (!raw) return 0;
                return window.parseRupiah ? window.parseRupiah(raw) : (parseFloat(raw.replace(/[^0-9.-]/g, '')) || 0);
            };

            const snapshotRows = () => {
                const rows = termsBody.querySelectorAll('tr');
                if (!rows.length) return;
                termsState = [...rows].map(row => ({
                    name: row.querySelector('.ptb-term-name').value,
                    amount: row.querySelector('.ptb-term-amount').value,
                    due_date: row.querySelector('.ptb-term-due').value,
                }));
            };

            const updateSummary = () => {
                const docTotal = parseTotal();
                let sum = 0;
                termsBody.querySelectorAll('.ptb-term-amount').forEach(input => {
                    sum += window.parseRupiah ? window.parseRupiah(input.value) : (parseFloat(input.value) || 0);
                });
                const diff = Math.round((docTotal - sum) * 100) / 100;
                summaryTotal.textContent = formatRp(docTotal);
                summarySum.textContent = formatRp(sum);
                summaryDiff.textContent = (diff < 0 ? '-' : '') + formatRp(Math.abs(diff));
                summaryDiff.classList.toggle('text-green-400', Math.abs(diff) <= 0.01);
                summaryDiff.classList.toggle('text-red-400', Math.abs(diff) > 0.01);
            };

            const renderRows = () => {
                const count = Math.min(24, Math.max(2, parseInt(countInput.value, 10) || 2));
                const isInstallment = typeSelect.value === 'installment';
                termsBody.innerHTML = '';

                for (let i = 0; i < count; i++) {
                    const row = termsState[i] || { name: '', amount: '', due_date: '' };
                    const safeName = String(row.name || '').replace(/"/g, '&quot;');
                    const rawAmt = row.amount ?? '';
                    const safeAmount = rawAmt === '' ? '' : Math.round(window.parseRupiah ? window.parseRupiah(rawAmt) : (parseFloat(rawAmt) || 0));
                    const safeDue = String(row.due_date || '').replace(/"/g, '&quot;');
                    const placeholder = i === 0 ? 'DP' : (i === count - 1 ? 'Pelunasan' : `Progress ${i}`);

                    const tr = document.createElement('tr');
                    tr.className = 'bg-gray-700/40';
                    tr.innerHTML = `
                        <td class="px-3 py-2 font-medium text-gray-300">${i + 1}</td>
                        <td class="px-3 py-2">
                            <input type="text" name="terms[${i}][name]" value="${safeName}" placeholder="${placeholder}"
                                ${isInstallment ? 'required' : 'disabled'}
                                class="ptb-term-name w-full bg-gray-700 border border-gray-600 rounded-md text-white px-2 py-1.5 text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </td>
                        <td class="px-3 py-2">
                            <input type="text" inputmode="numeric" name="terms[${i}][amount]" value="${safeAmount}" placeholder="Rp 0"
                                ${isInstallment ? 'required' : 'disabled'}
                                class="ptb-term-amount rupiah-input w-full bg-gray-700 border border-gray-600 rounded-md text-white px-2 py-1.5 text-sm text-right focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </td>
                        <td class="px-3 py-2">
                            <input type="date" name="terms[${i}][due_date]" value="${safeDue}"
                                ${isInstallment ? '' : 'disabled'}
                                class="ptb-term-due w-full bg-gray-700 border border-gray-600 rounded-md text-white px-2 py-1.5 text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </td>
                    `;
                    const amtEl = tr.querySelector('.ptb-term-amount');
                    if (amtEl.value !== '' && window.formatRupiahInput) {
                        window.formatRupiahInput(amtEl);
                    }
                    amtEl.addEventListener('input', updateSummary);
                    termsBody.appendChild(tr);
                }
                updateSummary();
            };

            const syncVisibility = () => {
                const mode = typeSelect.value;
                if (tempoBox) {
                    tempoBox.classList.toggle('hidden', mode !== 'tempo');
                    dueDateInput.disabled = mode !== 'tempo';
                    dueDateInput.required = mode === 'tempo';
                }
                if (cashBox) {
                    cashBox.classList.toggle('hidden', mode !== 'cash');
                }
                countBox.classList.toggle('hidden', mode !== 'installment');
                termsWrapper.classList.toggle('hidden', mode !== 'installment');
                snapshotRows();
                renderRows();
            };

            typeSelect.addEventListener('change', syncVisibility);
            countInput.addEventListener('change', () => {
                snapshotRows();
                renderRows();
            });
            countInput.addEventListener('input', () => {
                snapshotRows();
                renderRows();
            });
            if (payNowCheckbox && methodBox) {
                payNowCheckbox.addEventListener('change', () => {
                    methodBox.classList.toggle('hidden', !payNowCheckbox.checked);
                });
            }

            const totalEl = document.querySelector(totalSelector);
            if (totalEl) {
                totalEl.addEventListener('input', updateSummary);
                totalEl.addEventListener('change', updateSummary);
            }
            document.addEventListener('payment-terms:total-updated', updateSummary);

            syncVisibility();
        })();
    </script>
@endpush
