@extends('layouts.dashboard')

@section('title', 'Laporan Pendapatan PIC')

@section('content')
    <div class="bg-gray-800 shadow overflow-hidden">
        <div class="p-4 flex flex-col sm:flex-row sm:justify-between justify-start sm:items-center items-start border-b border-gray-600">
            <div>
                <h2 class="sm:text-xl text-sm font-semibold text-white">Laporan Pendapatan PIC</h2>
                <p class="text-sm text-gray-400 mt-1">Sumber: WO completed dengan invoice services paid (tanggal invoice).</p>
            </div>
            <form method="GET" class="flex flex-col sm:flex-row items-center sm:space-x-2 space-x-0 sm:space-y-0 space-y-2 py-2 sm:py-0 w-full sm:w-fit">
                <input type="date" name="start_date" value="{{ $startDate }}"
                    class="bg-gray-700 border border-gray-600 text-white rounded-md px-3 py-2 w-full sm:w-fit">
                <span class="text-gray-400">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}"
                    class="bg-gray-700 border border-gray-600 text-white rounded-md px-3 py-2 w-full sm:w-fit">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 w-full sm:w-fit rounded-md">
                    Filter
                </button>
            </form>
        </div>

        <div class="p-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 mb-1">Total PIC</h3>
                    <p class="text-2xl font-bold text-white">{{ $summary->count() }}</p>
                </div>
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 mb-1">Total Jasa</h3>
                    <p class="text-2xl font-bold text-white">{{ $summary->sum('services_count') }}</p>
                </div>
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <h3 class="text-sm font-medium text-gray-300 mb-1">Total Pendapatan PIC</h3>
                    <p class="text-2xl font-bold text-green-500">Rp {{ number_format($summary->sum('total_income'), 2, ',', '.') }}</p>
                </div>
            </div>

            <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-400">
                        <thead class="text-xs uppercase bg-gray-800 text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Karyawan</th>
                                <th class="px-4 py-3">Jabatan</th>
                                <th class="px-4 py-3 text-right">Jumlah Jasa</th>
                                <th class="px-4 py-3 text-right">Jumlah WO</th>
                                <th class="px-4 py-3 text-right">Total Pendapatan</th>
                                <th class="px-4 py-3 text-center">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($summary as $row)
                                <tr class="border-b border-gray-600 hover:bg-gray-600/40">
                                    <td class="px-4 py-3 text-white">{{ $row['employee']->name }}</td>
                                    <td class="px-4 py-3">{{ $row['employee']->position ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['services_count'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row['wo_count'] }}</td>
                                    <td class="px-4 py-3 text-right text-green-400 font-medium">Rp {{ number_format($row['total_income'], 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <button type="button"
                                            class="pic-report-detail inline-flex items-center gap-2 px-3 py-1 bg-gray-600 hover:bg-gray-500 text-white rounded-md text-xs"
                                            data-employee-id="{{ $row['employee']->id }}"
                                            data-employee-name="{{ $row['employee']->name }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Lihat
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-400">Tidak ada pendapatan PIC pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($summary->isNotEmpty())
                            <tfoot>
                                <tr class="bg-gray-800 text-white font-semibold">
                                    <td class="px-4 py-3" colspan="4">Total</td>
                                    <td class="px-4 py-3 text-right text-green-400">Rp {{ number_format($summary->sum('total_income'), 2, ',', '.') }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div id="pic-report-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50" style="display:none;">
        <div class="bg-gray-800 rounded-lg shadow-xl border border-gray-700 w-full max-w-6xl mx-4 max-h-[90vh] flex flex-col">
            <div class="flex justify-between items-center p-4 border-b border-gray-700">
                <div>
                    <h3 class="text-lg font-semibold text-white">Detail Pendapatan PIC</h3>
                    <p id="pic-report-subtitle" class="text-sm text-gray-400 mt-1"></p>
                </div>
                <button type="button" id="pic-report-close" class="text-gray-400 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="p-4 overflow-auto">
                <div id="pic-report-loading" class="text-sm text-gray-400">Memuat data...</div>
                <div id="pic-report-empty" class="hidden text-sm text-gray-400">Tidak ada detail pendapatan.</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-400">
                        <thead class="text-xs uppercase bg-gray-700 text-gray-300">
                            <tr>
                                <th class="px-3 py-2">Tgl Invoice</th>
                                <th class="px-3 py-2">WO</th>
                                <th class="px-3 py-2">Customer / Kendaraan</th>
                                <th class="px-3 py-2">Jasa</th>
                                <th class="px-3 py-2 text-right">Harga Setelah Diskon</th>
                                <th class="px-3 py-2 text-right">Jml PIC</th>
                                <th class="px-3 py-2 text-right">Pendapatan PIC</th>
                            </tr>
                        </thead>
                        <tbody id="pic-report-body"></tbody>
                        <tfoot>
                            <tr class="bg-gray-700 text-white font-semibold">
                                <td colspan="6" class="px-3 py-2">Total</td>
                                <td id="pic-report-total" class="px-3 py-2 text-right text-green-400">Rp 0,00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="flex justify-end gap-3 p-4 border-t border-gray-700">
                <button type="button" id="pic-report-close-btn" class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-md text-sm">Tutup</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('pic-report-modal');
        const body = document.getElementById('pic-report-body');
        const subtitle = document.getElementById('pic-report-subtitle');
        const loading = document.getElementById('pic-report-loading');
        const empty = document.getElementById('pic-report-empty');
        const totalEl = document.getElementById('pic-report-total');
        const startDate = @json($startDate);
        const endDate = @json($endDate);

        function formatRupiah(value) {
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function openModal() {
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }

        document.getElementById('pic-report-close').addEventListener('click', closeModal);
        document.getElementById('pic-report-close-btn').addEventListener('click', closeModal);
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        document.querySelectorAll('.pic-report-detail').forEach(button => {
            button.addEventListener('click', async function () {
                const employeeId = this.dataset.employeeId;
                const employeeName = this.dataset.employeeName;
                subtitle.textContent = employeeName + ' | Periode: ' + startDate + ' s/d ' + endDate;
                body.innerHTML = '';
                totalEl.textContent = formatRupiah(0);
                loading.classList.remove('hidden');
                empty.classList.add('hidden');
                openModal();

                try {
                    const url = `{{ url('/reports/pic-income') }}/${employeeId}?start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}`;
                    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await response.json();
                    const rows = data.rows || [];

                    loading.classList.add('hidden');

                    if (!rows.length) {
                        empty.classList.remove('hidden');
                        return;
                    }

                    body.innerHTML = rows.map(row => {
                        const customerVehicle = [row.customer, row.vehicle].filter(Boolean).join(' / ') || '-';
                        const woUrl = row.job_order_id ? `{{ url('/job-orders') }}/${row.job_order_id}` : '#';
                        return `
                            <tr class="border-b border-gray-600">
                                <td class="px-3 py-2">${row.invoice_date || '-'}</td>
                                <td class="px-3 py-2"><a href="${woUrl}" class="text-blue-400 hover:text-blue-300">${row.job_order_number || '-'}</a></td>
                                <td class="px-3 py-2">${customerVehicle}</td>
                                <td class="px-3 py-2">${row.service || '-'}</td>
                                <td class="px-3 py-2 text-right">${formatRupiah(row.price_after_diskon)}</td>
                                <td class="px-3 py-2 text-right">${row.pic_count || 0}</td>
                                <td class="px-3 py-2 text-right text-green-400">${formatRupiah(row.income)}</td>
                            </tr>
                        `;
                    }).join('');

                    totalEl.textContent = formatRupiah(data.total || 0);
                } catch (error) {
                    loading.classList.add('hidden');
                    body.innerHTML = `<tr><td colspan="7" class="px-3 py-4 text-center text-red-400">Gagal memuat detail.</td></tr>`;
                }
            });
        });
    });
</script>
@endpush
