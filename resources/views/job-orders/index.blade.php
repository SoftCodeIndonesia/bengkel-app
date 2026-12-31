@extends('layouts.dashboard')

@section('title', 'Job Orders')
@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <style>
        .dataTables_wrapper .dataTables_filter input {
            background-color: #374151;
            /* bg-gray-700 */
            border-color: #4b5563;
            /* border-gray-600 */
            color: #f3f4f6;
            /* text-gray-300 */
        }


        #datatables-index {
            border-bottom: 1px solid #4b5563 !important;
        }

        /* Tambahan styling untuk dark mode */
        #datatables-index tbody tr {
            background-color: transparent !important;
            /* Background dark dan border */
        }

        .dataTables_info {
            color: #f3f4f6 !important;
        }

        .wo-tabs {
            display: flex;
            gap: 0.5rem;
            border-bottom: 1px solid #4b5563;
            margin-bottom: 1rem;
        }

        .wo-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #9ca3af;
            background: transparent;
            border: 0;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            cursor: pointer;
            transition: color 0.15s ease, border-color 0.15s ease;
        }

        .wo-tab-btn:hover {
            color: #e5e7eb;
        }

        .wo-tab-btn.is-active {
            color: #60a5fa;
            border-bottom-color: #3b82f6;
        }

        .wo-tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.5rem;
            padding: 0.125rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            background-color: #374151;
            color: #d1d5db;
        }

        .wo-tab-btn.is-active .wo-tab-badge {
            background-color: #1d4ed8;
            color: #ffffff;
        }
    </style>
@endpush
@section('content')
    <div class="bg-gray-800 shadow overflow-hidden">
        <div class="p-4 flex flex-col sm:flex-row justify-between items-center border-b border-gray-600">
            <h2 class="text-xl text-start font-semibold text-white">Job Orders</h2>
            <div class="flex flex-col sm:flex-row w-full sm:w-fit items-center sm:space-x-4 space-x-0">
                <form method="GET" class="flex flex-col sm:flex-row items-center w-full mb-3 sm:mb-0 sm:w-fit space-x-2"
                    id="form-filter">
                    <input type="date" name="start_date"
                        class="bg-gray-700 border border-gray-600 text-white rounded-md px-3 py-2 w-full sm:w-fit ">
                    <span class="text-gray-400">s/d</span>
                    <input type="date" name="end_date"
                        class="bg-gray-700 border border-gray-600 text-white rounded-md px-3 mb-3 sm:mb-0 py-2 w-full sm:w-fit">
                    @php
                        $statusText = [
                            'draft' => 'Draft',
                            'progress' => 'Progress',
                            'completed' => 'Selesai',
                            'cancelled' => 'Batal',
                        ];
                    @endphp
                    <select name="status" id="status"
                        class="w-full sm:w-fit bg-gray-800 border border-gray-600 rounded-md text-white mb-3 sm:mb-0 px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Semua Status</option>
                        @foreach ($statusText as $key => $item)
                            <option value="{{ $key }}">{{ $item }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="reset-filter"
                        class="bg-gray-600 hover:bg-gray-700 text-white px-4 mb-3 sm:mb-0 py-2 w-full rounded-md">
                        Reset
                    </button>
                    <button type="submit" class="bg-green-600 hover:bg-blue-700 w-full text-white px-4 py-2 rounded-md">
                        Filter
                    </button>
                </form>
                <a href="{{ route('job-orders.create') }}"
                    class="text-white bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg w-full flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6v6m0 0v6m0-6h6m-6 0H6">
                        </path>
                    </svg>
                    Buat Job Order
                </a>
            </div>


        </div>

        <div class="p-4">
            <div class="wo-tabs" role="tablist" aria-label="Kategori Work Order">
                <button type="button" role="tab" class="wo-tab-btn is-active" data-tab="active" aria-selected="true">
                    <span>WO Aktif</span>
                    <span class="wo-tab-badge" id="active-wo-count">{{ $activeCount ?? 0 }}</span>
                </button>
                <button type="button" role="tab" class="wo-tab-btn" data-tab="history" aria-selected="false">
                    <span>History</span>
                    <span class="wo-tab-badge" id="history-wo-count">{{ $historyCount ?? 0 }}</span>
                </button>
            </div>
            <div class="relative overflow-x-auto">
                <table class="w-full text-sm text-left rtl:text-right  text-gray-400" id="datatables-index">
                    <thead class="uppercase bg-gray-700 text-gray-400">
                        <tr>
                            <th class="p-3">No</th>
                            <th class="p-3">Nomor JO</th>
                            <th class="p-3">Pelanggan</th>
                            <th class="p-3">Kendaraan</th>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Status Invoice</th>
                            <th class="p-3">Total</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                    </tbody>
                </table>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            console.log('ok');
            let activeTab = 'active';
            var table = $('#datatables-index').DataTable({
                order: [],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('job-orders.index') }}",
                    data: function(d) {
                        d.start_date = $('input[name="start_date"]').val();
                        d.end_date = $('input[name="end_date"]').val();
                        d.status = $('#status').val();
                        d.tab = activeTab;
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'unique_id',
                        name: 'unique_id',
                        orderable: false,
                    },
                    {
                        data: 'customer_name',
                        name: 'customerVehicle.customer.name',
                        orderable: false,
                    },
                    {
                        data: 'vehicle',
                        name: 'customerVehicle.vehicle.merk',
                        orderable: false,
                    },
                    {
                        data: 'service_at',
                        name: 'service_at',
                        orderable: true,
                    },
                    {
                        data: 'status_badge',
                        name: 'status',
                        orderable: false
                    },
                    {
                        data: 'invoice_status_badge',
                        name: 'invoice_status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'formatted_total',
                        name: 'total',
                        orderable: true,
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ],

                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                },
                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"<"mb-4 md:mb-0"l><"flex items-center"f>>rt<"flex flex-col md:flex-row justify-between items-center mt-4"<"mb-4 md:mb-0"i><"pagination"p>>',
                initComplete: function() {
                    // Styling untuk search input
                    $('.dataTables_length label').addClass(
                        'text-gray-400'
                    );
                    $('.dataTables_filter label').addClass(
                        'text-gray-400'
                    );

                    $('.dataTables_info').addClass(
                        'text-gray-400'
                    );


                    $('.dataTables_filter input').addClass(
                        'bg-gray-700 border border-gray-600 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500'
                    );

                    // Styling untuk length menu
                    $('.dataTables_length select').addClass(
                        'bg-gray-700 border border-gray-600 text-green-600 rounded-md shadow-sm py-1 px-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500'
                    );
                    $('.dataTables_processing')
                        .css({
                            'background': 'transparent', // bg-gray-800/90
                            'color': 'white',
                        });
                },
                drawCallback: function() {
                    // Styling data info
                    $('.dataTables_info').addClass('text-gray-400');
                    // Styling untuk pagination setelah draw
                    $('.pagination .paginate_button').addClass(
                        'px-3 py-1 mx-1 text-gray-300 bg-gray-700 border border-gray-600 rounded-md hover:bg-gray-600 hover:text-white transition duration-150'
                    );
                    $('.pagination .paginate_button.current').addClass(
                        'bg-blue-600 text-white border-blue-600');

                    $('.dataTables_paginate').addClass('flowbite-pagination');
                    $('.paginate_button').each(function() {
                        // Hapus class bawaan DataTables
                        $(this).removeClass('paginate_button previous next first last');

                        // Tambahkan class sesuai jenis tombol
                        if ($(this).hasClass('current')) {
                            $(this).addClass('active bg-blue-600 text-white');
                        } else if ($(this).hasClass('disabled')) {
                            $(this).addClass('opacity-50 cursor-not-allowed');
                        }
                    });
                }
            });

            table.on('xhr.dt', function(e, settings, json) {
                if (json && typeof json.active_count !== 'undefined') {
                    $('#active-wo-count').text(json.active_count);
                }
                if (json && typeof json.history_count !== 'undefined') {
                    $('#history-wo-count').text(json.history_count);
                }
            });

            $('.wo-tab-btn').on('click', function() {
                const selectedTab = $(this).data('tab');
                if (selectedTab === activeTab) return;

                activeTab = selectedTab;
                $('.wo-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
                $(this).addClass('is-active').attr('aria-selected', 'true');

                if (activeTab === 'history') {
                    $('#status').val('').hide();
                } else {
                    $('#status').show();
                }

                table.ajax.reload();
            });

            $('#form-filter').submit(function(e) {
                e.preventDefault();
                table.draw();
            });

            $('#reset-filter').on('click', function() {
                $('input[name="start_date"]').val('');
                $('input[name="end_date"]').val('');
                $('#status').val('');
                table.draw();
            });
        });

        $(document).on('click', '.delete-jo', function() {
            const salesId = $(this).data('id');
            const joName = $(this).data('name');

            Swal.fire({
                title: 'Hapus Job Order?',
                html: `Anda yakin ingin menghapus Job Order <strong>${joName}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Buat form delete secara dinamis
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = `/job-orders/${salesId}`;

                    // Tambahkan CSRF token
                    const csrfToken = document.createElement('input');
                    csrfToken.type = 'hidden';
                    csrfToken.name = '_token';
                    csrfToken.value = $('meta[name="csrf-token"]').attr('content');
                    form.appendChild(csrfToken);

                    // Tambahkan method spoofing
                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';
                    form.appendChild(methodInput);

                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    </script>
@endpush
