@extends('layouts.dashboard')

@section('title', 'Cash IN / OUT')
@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <style>
        .dataTables_wrapper .dataTables_filter input {
            background-color: #374151;
            border-color: #4b5563;
            color: #f3f4f6;
        }
        #datatables-index {
            border-bottom: 1px solid #4b5563 !important;
        }
        #datatables-index tbody tr {
            background-color: transparent !important;
        }
        .dataTables_info {
            color: #f3f4f6 !important;
        }
    </style>
@endpush

@section('content')
    <div class="bg-gray-800 shadow overflow-hidden">
        <div class="p-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 border-b border-gray-600">
            <div>
                <h2 class="text-xl font-semibold text-white">Cash IN / OUT (1 Pintu)</h2>
                <p class="text-xs text-gray-400">Cash IN wajib dari Invoice (SO/WO). Cash OUT dari Tagihan (PO/Sublet) atau Pengeluaran Operasional.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cash-transactions.create', ['type' => 'in']) }}"
                    class="text-white bg-green-600 hover:bg-green-700 px-4 py-2 rounded-lg text-sm">
                    + Catat Cash IN
                </a>
                <a href="{{ route('cash-transactions.create', ['type' => 'out']) }}"
                    class="text-white bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm">
                    + Catat Cash OUT
                </a>
            </div>
        </div>

        <div class="p-4 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <p class="text-xs uppercase text-gray-400">Total Cash IN</p>
                    <p id="summary-in" class="text-2xl font-bold text-green-400">Rp 0</p>
                </div>
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <p class="text-xs uppercase text-gray-400">Total Cash OUT</p>
                    <p id="summary-out" class="text-2xl font-bold text-red-400">Rp 0</p>
                </div>
                <div class="bg-gray-700 rounded-lg p-4 border border-gray-600">
                    <p class="text-xs uppercase text-gray-400">Arus Kas Bersih</p>
                    <p id="summary-net" class="text-2xl font-bold text-blue-400">Rp 0</p>
                </div>
            </div>

            <div class="bg-gray-700 rounded-lg p-4">
                <form id="filter-form" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Arah Kas</label>
                        <select id="filter-type" class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-2 py-2 text-sm">
                            <option value="">Semua</option>
                            <option value="in" {{ request('type') === 'in' ? 'selected' : '' }}>Cash IN</option>
                            <option value="out" {{ request('type') === 'out' ? 'selected' : '' }}>Cash OUT</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Sumber</label>
                        <select id="filter-source" class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-2 py-2 text-sm">
                            <option value="">Semua Sumber</option>
                            <option value="invoice">Invoice (SO/WO)</option>
                            <option value="bill">Tagihan (PO/Sublet)</option>
                            <option value="operational">Operasional (Tanpa Ref)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Kategori</label>
                        <select id="filter-category" class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-2 py-2 text-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Dari Tanggal</label>
                        <input type="date" id="filter-start" class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-2 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-300 mb-1">Sampai Tanggal</label>
                        <input type="date" id="filter-end" class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-2 py-2 text-sm">
                    </div>
                    <div class="flex gap-2">
                        <select id="filter-method" class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-2 py-2 text-sm">
                            <option value="">Metode</option>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Transfer</option>
                            <option value="qris">QRIS</option>
                            <option value="other">Lainnya</option>
                        </select>
                        <button type="button" id="reset-filter" class="bg-gray-600 hover:bg-gray-500 text-white px-3 py-2 rounded-md text-sm">Reset</button>
                    </div>
                </form>
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-400" id="datatables-index">
                    <thead class="uppercase bg-gray-700 text-gray-300">
                        <tr>
                            <th class="p-3">No</th>
                            <th class="p-3">No. Transaksi</th>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Tipe</th>
                            <th class="p-3">Sumber / Kategori</th>
                            <th class="p-3">Metode</th>
                            <th class="p-3 text-right">Nominal</th>
                            <th class="p-3">Pencatat</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            const fmtRp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n || 0);

            const table = $('#datatables-index').DataTable({
                order: [],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('cash-transactions.index') }}",
                    data: function(d) {
                        d.type = $('#filter-type').val();
                        d.reference_type = $('#filter-source').val();
                        d.expense_category_id = $('#filter-category').val();
                        d.start_date = $('#filter-start').val();
                        d.end_date = $('#filter-end').val();
                        d.payment_method = $('#filter-method').val();
                    },
                    dataSrc: function(json) {
                        $('#summary-in').text(fmtRp(json.total_in));
                        $('#summary-out').text(fmtRp(json.total_out));
                        $('#summary-net').text(fmtRp(json.net_cash_flow));
                        return json.data;
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'transaction_number', name: 'transaction_number' },
                    { data: 'transaction_date_formatted', name: 'transaction_date' },
                    { data: 'type_badge', name: 'type', orderable: false, searchable: false },
                    { data: 'source_label', name: 'description' },
                    { data: 'payment_method_label', name: 'payment_method', orderable: false, searchable: false },
                    { data: 'amount_formatted', name: 'amount', className: 'text-right', orderable: false, searchable: false },
                    { data: 'recorder_name', name: 'recorder.name', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false },
                ],
                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"<"mb-2 md:mb-0"l><"flex items-center"f>>rt<"flex flex-col md:flex-row justify-between items-center mt-4"<"mb-2 md:mb-0"i><"pagination-container"p>>',
            });

            $('#filter-type, #filter-source, #filter-category, #filter-start, #filter-end, #filter-method').on('change', () => table.draw());
            $('#reset-filter').on('click', () => {
                $('#filter-type, #filter-source, #filter-category, #filter-start, #filter-end, #filter-method').val('');
                table.draw();
            });
        });
    </script>
@endpush
