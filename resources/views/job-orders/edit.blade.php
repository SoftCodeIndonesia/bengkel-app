@extends('layouts.dashboard')

@section('title', 'Edit Job Order')
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
    <style>
        /* Custom TomSelect Theme */
        .ts-wrapper {
            --ts-pr-600: #2563eb;
            --ts-pr-200: #93c5fd;
            --ts-option-radius: 0.375rem;
            padding: 5px !important;
        }

        .ts-wrapper .item {
            background: none !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            color: #f3f4f6 !important;
        }

        .ts-wrapper.single .ts-control {
            @apply bg-gray-700 border border-gray-600 text-gray-300;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
        }

        .ts-dropdown,
        .ts-dropdown .active {
            background-color: rgb(57 65 81) !important;
            border-color: rgb(57 65 81) !important;
        }

        .ts-dropdown .option {
            @apply text-gray-300 hover:bg-gray-600;
        }

        .ts-dropdown .active {
            @apply bg-gray-600 text-white;
        }

        .ts-control,
        .ts-control input {
            background-color: transparent !important;
            border: none !important;
            padding: 2px !important;
            color: white;
        }

        .ts-control input {
            @apply bg-gray-700 text-gray-300 placeholder-gray-400;
        }

        .ts-control.focus {
            @apply ring-2 ring-blue-500 border-blue-500;
        }

        .ts-wrapper.error .ts-control {
            @apply border-red-500;
        }

        .ts-wrapper .item {
            @apply bg-gray-600 text-gray-300 rounded;
        }

        .ts-wrapper .clear-button {
            @apply text-gray-400 hover:text-gray-300;
        }

        .section-title {
            @apply text-lg font-medium text-gray-300 mb-3 pb-2 border-b border-gray-600;
        }
    </style>
@endpush

@section('content')
    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div class="p-4 flex justify-between items-center border-b border-gray-600">
            <h2 class="text-xl font-semibold text-white">Edit Job Order</h2>
            <a href="{{ route('job-orders.index') }}"
                class="text-gray-300 bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg flex items-center border border-gray-600">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400"
                role="alert">
                @foreach ($errors->all() as $error)
                    <span class="font-medium">{{ $error }}</span>
                @endforeach
            </div>
        @endif

        <div class="bg-gray-800 rounded-lg shadow p-6">
            <form action="{{ route('job-orders.update', $jobOrder->id) }}" method="POST" id="jobOrderForm">
                @csrf
                @method('PUT')
                <!-- Customer Section -->
                <div class="w-full" id="field-customer_vehicle_id">
                    <label for="customer_vehicle_id" class="block text-sm font-medium text-gray-300 mb-2">
                        Kendaraan Pelanggan
                    </label>
                    <div class="relative w-full">
                        <input type="hidden" name="customer_vehicle_id"
                            value="{{ old('customer_vehicle_id', $jobOrder->customerVehicle->id) }}" />
                        <input type="text" id="customer_vehicle_name"
                            value="{{ old('customer_name', $jobOrder->customerVehicle->customer->name) }}"
                            name="customer_vehicle_name"
                            class="bg-gray-700 border border-gray-600 placeholder-gray-300 text-white text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5"
                            placeholder="Cari Pelanggan....." readonly>
                        <button type="button" id="modal-select-customer"
                            class="absolute top-0 end-0 p-2.5 h-full text-sm font-medium text-white bg-gray-500 rounded-e-lg border border-gray-500 hover:bg-gray-500 focus:ring-4 focus:outline-none focus:ring-blue-300 "><svg
                                class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 20 20">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z" />
                            </svg>
                        </button>
                    </div>
                    @error('customer_vehicle_id')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <button type="button" id="add-customer"
                    class="mt-2 text-blue-500 dark:text-blue-500 hover:text-blue-400 flex items-center">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Tambah Pelanggan Baru
                </button>

                <!-- Customer Details -->
                <div class="mt-4" id="customer-vehicle-detail-container">
                    <div class="bg-gray-700 p-4 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Customer Details -->
                            <div>
                                <h4 class="section-title text-white mb-2">Detail Pelanggan</h4>
                                <div class="space-y-3">
                                    <div>
                                        <p class="text-sm text-gray-300">Nama:</p>
                                        <p class="text-white font-medium" id="customer-name">
                                            {{ $jobOrder->customerVehicle->customer->name }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-300">Telepon:</p>
                                        <p class="text-white font-medium" id="customer-phone">
                                            {{ $jobOrder->customerVehicle->customer->phone ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-300">Email:</p>
                                        <p class="text-white font-medium" id="customer-email">
                                            {{ $jobOrder->customerVehicle->customer->email ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-300">Alamat:</p>
                                        <p class="text-white font-medium" id="customer-address">
                                            {{ $jobOrder->customerVehicle->customer->address ?? '-' }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Vehicle Details -->
                            <div>
                                <h4 class="section-title text-white mb-2">Detail Kendaraan</h4>
                                <div class="space-y-3">
                                    <div>
                                        <p class="text-sm text-gray-300">Merk:</p>
                                        <p class="text-white font-medium" id="vehicle-merk">
                                            {{ $jobOrder->customerVehicle->vehicle->merk ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-300">Tipe:</p>
                                        <p class="text-white font-medium" id="vehicle-type">
                                            {{ $jobOrder->customerVehicle->vehicle->tipe ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-300">Nomor Polisi:</p>
                                        <p class="text-white font-medium" id="vehicle-plate">
                                            {{ $jobOrder->customerVehicle->vehicle->no_pol }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New Customer Form -->
                <div class="mt-6 {{ old('customer_name') ? '' : 'hidden' }}" id="add-customer-section">
                    <div class="flex gap-6">
                        <div class="flex-1">
                            <div class="mb-4" id="field-customer_name">
                                <label for="name" class="block text-sm font-medium text-gray-300">
                                    Nama Lengkap <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="customer_name" id="name"
                                    value="{{ old('customer_name') }}"
                                    class="mt-1 block w-full bg-gray-700 text-gray-400 border border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="Nama lengkap pelanggan">
                                @error('customer_name')
                                    <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="email" class="block text-sm font-medium text-gray-300">Email</label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}"
                                    class="mt-1 block w-full bg-gray-700 text-gray-400 border border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="email@contoh.com">
                            </div>

                            <div class="mb-4">
                                <label for="phone" class="block text-sm font-medium text-gray-300">
                                    Nomor Telepon
                                </label>
                                <input type="text" name="phone" id="phone" value="{{ old('phone') }}"
                                    class="mt-1 block w-full bg-gray-700 text-gray-400 border border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="081234567890">
                            </div>

                            <div class="mb-4">
                                <label for="address" class="block text-sm font-medium text-gray-300">
                                    Alamat
                                </label>
                                <textarea name="address" id="address" rows="3"
                                    class="mt-1 block w-full bg-gray-700 text-gray-400 border border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="Alamat lengkap pelanggan">{{ old('address') }}</textarea>
                            </div>
                        </div>

                        <div class="flex-1">
                            <div class="mb-4" id="field-merk">
                                <label for="merk" class="block text-sm font-medium text-gray-300">Merk <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="merk" id="merk" value="{{ old('merk') }}"
                                    class="mt-1 block w-full bg-gray-700 dark:placeholder-gray-400 dark:text-white  border {{ $errors->has('merk') ? 'border-red-500' : 'border-gray-600' }} text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="Contoh: Toyota">
                                @error('merk')
                                    <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="mb-4" id="field-tipe">
                                <label for="tipe" class="block text-sm font-medium text-gray-300">Tipe <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="tipe" id="tipe" value="{{ old('tipe') }}"
                                    class="mt-1 block w-full bg-gray-700 dark:placeholder-gray-400 dark:text-white border {{ $errors->has('tipe') ? 'border-red-500' : 'border-gray-600' }} text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="Contoh: Avanza">
                                @error('tipe')
                                    <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div id="field-no-pol">
                                <label for="no_pol" class="block text-sm font-medium text-gray-300">Nomor Polisi
                                    <span class="text-red-500">*</span></label>
                                <input type="text" name="no_pol" id="no_pol" value="{{ old('no_pol') }}"
                                    class="mt-1 block w-full bg-gray-700 dark:placeholder-gray-400 dark:text-white border {{ $errors->has('no_pol') ? 'border-red-500' : 'border-gray-600' }} text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    placeholder="Contoh: B1234ABC">
                                @error('no_pol')
                                    <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Service Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 my-6">
                    <div>
                        <label for="km" class="block text-sm font-medium text-gray-300 mb-2">Kilometer <span
                                class="text-red-500">*</span></label>
                        <input type="number" name="km" id="km" value="{{ old('km', $jobOrder->km) }}"
                            placeholder="Contoh: 100000" required min="0"
                            class="mt-1 block w-full bg-gray-700 border border-gray-600 placeholder-gray-400 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="service_at" class="block text-sm font-medium text-gray-300 mb-2">Tanggal Servis <span
                                class="text-red-500">*</span></label>
                        <input type="datetime-local"
                            value="{{ old('service_at', optional($jobOrder->service_at)->format('Y-m-d\TH:i')) }}"
                            name="service_at" id="service_at" required
                            class="mt-1 block w-full bg-gray-700 border border-gray-600 placeholder-gray-400 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                </div>

                <!-- Breakdown Section -->
                <div class="mb-6">
                    <h3 class="section-title text-white mb-2">Deskripsi Kerusakan</h3>
                    <div id="breakdowns-container">
                        @php $breakIndex = 0; @endphp
                        @if (old('breakdowns', $jobOrder->breakdowns))
                            @foreach (old('breakdowns', $jobOrder->breakdowns) as $breakdown)
                                <div class="breakdown-row flex gap-4 mb-3">
                                    <div class="col-span-11 flex-1">
                                        <input type="text" name="breakdowns[{{ $breakIndex }}][name]"
                                            value="{{ $breakdown['name'] }}" placeholder="Masukan Kerusakan"
                                            class="w-full bg-gray-700 border border-gray-600 placeholder-gray-400 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                        <input type="hidden" name="breakdowns[{{ $breakIndex }}][id]"
                                            value="{{ $breakdown['id'] ?? '' }}">
                                    </div>
                                    <div class="col-span-1 flex items-center">
                                        <button type="button" class="remove-breakdown text-red-500 hover:text-red-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                @php $breakIndex++; @endphp
                            @endforeach
                        @else
                            <div class="breakdown-row flex gap-4 mb-3">
                                <div class="col-span-11 flex-1">
                                    <input type="text" name="breakdowns[0][name]" placeholder="Masukan Kerusakan"
                                        class="w-full bg-gray-700 border border-gray-600 placeholder-gray-400 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                </div>
                                <div class="col-span-1 flex items-center">
                                    <button type="button" class="remove-breakdown text-red-500 hover:text-red-400">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                    <button type="button" id="add-breakdown"
                        class="mt-2 text-blue-500 dark:text-blue-500 hover:text-blue-400 flex items-center">
                        <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Tambah Breakdown
                    </button>
                </div>
                @php
                    $itemIndex = 0;
                @endphp
                <!-- Services Section -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="section-title text-white">Jasa (Service)</h3>
                        <button type="button" id="add-service"
                            class="text-blue-500 hover:text-blue-400 flex items-center">
                            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Tambah Jasa
                        </button>
                    </div>

                    <div class="relative overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-600 bg-gray-700 text-white text-sm"
                            id="service-table">
                            <thead class="uppercase bg-gray-700 text-gray-400">
                                <tr>
                                    <th class="p-2">Jasa</th>
                                    <th class="p-2">Kategori</th>
                                    <th class="p-2">FRT (Jam)</th>
                                    <th class="p-2 text-center">PIC</th>
                                    <th class="p-2 text-right">Subtotal</th>
                                    <th class="p-2">Diskon (%)</th>
                                    <th class="p-2 text-right">Total</th>
                                    <th class="p-2">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="service-items-container">

                                @foreach ($jobOrder->orderItems as $key => $item)
                                    @if ($item->product->tipe == 'jasa')
                                        <tr class="border-b border-gray-600 item-row"
                                            data-tipe="{{ $item->product->tipe }}" data-item-name="{{ $item->product->name }}">
                                            <td class="p-2" width="200px">
                                                <input type="hidden" name="items[{{ $itemIndex }}][id]"
                                                    value="{{ $item->id }}">
                                                <input type="hidden" name="items[{{ $itemIndex }}][product_id]"
                                                    value="{{ $item->product_id }}">
                                                <input type="hidden" name="items[{{ $itemIndex }}][type]" value="jasa">
                                                <span>{{ $item->product->name }}</span>

                                            </td>
                                            <td class="p-2 text-center" width="100px">
                                                <span class="kategori text-gray-300">{{ $item->product->tipe }}</span>
                                            </td>
                                            <td class="p-2" width="100px">
                                                <input type="number" name="items[{{ $itemIndex }}][quantity]"
                                                    value="{{ $item->quantity }}" step="0.1"
                                                    class="quantity bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 w-full">
                                            </td>
                                            <td class="p-2 text-center" width="160px">
                                                <div class="pic-inputs">
                                                    @foreach ($item->pics as $pic)
                                                        <input type="hidden" class="pic-input" name="items[{{ $itemIndex }}][pics][]" value="{{ $pic->id }}">
                                                    @endforeach
                                                </div>
                                                <button type="button" class="pic-open-btn px-3 py-1 bg-gray-600 hover:bg-gray-500 text-white rounded-md text-xs">Atur PIC</button>
                                                <div class="pic-summary text-xs text-gray-400 mt-1">{{ $item->pics->count() ? $item->pics->count() . ' PIC dipilih' : '0 PIC' }}</div>
                                            </td>
                                            <td class="p-2 text-right">
                                                <span
                                                    class="subtotal text-gray-300">{{ 'Rp ' . number_format($item->total_price, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="p-2 text-right" width="100px">
                                                <input type="number" name="items[{{ $itemIndex }}][diskon_value]"
                                                    min="0"
                                                    {{ $item->product->tipe == 'jasa' ? 'max="100" step="0.01"' : '' }}
                                                    value="{{ (int) $item->diskon_value }}"
                                                    class="diskon-value w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2"
                                                    placeholder="%">
                                            </td>
                                            <td class="p-2 text-right">
                                                <span class="total-after-diskon text-gray-300">
                                                    {{ 'Rp ' . number_format($item->price_after_diskon, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="p-2 flex justify-center items-center">
                                                <button type="button"
                                                    class="remove-item text-red-500 hover:text-red-400">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                        @php
                                            $itemIndex++;
                                        @endphp
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Spareparts Section -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="section-title text-white">Sparepart (Barang)</h3>
                        <button type="button" id="add-sparepart"
                            class="text-blue-500 hover:text-blue-400 flex items-center">
                            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Tambah Sparepart
                        </button>
                    </div>

                    <div class="relative overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-600 bg-gray-700 text-white text-sm"
                            id="sparepart-table">
                            <thead class="uppercase bg-gray-700 text-gray-400">
                                <tr>
                                    <th class="p-2 text-left">Sparepart</th>
                                    <th class="p-2 text-center">Grade</th>
                                    <th class="p-2 text-center">Kategori</th>
                                    <th class="p-2">QTY</th>
                                    <th class="p-2 text-right">Harga Satuan</th>
                                    <th class="p-2 text-right">Subtotal</th>
                                    <th class="p-2">Diskon (%)</th>
                                    <th class="p-2 text-right">Total</th>
                                    <th class="p-2">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="sparepart-items-container">


                                @foreach ($jobOrder->orderItems as $key => $item)
                                    @if ($item->product->tipe != 'jasa')
                                        <tr class="border-b border-gray-600 item-row"
                                            data-tipe="{{ $item->product->tipe }}" data-item-name="{{ $item->product->name }}">
                                            <td class="p-2" width="200px">
                                                <input type="hidden" name="items[{{ $itemIndex }}][id]"
                                                    value="{{ $item->id }}">
                                                <input type="hidden" name="items[{{ $itemIndex }}][product_id]"
                                                    value="{{ $item->product_id }}">
                                                <input type="hidden" name="items[{{ $itemIndex }}][type]" value="jasa">
                                                <span>{{ $item->product->name }}</span>

                                            </td>
                                            <td class="p-2 text-center" width="100px">
                                                {{ $item->product->grade }}
                                            </td>
                                            <td class="p-2 text-center " width="100px">
                                                <span
                                                    class="kategori text-center text-gray-300">{{ $item->product->tipe }}</span>
                                            </td>
                                            <td class="p-2" width="100px">
                                                <input type="number" data-min="{{ $item->quantity }}"
                                                    name="items[{{ $itemIndex }}][quantity]"
                                                    value="{{ $item->quantity }}"
                                                    class="quantity bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 w-full">
                                            </td>
                                            <td class="p-2 text-right">
                                                <span
                                                    class="unit-price text-gray-300">{{ 'Rp ' . number_format($item->unit_price == 0 ? $item->unit_price : $item->product->unit_price, 0, ',', '.') }}
                                                </span>
                                            </td>
                                            <td class="p-2 text-right">
                                                <span
                                                    class="subtotal text-gray-300">{{ 'Rp ' . number_format($item->total_price, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="p-2 text-right" width="100px">
                                                <input type="number" name="items[{{ $itemIndex }}][diskon_value]"
                                                    min="0"
                                                    {{ $item->product->tipe == 'jasa' ? 'max="100" step="0.01"' : '' }}
                                                    value="{{ (int) $item->diskon_value }}"
                                                    class="diskon-value w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2"
                                                    placeholder="%">
                                            </td>
                                            <td class="p-2 text-right">
                                                <span class="total-after-diskon text-gray-300">
                                                    {{ 'Rp ' . number_format($item->price_after_diskon, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="p-2 flex justify-center items-center">
                                                <button type="button"
                                                    class="remove-item text-red-500 hover:text-red-400">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                        @php
                                            $itemIndex++;
                                        @endphp
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>



                <div class="mb-6">
                    <label for="notes" class="block text-sm font-medium text-gray-300">
                        Catatan
                    </label>
                    <textarea type="text" name="notes" id="notes" value="{{ old('notes') }}"
                        class="mt-1 block w-full bg-gray-700 text-white border border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">{{ $jobOrder->notes }}</textarea>
                    @error('notes')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Summary Section -->
                <div class="bg-gray-700 p-4 rounded-lg mb-6">
                    <div class="grid grid-cols-1 gap-4">
                        <div class="col-span-1">
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-300">Total Sparepart:</span>
                                <input type="text" name="total_sparepart" id="total-sparepart" value="Rp 0"
                                    class="bg-gray-700 border-none text-end text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    readonly>
                            </div>
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-300">Total Jasa:</span>
                                <input type="text" name="total_jasa" id="total-jasa" value="Rp 0"
                                    class="bg-gray-700 border-none text-end text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    readonly>
                            </div>
                            <div class="flex justify-between mb-2">
                                <span class="text-gray-300">Total Diskon:</span>
                                <input type="text" name="total_diskon_item" id="total-diskon-item" value="Rp 0"
                                    class="bg-gray-700 border-none text-end text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                    readonly>
                            </div>
                        </div>
                    </div>
                    <div class="border-t border-gray-600 pt-2 mt-2">
                        <div class="flex justify-between text-lg font-medium">
                            <span class="text-gray-300">Grand Total:</span>
                            <input type="text" name="total" id="total" value="Rp 0"
                                class="bg-gray-700 border-none text-end text-blue-400 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                                readonly>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="mt-8 flex justify-end space-x-4">
                    <a href="{{ route('job-orders.index') }}"
                        class="px-4 py-2 text-gray-300 bg-gray-600 hover:bg-gray-500 rounded-lg transition duration-200">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition duration-200">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="product-selection-modal"
        class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-gray-800 rounded-lg shadow-lg w-full max-w-4xl h-full max-h-full flex flex-col">
            <div class="p-4 border-b border-gray-700">
                <h3 class="text-xl font-semibold text-white">Pilih Produk</h3>
            </div>

            <div class="relative overflow-x-auto flex-1 p-6">
                <table class="w-full text-sm text-left text-gray-400" id="product-table-list" style="width: 100%;">
                    <thead class="text-xs uppercase bg-gray-700 text-gray-400
                    sticky top-0">
                        <tr>
                            <th class="px-4 py-3" width="1%">
                                <input type="checkbox" id="select-all"
                                    class="h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500">
                            </th>
                            <th class="px-4 py-3" width="80%">Part</th>
                            <th class="px-4 py-3 text-center">Grade</th>
                            <th class="px-4 py-3" width="10%">Harga</th>
                            <th class="px-4 py-3" width="10%">Stok/FRT</th>
                        </tr>
                    </thead>
                    <tbody id="product-list">

                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-700 flex justify-end">
                <button type="button" id="cancel-selection"
                    class="mr-2 px-4 py-2 bg-gray-600 text-white rounded-lg">Batal</button>
                <button type="button" id="confirm-selection"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg">Tambahkan</button>
            </div>
        </div>
    </div>

    <div id="select-customer" class="fixed  inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-gray-800 rounded-lg shadow-lg w-full max-w-5xl h-full max-h-full flex flex-col">
            <div class="p-4 border-b border-gray-700">
                <h3 class="text-xl font-semibold text-white">Pilih Customer</h3>
            </div>

            <div class="relative overflow-x-auto flex-1 p-6">
                <table class="w-full text-sm text-left text-gray-400" id="customer-table-list" style="width: 100%;">
                    <thead class="text-xs uppercase bg-gray-700 text-gray-400
                    sticky top-0">
                        <tr>
                            <th class="px-4 py-3" width="5%">No</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">No.Telp</th>
                            <th class="px-4 py-3">Alamat</th>
                            <th class="px-4 py-3">Kendaraan</th>
                            <th class="px-4 py-3">No Polisi</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="customer-list">

                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-700 flex justify-end">
                <button type="button" id="cancel-customer-selection"
                    class="mr-2 px-4 py-2 bg-gray-600 text-white rounded-lg">Batal</button>
            </div>
        </div>
    </div>
    @include('partials.pic-modal')
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalSelectCustomer = document.getElementById('select-customer');
            const modalSelectProduct = document.getElementById('product-selection-modal');
            modalSelectCustomer.classList.add('hidden');
            modalSelectProduct.classList.add('hidden');

            let selectedProducts = [];
            let tipe = 'barang';

            // Inisialisasi counter untuk items dan breakdowns
            let itemCounter = 1;
            let breakdownCounter = 1;
            let customer_form_active = false;
            const employees = @json(($employees ?? collect())->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'position' => $e->position])->values());
            let activePicRow = null;

            function getRowPicIds(row) {
                return Array.from(row.querySelectorAll('.pic-input')).map(input => Number(input.value));
            }

            function setRowPics(row, ids) {
                const container = row.querySelector('.pic-inputs');
                const namePrefix = row.dataset.picName || '';
                container.innerHTML = ids.map(id => `<input type="hidden" class="pic-input" name="${namePrefix}" value="${id}">`).join('');
                const count = ids.length;
                const label = row.querySelector('.pic-summary');
                if (label) label.textContent = count ? `${count} PIC dipilih` : '0 PIC';
            }

            function openPicModal(row) {
                activePicRow = row;
                const selected = getRowPicIds(row);
                const itemName = row.dataset.itemName || 'Jasa';
                document.getElementById('pic-modal-subtitle').textContent = itemName;
                const body = document.getElementById('pic-modal-body');
                body.innerHTML = employees.map(employee => {
                    const checked = selected.includes(Number(employee.id)) ? 'checked' : '';
                    const label = employee.position ? `${employee.name} (${employee.position})` : employee.name;
                    return `<label class="flex items-center gap-3 p-3 bg-gray-700 rounded border border-gray-600 cursor-pointer hover:bg-gray-600">
                        <input type="checkbox" class="pic-modal-checkbox rounded border-gray-500 text-blue-600 focus:ring-blue-500" value="${employee.id}" ${checked}>
                        <span class="text-sm text-gray-100">${label}</span>
                    </label>`;
                }).join('') || '<p class="text-sm text-gray-400">Tidak ada data karyawan.</p>';
                const saveBtn = document.getElementById('pic-modal-save');
                const cancelBtn = document.getElementById('pic-modal-cancel');
                if (saveBtn) saveBtn.classList.remove('hidden');
                if (cancelBtn) cancelBtn.textContent = 'Batal';
                const modal = document.getElementById('pic-modal'); modal.classList.remove('hidden'); modal.style.display='flex';
            }

            function closePicModal() {
                activePicRow = null;
                const modal = document.getElementById('pic-modal');
                modal.classList.add('hidden');
                modal.style.display = 'none';
            }

            const closeBtn = document.getElementById('pic-modal-close');
            const cancelBtn = document.getElementById('pic-modal-cancel');
            const saveBtn = document.getElementById('pic-modal-save');
            const modal = document.getElementById('pic-modal');
            if (closeBtn) closeBtn.addEventListener('click', closePicModal);
            if (cancelBtn) cancelBtn.addEventListener('click', closePicModal);
            if (saveBtn) saveBtn.addEventListener('click', function() {
                if (!activePicRow) return closePicModal();
                const ids = Array.from(document.querySelectorAll('.pic-modal-checkbox:checked')).map(input => Number(input.value));
                setRowPics(activePicRow, ids);
                closePicModal();
            });
            if (modal) modal.addEventListener('click', function(e) { if (e.target === this) closePicModal(); });


            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.pic-open-btn');
                if (!btn) return;
                const row = btn.closest('tr');
                if (!row) return;
                const typeInput = row.querySelector('input[name*="[type]"]');
                const rowType = (typeInput && typeInput.value) || row.dataset.tipe || '';
                if (rowType !== 'jasa') return;
                if (typeInput) row.dataset.picName = typeInput.name.replace('[type]', '[pics][]');
                if (!row.dataset.picName) {
                    const existing = row.querySelector('.pic-input');
                    if (existing) row.dataset.picName = existing.name;
                }
                if (!row.dataset.picName) {
                    const idInput = row.querySelector('input[name*="[id]"]');
                    if (idInput) row.dataset.picName = idInput.name.replace('[id]', '[pics][]');
                }
                const itemName = row.dataset.itemName || row.querySelector('td span')?.textContent?.trim();
                if (itemName) row.dataset.itemName = itemName;
                openPicModal(row);
            });
            function initPicSelect(container) {
                const rows = [];
                if (container && container.matches && container.matches('tr.item-row')) rows.push(container);
                if (container && container.querySelectorAll) container.querySelectorAll('tr.item-row').forEach(r => rows.push(r));
                rows.forEach(row => {
                    const typeInput = row.querySelector('input[name*="[type]"]');
                    const rowType = (typeInput && typeInput.value) || row.dataset.tipe || '';
                    if (rowType !== 'jasa') return;
                    if (typeInput) row.dataset.picName = typeInput.name.replace('[type]', '[pics][]');
                    if (!row.dataset.picName) {
                        const existing = row.querySelector('.pic-input');
                        if (existing) row.dataset.picName = existing.name;
                    }
                    if (!row.dataset.picName) {
                        const idInput = row.querySelector('input[name*="[id]"]');
                        if (idInput) row.dataset.picName = idInput.name.replace('[id]', '[pics][]');
                    }
                    const itemName = row.dataset.itemName || row.querySelector('td span')?.textContent?.trim();
                    if (itemName) row.dataset.itemName = itemName;
                    const btn = row.querySelector('.pic-open-btn');
                    if (btn && !btn.dataset.bound) {
                        btn.dataset.bound = '1';
                        btn.addEventListener('click', () => openPicModal(row));
                    }
                });
            }

            var job_order = @json($jobOrder);
            itemCounter = job_order.order_items.length;

            calculateTotal();
            initPicSelect(document);

            const container = document.getElementById('breakdowns-container');

            container.addEventListener('click', function(e) {
                const btn = e.target.closest('.remove-breakdown');
                if (!btn) return;

                const row = btn.closest('.breakdown-row');
                if (!row) return;

                const idInput = row.querySelector('input[type="hidden"][name*="[id]"]');

                // Kalau data lama (punya ID)
                if (idInput && idInput.value) {
                    idInput.value = 'delete_' + idInput.value;
                    row.style.display = 'none'; // sembunyikan, JANGAN dihapus
                } else {
                    // Kalau data baru (belum tersimpan)
                    row.remove();
                }
            });



            // Toggle customer form
            document.getElementById('add-customer').addEventListener('click', function() {
                customer_form_active = !customer_form_active;
                document.getElementById('add-customer-section').classList.toggle('hidden');
            });

            // Add sparepart row
            document.getElementById('add-sparepart').addEventListener('click', function() {
                tipe = 'barang';
                table.draw();
                modalSelectProduct.classList.remove('hidden');
            });



            // Add service row
            document.getElementById('add-service').addEventListener('click', function() {
                tipe = 'jasa';
                table.draw();
                modalSelectProduct.classList.remove('hidden');
            });

            function addItemRow(kategori, productName, grade, productId, unit_price, quantity) {

                let containerStr = '';
                if (tipe == 'jasa') {
                    containerStr = 'service-items-container';
                } else {
                    containerStr = 'sparepart-items-container';
                }

                const tbody = document.getElementById(containerStr);
                const rowId = `item-row-${itemCounter}`;

                const row = document.createElement('tr');
                row.id = rowId;
                row.classList.add('border-b', 'border-gray-600', 'item-row');
                row.dataset.tipe = tipe;

                if (tipe === 'barang') {
                    row.innerHTML = `
                        <td class="p-2" width="300px">
                            <input type="hidden" name="items[${itemCounter}][type]" value="barang">
                            <input type="hidden" name="items[${itemCounter}][product_id]" value="${productId}">
                            <span>${productName}</span>
                        </td>
                        <td class="p-2 text-center">
                            <span class="grade text-gray-300">${grade}</span>
                        </td>
                        <td class="p-2 text-center">
                            <span class="kategori text-gray-300">${kategori}</span>
                        </td>
                        <td class="p-2" width="100px">
                            <input type="number" name="items[${itemCounter}][quantity]" data-min="1" min="1" value="1"
                                class="quantity bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 w-full">
                        </td>
                        <td class="p-2 text-right">
                            <span class="unit-price text-gray-300">Rp ${formatRupiah(unit_price)}</span>
                        </td>
                        <td class="p-2 text-right">
                            <span class="subtotal text-gray-300">Rp ${formatRupiah(unit_price * quantity)}</span>
                        </td>
                        <td class="p-2 text-right">
                            <input type="number" name="items[${itemCounter}][diskon_value]" min="0" max="100" step="0.01"
                                value="0"
                                class="diskon-value w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2"
                                placeholder="%">
                        </td>
                        <td class="p-2 text-right">
                            <span class="total-after-diskon text-gray-300">Rp ${formatRupiah(unit_price * quantity)}</span>
                        </td>
                        <td class="p-2 text-center">
                            <button type="button" class="remove-item text-red-500 hover:text-red-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </td>
                    `;
                } else {
                    const base_price = 100000;
                    row.innerHTML = `
                        <td class="p-2" width="300px">
                            <input type="hidden" name="items[${itemCounter}][type]" value="jasa">
                            <input type="hidden" name="items[${itemCounter}][product_id]" value="${productId}">
                            <span>${productName}</span>
                        </td>
                        <td class="p-2 text-center">
                            <span class="kategori text-gray-300">jasa</span>
                        </td>
                        <td class="p-2" width="100px">
                            <input type="number" name="items[${itemCounter}][quantity]" value="${quantity}" min="0.1" step="0.01"
                                class="quantity bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 w-full">
                        </td>
                        <td class="p-2 text-center" width="160px">
                            <div class="pic-inputs"></div>
                            <button type="button" class="pic-open-btn px-3 py-1 bg-gray-600 hover:bg-gray-500 text-white rounded-md text-xs">Atur PIC</button>
                            <div class="pic-summary text-xs text-gray-400 mt-1">0 PIC</div>
                        </td>
                        <td class="p-2 text-right">
                            <span class="subtotal text-gray-300">Rp ${formatRupiah(base_price * quantity)}</span>
                        </td>
                        <td class="p-2 text-right">
                            <input type="number" name="items[${itemCounter}][diskon_value]" min="0" max="100" step="0.01"
                                value="0"
                                class="diskon-value w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2"
                                placeholder="%">
                        </td>
                        <td class="p-2 text-right">
                            <span class="total-after-diskon text-gray-300">Rp ${formatRupiah(base_price * quantity)}</span>
                        </td>
                        <td class="p-2 text-center">
                            <button type="button" class="remove-item text-red-500 hover:text-red-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </td>
                    `;
                }

                tbody.appendChild(row);

                // Initialize TomSelect for the new row
                const select = row.querySelector('.product-select');
                // initializeProductSelect(select, tipe);
                initPicSelect(row);

                // Add event listeners for calculations
                initItemRowEvents(row, tipe);

                itemCounter++;
            }


            // Initialize product select
            function initializeProductSelect(element, type) {
                new TomSelect(element, {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    create: false,
                    load: function(query, callback) {
                        var url = base_url + '/api/products/search?q=' + encodeURIComponent(query) +
                            '&tipe=' + encodeURIComponent(type != 'jasa' && tipe != 'Jasa' ? 'barang' :
                                'jasa');
                        fetch(url)
                            .then(response => response.json())
                            .then(json => {
                                callback(json);
                            }).catch(() => {
                                callback();
                            });
                    },
                    render: {
                        option: function(item, escape) {
                            return `
                                <div class="flex items-center p-2 bg-gray-700 text-gray-400" data-json="${item}">
                                    <div class="ml-2">
                                        <div class="text-gray-300">${escape(item.text)}</div>
                                        <div class="text-xs text-gray-400">${escape(item.price)}</div>
                                    </div>
                                </div>`;
                        },
                        item: function(item, escape) {
                            return `<div class="bg-gray-600 text-gray-300 px-2 py-1 rounded">${escape(item.text)}</div>`;
                        }
                    }
                });
            }

            document.querySelectorAll('.item-row').forEach(row => {
                const type = row.dataset.tipe;
                // console.log(type);
                initItemRowEvents(row, type);
            })

            document.querySelectorAll('.item-row').forEach(row => {
                const qtyInput = row.querySelector('.quantity');
                if (qtyInput) {
                    qtyInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            })

            // Initialize item row events
            function initItemRowEvents(row, type) {

                const qtyInput = row.querySelector('.quantity');
                const diskonValue = row.querySelector('.diskon-value');
                const kategori = row.querySelector('.kategori');
                const priceText = row.querySelector('.unit-price');

                const subtotalText = row.querySelector('.subtotal');
                const totalAfterDiskonText = row.querySelector('.total-after-diskon');

                const calculateItemTotal = () => {
                    const price = originalNumber(priceText?.textContent ?? 0);
                    const qty = parseFloat(qtyInput.value);
                    const diskon = parseFloat(diskonValue.value) || 0;

                    var subtotal = 0;
                    if (type == 'jasa') {
                        subtotal = 100000 * qty;
                    } else {
                        subtotal = price * qty;
                    }


                    const totalAfterDiskon = subtotal * (1 - (diskon / 100));
                    console.log(totalAfterDiskon);

                    if (type !== 'jasa') {

                        priceText.textContent = 'Rp ' + formatNumber(price);
                    }
                    subtotalText.textContent = 'Rp ' + formatNumber(subtotal);
                    totalAfterDiskonText.textContent = 'Rp ' + formatNumber(totalAfterDiskon);

                    calculateTotal();
                };


                qtyInput.addEventListener('input', function(e) {
                    const min = this.dataset.min;

                    if (parseInt(this.value) < min) {
                        this.value = min;
                    }

                    calculateItemTotal();

                });
                diskonValue.addEventListener('input', calculateItemTotal);

                row.querySelector('.remove-item').addEventListener('click', () => {
                    const itemId = row.querySelector('input[name*="[id]"]')?.value;
                    if (itemId) {
                        // Existing item - show confirmation
                        Swal.fire({
                            title: 'Hapus Item?',
                            text: "Anda yakin ingin menghapus item ini?",
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Ya, Hapus!',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Mark for deletion
                                row.querySelector('input[name*="[id]"]').value =
                                    'delete_' + itemId;
                                row.classList.add('to-be-deleted');
                                row.style.display = 'none';
                                calculateTotal();
                            }
                        });
                    } else {
                        // New item - just remove
                        row.remove();
                        calculateTotal();
                    }
                });

                calculateTotal();
            }

            // Add breakdown row
            document.getElementById('add-breakdown').addEventListener('click', function() {
                const newBreakdown = document.createElement('div');
                newBreakdown.className = 'breakdown-row flex gap-4 mb-3';
                newBreakdown.innerHTML = `
                    <div class="col-span-11 flex-1">
                        <input type="text" name="breakdowns[${breakdownCounter}][name]" placeholder="Nama pemeriksaan"
                            class="w-full bg-gray-700 border border-gray-600 placeholder-gray-400 text-white rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    <div class="col-span-1 flex items-center">
                        <button type="button" class="remove-breakdown text-red-500 hover:text-red-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                `;
                document.getElementById('breakdowns-container').appendChild(newBreakdown);
                breakdownCounter++;

                newBreakdown.querySelector('.remove-breakdown').addEventListener('click', function() {
                    this.closest('.breakdown-row').remove();
                });
            });

            // Calculate total
            function calculateTotal() {
                let totalSparepart = 0;
                let totalJasa = 0;
                let totalDiskonItem = 0;
                let subtotal = 0;

                document.querySelectorAll('.item-row').forEach(row => {
                    if (row.style.display !== 'none') {
                        const itemType = row.querySelector('.kategori').textContent;
                        const subtotalText = row.querySelector('.subtotal').textContent;
                        const totalAfterDiskonText = row.querySelector('.total-after-diskon').textContent;

                        const subtotalValue = parseFloat(subtotalText.replace('Rp ', '').replace(/\./g,
                                '')) ||
                            0;
                        const totalAfterDiskon = parseFloat(totalAfterDiskonText.replace('Rp ', '').replace(
                            /\./g, '')) || 0;

                        if (itemType != 'jasa') {
                            totalSparepart += subtotalValue;
                        } else {
                            totalJasa += subtotalValue;
                        }

                        totalDiskonItem += (subtotalValue - totalAfterDiskon);
                        subtotal += totalAfterDiskon;
                    }
                });

                document.getElementById('total-sparepart').value = 'Rp ' + formatNumber(totalSparepart);
                document.getElementById('total-jasa').value = 'Rp ' + formatNumber(totalJasa);
                document.getElementById('total-diskon-item').value = 'Rp ' + formatNumber(totalDiskonItem);
                document.getElementById('total').value = 'Rp ' + formatNumber(subtotal);

                // Update hidden inputs
                document.querySelector('input[name="total"]').value = formatNumber(subtotal);
                document.querySelector('input[name="total_sparepart"]').value = formatNumber(totalSparepart);
                document.querySelector('input[name="total_jasa"]').value = formatNumber(totalJasa);
                document.querySelector('input[name="total_diskon_item"]').value = formatNumber(totalDiskonItem);
            }

            // Format number
            function formatNumber(num) {
                return new Intl.NumberFormat('id-ID').format(num);
            }

            // Form validation
            document.getElementById('jobOrderForm').addEventListener('submit', function(e) {
                const customer_vehicle_id = document.querySelector('input[name="customer_vehicle_id"]')
                    .value;
                const customer_name = document.querySelector('input[name="customer_name"]')?.value;
                const merk = document.querySelector('input[name="merk"]')?.value;
                const tipe = document.querySelector('input[name="tipe"]')?.value;
                const no_pol = document.querySelector('input[name="no_pol"]')?.value;

                if (customer_vehicle_id === '' && customer_form_active) {
                    if (!customer_name) {
                        document.getElementById('field-customer_name').insertAdjacentHTML('beforeend',
                            `<p class="mt-2 text-sm text-red-400">Nama Pelanggan Tidak Boleh Kosong!</p>`
                        );
                        e.preventDefault();
                    }
                    if (!merk) {
                        document.getElementById('field-merk').insertAdjacentHTML('beforeend',
                            `<p class="mt-2 text-sm text-red-400">Merk Tidak Boleh Kosong!</p>`);
                        e.preventDefault();
                    }
                    if (!tipe) {
                        document.getElementById('field-tipe').insertAdjacentHTML('beforeend',
                            `<p class="mt-2 text-sm text-red-400">Tipe Tidak Boleh Kosong!</p>`);
                        e.preventDefault();
                    }
                    if (!no_pol) {
                        document.getElementById('field-no-pol').insertAdjacentHTML('beforeend',
                            `<p class="mt-2 text-sm text-red-400">Nomor Polisi Tidak Boleh Kosong!</p>`);
                        e.preventDefault();
                    }
                } else if (customer_vehicle_id === '' && !customer_form_active) {
                    document.getElementById('field-customer_vehicle_id').insertAdjacentHTML('beforeend',
                        `<p class="mt-2 text-sm text-red-400">Pelanggan Tidak Boleh Kosong!</p>`);
                    e.preventDefault();
                }

                $('input[name="total_sparepart"]').val(originalNumber($('input[name="total_sparepart"]')
                    .val()));
                $('input[name="total_jasa"]').val(originalNumber($('input[name="total_jasa"]').val()));
                $('input[name="total"]').val(originalNumber($('input[name="total"]').val()));
                $('input[name="total_diskon_item"]').val(originalNumber($('input[name="total_diskon_item"]')
                    .val()));
            });

            var table = $('#product-table-list').DataTable({
                processing: true,
                serverSide: true,
                autoWidth: false,
                columnDefs: [{
                    width: '5%',
                    targets: 0,
                }, {
                    width: '30%',
                    targets: 1,
                }, {
                    width: '10%',
                    targets: [3, 2],
                }, {
                    width: '5%',
                    targets: 4,
                }],
                ajax: {
                    url: "{{ route('api.product.list') }}",
                    data: function(d) {
                        d.tipe = tipe;
                    }
                },
                columns: [{
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false,
                        className: 'px-4 py-3 ',
                    },
                    {
                        data: 'name',
                        name: 'name',
                        className: 'px-4 py-3',
                    },
                    {
                        data: 'grade',
                        name: 'grade',
                        className: 'px-4 py-3',
                    },
                    {
                        data: 'formatted_price',
                        name: 'unit_price',
                        className: 'px-4 py-3',
                    },
                    {
                        data: 'stok',
                        name: 'stok',
                        className: 'px-4 py-3'
                    },

                ],

                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"<"mb-2 md:mb-0"l><"flex items-center"f>>rt<"flex flex-col md:flex-row justify-between items-center mt-4"<"mb-2 md:mb-0"i><"pagination-container"p>>',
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
                    $('.pagination-container .paginate_button').addClass(
                        'px-3 py-1 mx-1 text-gray-300 bg-gray-700 border border-gray-600 rounded-md hover:bg-gray-600 hover:text-white transition duration-150'
                    );
                    $('.pagination-container .paginate_button.current').addClass(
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

            var tableCustomer = $('#customer-table-list').DataTable({
                processing: true,
                serverSide: true,
                autoWidth: false,
                columnDefs: [{
                    width: '20%',
                    targets: 1,
                }, {
                    width: '5%',
                    targets: 6,
                }, {
                    width: '10%',
                    targets: 3,
                }],
                ajax: {
                    url: "{{ route('customer-vehicle-search-table') }}",

                },

                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'customer_name',
                        name: 'customer_name',
                        className: 'px-4 py-1',
                    },
                    {
                        data: 'phone',
                        name: 'phone',
                        className: 'px-4 py-1',
                    },
                    {
                        data: 'address',
                        name: 'address',
                        className: 'px-4 py-1',
                    },
                    {
                        data: 'kendaraan',
                        name: 'kendaraan',
                        className: 'px-4 py-1',
                    },
                    {
                        data: 'no_pol',
                        name: 'no_pol',
                        className: 'px-4 py-1',
                    },
                    {
                        data: 'action',
                        name: 'action',
                        className: 'px-4 py-1'
                    },

                ],

                dom: '<"flex flex-col md:flex-row justify-between items-center mb-4"<"mb-2 md:mb-0"l><"flex items-center"f>>rt<"flex flex-col md:flex-row justify-between items-center mt-4"<"mb-2 md:mb-0"i><"pagination-container"p>>',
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
                    $('.pagination-container .paginate_button').addClass(
                        'px-3 py-1 mx-1 text-gray-300 bg-gray-700 border border-gray-600 rounded-md hover:bg-gray-600 hover:text-white transition duration-150'
                    );
                    $('.pagination-container .paginate_button.current').addClass(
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
            $('#modal-select-customer').click(function(e) {
                e.preventDefault();
                tableCustomer.draw();
                modalSelectCustomer.classList.remove('hidden');
            });
            $('input[name="customer_vehicle_name"]').click(function(e) {
                e.preventDefault();
                tableCustomer.draw();
                modalSelectCustomer.classList.remove('hidden');
            });
            $('#cancel-customer-selection').click(function(e) {
                e.preventDefault();
                modalSelectCustomer.classList.add('hidden');
            });

            $(document).on('click', '.select-customer', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const name = $(this).data('name');
                handleCustomerSelect(id);
                $('input[name="customer_vehicle_name"]').val(name);
                $('input[name="customer_vehicle_id"]').val(id);
                modalSelectCustomer.classList.add('hidden');
            })

            const handleCustomerSelect = (id) => {
                const detailContainer = document.getElementById('customer-vehicle-detail-container');
                if (id) {
                    fetch(`${base_url}/api/customer_vehicles/${id}/details`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update customer details
                                document.getElementById('customer-name').textContent = data.customer
                                    .name || '-';
                                document.getElementById('customer-phone').textContent = data.customer
                                    .phone || '-';
                                document.getElementById('customer-email').textContent = data.customer
                                    .email || '-';
                                document.getElementById('customer-address').textContent = data.customer
                                    .address || '-';

                                // Update vehicle details
                                document.getElementById('vehicle-merk').textContent = data.vehicle
                                    .merk || '-';
                                document.getElementById('vehicle-type').textContent = data.vehicle
                                    .tipe || '-';
                                document.getElementById('vehicle-plate').textContent = data.vehicle
                                    .no_pol || '-';


                                detailContainer.classList.remove('hidden');

                                // Auto-fill form if exists
                                if (document.getElementById('merk')) {
                                    document.getElementById('merk').value = data.vehicle.merk || '';
                                }
                                if (document.getElementById('tipe')) {
                                    document.getElementById('tipe').value = data.vehicle.type || '';
                                }
                                if (document.getElementById('no_pol')) {
                                    document.getElementById('no_pol').value = data.vehicle.no_pol || '';
                                }
                            } else {
                                detailContainer.classList.add('hidden');
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching customer details:', error);
                            detailContainer.classList.add('hidden');
                        });
                } else {
                    detailContainer.classList.add('hidden');
                }
            }

            document.getElementById('confirm-selection').addEventListener('click', function() {
                const checkboxes = document.querySelectorAll(
                    '#product-list input[type="checkbox"]:checked');
                checkboxes.forEach(checkbox => {
                    const productId = checkbox.value;
                    const productRow = checkbox.closest('tr');
                    const kategori = productRow.querySelector('.tipe').value;
                    const quantity = productRow.querySelector('.qty').value;

                    const productName = productRow.querySelector('td:nth-child(2)').textContent;
                    const grade = productRow.querySelector('td:nth-child(3)').textContent;
                    const productPrice = productRow.querySelector('td:nth-child(4)').textContent;
                    // console.log(originalNumber(productPrice));
                    if (!selectedProducts.includes(productId)) {
                        selectedProducts.push(productId);
                        addItemRow(kategori, productName, grade, productId, originalNumber(
                            productPrice), quantity);
                    }
                });

                document.getElementById('product-selection-modal').classList.add('hidden');
                resetSelection();
            });

            // Close product selection modal
            document.getElementById('cancel-selection').addEventListener('click', function() {
                modalSelectProduct.classList.add('hidden');
                resetSelection();
            });

            // Reset product selection
            function resetSelection() {
                document.getElementById('select-all').checked = false;

                const checkboxes = document.querySelectorAll('#product-list input[type="checkbox"]');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = false;
                });
            }
        });
    </script>
@endpush
