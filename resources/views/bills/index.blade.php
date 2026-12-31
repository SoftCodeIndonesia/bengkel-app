@extends('layouts.dashboard')

@section('title', 'Tagihan (PO & Sublet)')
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
            <h2 class="text-xl font-semibold text-white">Tagihan (PO &amp; Sublet)</h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('bills.create', ['source_type' => 'purchase']) }}"
                    class="text-white bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg text-sm">
                    + Buat Tagihan PO
                </a>
                <a href="{{ route('bills.create', ['source_type' => 'sublet']) }}"
                    class="text-white bg-purple-600 hover:bg-purple-700 px-4 py-2 rounded-lg text-sm">
                    + Buat Tagihan Sublet
                </a>
            </div>
        </div>

        <div class="p-4">
            <div class="bg-gray-700 rounded-lg p-4 mb-4">
                <form id="filter-form" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-sm text-gray-300 mb-1">Sumber</label>
                        <select id="filter-source"
                            class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-3 py-2 text-sm">
                            <option value="">Semua Sumber</option>
                            <option value="purchase">PO Sparepart</option>
                            <option value="sublet">Sublet (WO)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-1">Supplier / Vendor</label>
                        <select id="filter-supplier"
                            class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-3 py-2 text-sm">
                            <option value="">Semua Supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-1">Status</label>
                        <select id="filter-status"
                            class="w-full bg-gray-800 border border-gray-600 rounded-md text-white px-3 py-2 text-sm">
                            <option value="">Semua Status</option>
                            <option value="unpaid">Unpaid</option>
                            <option value="partial">Partial</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-300">
                            <input type="checkbox" id="filter-overdue" class="rounded border-gray-500 bg-gray-800 text-red-600">
                            <span>Jatuh Tempo</span>
                        </label>
                        <button type="button" id="reset-filter"
                            class="bg-gray-600 hover:bg-gray-500 text-white px-3 py-2 rounded-md text-sm">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <div class="relative overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-400" id="datatables-index">
                    <thead class="uppercase bg-gray-700 text-gray-300">
                        <tr>
                            <th class="p-3">No</th>
                            <th class="p-3">No. Tagihan</th>
                            <th class="p-3">Sumber</th>
                            <th class="p-3">Supplier / Vendor</th>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Tipe Bayar</th>
                            <th class="p-3 text-right">Total</th>
                            <th class="p-3 text-right">Terbayar</th>
                            <th class="p-3 text-right">Sisa</th>
                            <th class="p-3">Jatuh Tempo</th>
                            <th class="p-3">Status</th>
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
            const table = $('#datatables-index').DataTable({
                order: [],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('bills.index') }}",
                    data: function(d) {
                        d.source_type = $('#filter-source').val();
                        d.supplier_id = $('#filter-supplier').val();
                        d.status = $('#filter-status').val();
                        d.overdue = $('#filter-overdue').is(':checked') ? 1 : '';
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'bill_number', name: 'bill_number' },
                    { data: 'source_label', name: 'source_type', orderable: false, searchable: false },
                    { data: 'supplier_name', name: 'supplier.name', orderable: false },
                    { data: 'bill_date_formatted', name: 'bill_date' },
                    { data: 'payment_type_label', name: 'payment_type', orderable: false, searchable: false },
                    { data: 'total_formatted', name: 'total', className: 'text-right' },
                    { data: 'paid_amount_formatted', name: 'paid_amount', className: 'text-right', orderable: false, searchable: false },
                    { data: 'remaining_amount_formatted', name: 'remaining_amount', className: 'text-right', orderable: false, searchable: false },
                    { data: 'due_date_formatted', name: 'due_date' },
                    { data: 'status_badge', name: 'status', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false },
                ],
                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"<"mb-2 md:mb-0"l><"flex items-center"f>>rt<"flex flex-col md:flex-row justify-between items-center mt-4"<"mb-2 md:mb-0"i><"pagination-container"p>>',
                initComplete: function() {
                    $('.dataTables_length label, .dataTables_filter label, .dataTables_info').addClass('text-gray-400');
                    $('.dataTables_filter input, .dataTables_length select').addClass('bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2');
                },
            });

            $('#filter-source, #filter-supplier, #filter-status, #filter-overdue').on('change', () => table.draw());
            $('#reset-filter').on('click', () => {
                $('#filter-source, #filter-supplier, #filter-status').val('');
                $('#filter-overdue').prop('checked', false);
                table.draw();
            });
        });
    </script>
@endpush
