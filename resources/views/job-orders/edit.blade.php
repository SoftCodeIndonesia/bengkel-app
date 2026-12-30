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
                    $initialJasaCount = $jobOrder->orderItems->filter(fn ($i) => ($i->product->tipe ?? '') === 'jasa')->count();
                    $initialSubletCount = $jobOrder->sublets->count();
                @endphp
                <!-- Jasa & Sublet Section (Tabbed) -->
                <div class="mb-6" id="jasa-sublet-section">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-3 border-b border-gray-600 pb-2">
                        <div class="flex items-center gap-3">
                            <h3 class="section-title text-white mb-0">Jasa &amp; Sublet</h3>
                            <div class="inline-flex rounded-lg bg-gray-900/60 p-1 border border-gray-600" role="tablist">
                                <button type="button" id="tab-btn-jasa" data-tab="jasa"
                                    class="jasa-sublet-tab px-3 py-1.5 text-sm font-medium rounded-md bg-blue-600 text-white transition">
                                    Jasa
                                    <span id="badge-jasa-count" class="ml-1.5 px-1.5 py-0.5 text-xs rounded-full bg-blue-800 text-blue-100">{{ $initialJasaCount }}</span>
                                </button>
                                <button type="button" id="tab-btn-sublet" data-tab="sublet"
                                    class="jasa-sublet-tab px-3 py-1.5 text-sm font-medium rounded-md text-gray-300 hover:text-white transition">
                                    Sublet
                                    <span id="badge-sublet-count" class="ml-1.5 px-1.5 py-0.5 text-xs rounded-full bg-gray-700 text-gray-200">{{ $initialSubletCount }}</span>
                                </button>
                            </div>
                        </div>
                        <div id="tab-header-actions-jasa">
                            <button type="button" id="add-service"
                                class="text-blue-400 hover:text-blue-300 flex items-center text-sm font-medium">
                                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                Tambah Jasa
                            </button>
                        </div>
                        <div id="tab-header-actions-sublet" class="hidden">
                            <button type="button" id="add-sublet"
                                class="text-purple-400 hover:text-purple-300 flex items-center text-sm font-medium">
                                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                Input Sublet Manual
                            </button>
                        </div>
                    </div>

                    <!-- Tab Panel: Jasa Reguler -->
                    <div id="tab-panel-jasa">
                        <div class="relative overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-600 bg-gray-700 text-white text-sm"
                                id="service-table">
                                <thead class="uppercase bg-gray-700 text-gray-400">
                                    <tr>
                                        <th class="p-2">Jasa</th>
                                        <th class="p-2">Kategori</th>
                                        <th class="p-2">FRT (Jam)</th>
                                        <th class="p-2 text-right w-44"></th>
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
                                                data-tipe="{{ $item->product->tipe }}">
                                                <td class="p-2" width="200px">
                                                    <input type="hidden" name="items[{{ $itemIndex }}][id]"
                                                        value="{{ $item->id }}">
                                                    <input type="hidden" name="items[{{ $itemIndex }}][product_id]"
                                                        value="{{ $item->product_id }}">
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
                                                <td class="p-2 text-right">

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

                    <!-- Tab Panel: Sublet (Harga per Vendor) -->
                    <div id="tab-panel-sublet" class="hidden space-y-4">
                        <div class="bg-gray-900/40 border border-gray-600 rounded-lg p-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                                <div>
                                    <h4 class="text-sm font-medium text-purple-300">Pilih Jasa Sublet (Harga per Vendor)</h4>
                                    <p class="text-xs text-gray-400">Setiap baris menampilkan kombinasi jasa sublet dan harga masing-masing vendor.</p>
                                </div>
                                <input type="text" id="sublet-catalog-search" placeholder="Cari jasa atau vendor..."
                                    class="w-full sm:w-64 bg-gray-800 border border-gray-600 text-white rounded-md py-1.5 px-3 text-sm focus:outline-none focus:ring-purple-500 focus:border-purple-500">
                            </div>

                            @if (empty($subletCatalog) || count($subletCatalog) === 0)
                                <div class="text-xs text-gray-400 py-2">
                                    Belum ada katalog harga jasa sublet per vendor. Tambah di menu
                                    <a href="{{ route('services.create') }}" class="text-purple-300 underline hover:text-white">Jasa &amp; Sublet</a>
                                    atau gunakan tombol <strong class="text-gray-200">Input Sublet Manual</strong>.
                                </div>
                            @else
                                <div class="max-h-56 overflow-y-auto border border-gray-700 rounded">
                                    <table class="min-w-full divide-y divide-gray-700 text-xs text-gray-200">
                                        <thead class="bg-gray-800 text-gray-400 uppercase sticky top-0">
                                            <tr>
                                                <th class="px-3 py-2 text-left">Jasa Sublet</th>
                                                <th class="px-3 py-2 text-left">Vendor</th>
                                                <th class="px-3 py-2 text-right">Harga Vendor</th>
                                                <th class="px-3 py-2 text-right">Harga Jual</th>
                                                <th class="px-3 py-2 text-right">Profit</th>
                                                <th class="px-3 py-2 text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="sublet-catalog-body" class="divide-y divide-gray-700 bg-gray-800/50">
                                            @foreach ($subletCatalog as $entry)
                                                @php
                                                    $searchKey = strtolower(($entry->product->name ?? '') . ' ' . ($entry->supplier->name ?? '') . ' ' . ($entry->notes ?? ''));
                                                @endphp
                                                <tr class="sublet-catalog-row hover:bg-gray-700/60" data-search="{{ $searchKey }}">
                                                    <td class="px-3 py-2 font-medium text-white">
                                                        {{ $entry->product->name ?? '-' }}
                                                        @if ($entry->notes)
                                                            <div class="text-[11px] text-gray-400">{{ $entry->notes }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2 text-purple-200">{{ $entry->supplier->name ?? '-' }}</td>
                                                    <td class="px-3 py-2 text-right">Rp {{ number_format($entry->vendor_cost, 0, ',', '.') }}</td>
                                                    <td class="px-3 py-2 text-right font-semibold text-white">Rp {{ number_format($entry->selling_price, 0, ',', '.') }}</td>
                                                    <td class="px-3 py-2 text-right {{ $entry->profit >= 0 ? 'text-green-400' : 'text-red-400' }}">
                                                        Rp {{ number_format($entry->profit, 0, ',', '.') }}
                                                    </td>
                                                    <td class="px-3 py-2 text-center">
                                                        <button type="button"
                                                            class="pick-sublet-catalog px-2.5 py-1 rounded bg-purple-600 hover:bg-purple-700 text-white font-medium"
                                                            data-product-id="{{ $entry->product_id }}"
                                                            data-supplier-id="{{ $entry->supplier_id }}"
                                                            data-service-name="{{ $entry->product->name ?? '' }}"
                                                            data-vendor-cost="{{ (float) $entry->vendor_cost }}"
                                                            data-selling-price="{{ (float) $entry->selling_price }}">
                                                            + Pilih
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <div class="relative overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-600 bg-gray-700 text-white text-sm" id="sublet-table">
                                <thead class="uppercase bg-gray-700 text-gray-400">
                                    <tr>
                                        <th class="p-2 text-left">Nama Jasa Sublet</th>
                                        <th class="p-2 text-left">Vendor Sublet</th>
                                        <th class="p-2">Qty</th>
                                        <th class="p-2 text-right">Harga Vendor</th>
                                        <th class="p-2 text-right">Harga Jual</th>
                                        <th class="p-2 text-right">Subtotal Jual</th>
                                        <th class="p-2 text-right">Profit</th>
                                        <th class="p-2">Status</th>
                                        <th class="p-2">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="sublet-items-container">
                                    @foreach ($jobOrder->sublets as $subIndex => $sublet)
                                        @php
                                            $isBilled = $sublet->isBilled();
                                            $unitSellingPrice = (float) $sublet->quantity > 0
                                                ? round((float) $sublet->selling_price / (float) $sublet->quantity, 2)
                                                : (float) $sublet->selling_price;
                                        @endphp
                                        <tr class="border-b border-gray-600 sublet-row" data-status="{{ $sublet->status }}">
                                            <td class="p-2" width="190px">
                                                <input type="hidden" class="sublet-id-input" name="sublets[{{ $subIndex }}][id]" value="{{ $sublet->id }}">
                                                <input type="hidden" name="sublets[{{ $subIndex }}][product_id]" value="{{ $sublet->product_id }}">
                                                <input type="text" name="sublets[{{ $subIndex }}][service_name]" value="{{ $sublet->service_name }}" required
                                                    class="w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                                            </td>
                                            <td class="p-2" width="180px">
                                                @if ($isBilled)
                                                    <input type="hidden" name="sublets[{{ $subIndex }}][supplier_id]" value="{{ $sublet->supplier_id }}">
                                                @endif
                                                <select {{ $isBilled ? 'disabled' : '' }} name="{{ $isBilled ? '' : "sublets[{$subIndex}][supplier_id]" }}" required
                                                    class="w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                                                    @foreach ($subletVendors as $vendor)
                                                        <option value="{{ $vendor->id }}" {{ (int) $sublet->supplier_id === (int) $vendor->id ? 'selected' : '' }}>
                                                            {{ $vendor->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="p-2" width="80px">
                                                @if ($isBilled)
                                                    <input type="hidden" class="sublet-qty" name="sublets[{{ $subIndex }}][quantity]" value="{{ $sublet->quantity }}">
                                                    <span class="text-gray-300">{{ $sublet->quantity }}</span>
                                                @else
                                                    <input type="number" step="0.01" min="0.01" name="sublets[{{ $subIndex }}][quantity]" value="{{ $sublet->quantity }}" required
                                                        class="sublet-qty w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                                                @endif
                                            </td>
                                            <td class="p-2" width="130px">
                                                @if ($isBilled)
                                                    <input type="hidden" class="sublet-cost" name="sublets[{{ $subIndex }}][vendor_cost]" value="{{ $sublet->vendor_cost }}">
                                                    <span class="text-gray-300">Rp {{ number_format($sublet->vendor_cost, 0, ',', '.') }}</span>
                                                @else
                                                    <input type="number" step="0.01" min="0" name="sublets[{{ $subIndex }}][vendor_cost]" value="{{ $sublet->vendor_cost }}" required
                                                        class="sublet-cost w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 text-right">
                                                @endif
                                            </td>
                                            <td class="p-2" width="130px">
                                                <input type="number" step="0.01" min="0" name="sublets[{{ $subIndex }}][unit_selling_price]" value="{{ $unitSellingPrice }}" required
                                                    class="sublet-unit-selling w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 text-right">
                                            </td>
                                            <td class="p-2 text-right whitespace-nowrap">
                                                <span class="sublet-selling text-gray-200" data-value="{{ $sublet->status === 'cancelled' ? 0 : $sublet->selling_price }}">
                                                    Rp {{ number_format($sublet->selling_price, 0, ',', '.') }}
                                                </span>
                                            </td>
                                            <td class="p-2 text-right whitespace-nowrap">
                                                <span class="sublet-profit text-green-400">Rp {{ number_format($sublet->profit, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="p-2" width="120px">
                                                <select name="sublets[{{ $subIndex }}][status]" class="sublet-status w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                                                    <option value="pending" {{ $sublet->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                                    <option value="in_progress" {{ $sublet->status === 'in_progress' ? 'selected' : '' }}>Proses</option>
                                                    <option value="completed" {{ $sublet->status === 'completed' ? 'selected' : '' }}>Selesai</option>
                                                    @if (!$isBilled)
                                                        <option value="cancelled" {{ $sublet->status === 'cancelled' ? 'selected' : '' }}>Batal</option>
                                                    @endif
                                                </select>
                                            </td>
                                            <td class="p-2 text-center">
                                                @if ($isBilled)
                                                    <span class="px-2 py-1 text-xs rounded bg-yellow-700 text-yellow-100 whitespace-nowrap">Sudah Ditagihkan</span>
                                                @else
                                                    <button type="button" class="remove-sublet text-red-500 hover:text-red-400">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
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
                                            data-tipe="{{ $item->product->tipe }}">
                                            <td class="p-2" width="200px">
                                                <input type="hidden" name="items[{{ $itemIndex }}][id]"
                                                    value="{{ $item->id }}">
                                                <input type="hidden" name="items[{{ $itemIndex }}][product_id]"
                                                    value="{{ $item->product_id }}">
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
                                <span class="text-gray-300">Total Sublet:</span>
                                <input type="text" name="total_sublet" id="total-sublet" value="Rp {{ number_format($total_sublet ?? 0, 0, ',', '.') }}"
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

            var job_order = @json($jobOrder);
            itemCounter = job_order.order_items.length;

            calculateTotal();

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
                        <td class="p-2 text-center">
                            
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

            // Tab switcher for Jasa & Sublet (toggle hidden only, never disable inputs)
            function switchJasaSubletTab(tab) {
                const isSublet = tab === 'sublet';
                document.getElementById('tab-panel-jasa').classList.toggle('hidden', isSublet);
                document.getElementById('tab-panel-sublet').classList.toggle('hidden', !isSublet);
                document.getElementById('tab-header-actions-jasa').classList.toggle('hidden', isSublet);
                document.getElementById('tab-header-actions-sublet').classList.toggle('hidden', !isSublet);

                const btnJasa = document.getElementById('tab-btn-jasa');
                const btnSublet = document.getElementById('tab-btn-sublet');
                if (isSublet) {
                    btnSublet.classList.add('bg-purple-600', 'text-white');
                    btnSublet.classList.remove('text-gray-300');
                    btnJasa.classList.remove('bg-blue-600', 'text-white');
                    btnJasa.classList.add('text-gray-300');
                } else {
                    btnJasa.classList.add('bg-blue-600', 'text-white');
                    btnJasa.classList.remove('text-gray-300');
                    btnSublet.classList.remove('bg-purple-600', 'text-white');
                    btnSublet.classList.add('text-gray-300');
                }
            }

            document.querySelectorAll('.jasa-sublet-tab').forEach(btn => {
                btn.addEventListener('click', () => switchJasaSubletTab(btn.dataset.tab));
            });

            const catalogSearchInput = document.getElementById('sublet-catalog-search');
            if (catalogSearchInput) {
                catalogSearchInput.addEventListener('input', function() {
                    const q = this.value.trim().toLowerCase();
                    document.querySelectorAll('.sublet-catalog-row').forEach(row => {
                        row.classList.toggle('hidden', q !== '' && !(row.dataset.search || '').includes(q));
                    });
                });
            }

            const subletVendors = @json($subletVendors ?? []);
            let subletCounter = {{ $jobOrder->sublets->count() }};

            function escapeHtmlAttr(str) {
                return String(str ?? '').replace(/[&<>"']/g, function(ch) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
                });
            }

            function buildVendorOptions(selectedId = '') {
                return ['<option value="">Pilih Vendor...</option>']
                    .concat(subletVendors.map(v => {
                        const sel = String(v.id) === String(selectedId) ? 'selected' : '';
                        return `<option value="${v.id}" ${sel}>${escapeHtmlAttr(v.name)}</option>`;
                    }))
                    .join('');
            }

            function bindSubletRow(row) {
                const recalc = () => {
                    const qty = parseFloat(row.querySelector('.sublet-qty').value) || 0;
                    const cost = parseFloat(row.querySelector('.sublet-cost').value) || 0;
                    const unitSell = parseFloat(row.querySelector('.sublet-unit-selling').value) || 0;
                    const statusEl = row.querySelector('.sublet-status');
                    const isCancelled = statusEl && statusEl.value === 'cancelled';
                    const vendorTotal = qty * cost;
                    const selling = qty * unitSell;
                    const profit = selling - vendorTotal;
                    row.querySelector('.sublet-selling').textContent = 'Rp ' + formatNumber(selling);
                    row.querySelector('.sublet-selling').dataset.value = isCancelled ? 0 : selling;
                    const profitEl = row.querySelector('.sublet-profit');
                    profitEl.textContent = (profit < 0 ? '-' : '') + 'Rp ' + formatNumber(Math.abs(profit));
                    profitEl.className = 'sublet-profit ' + (profit >= 0 ? 'text-green-400' : 'text-red-400');
                    calculateTotal();
                };
                row.querySelectorAll('.sublet-qty, .sublet-cost, .sublet-unit-selling, .sublet-status').forEach(el => {
                    el.addEventListener('input', recalc);
                    el.addEventListener('change', recalc);
                });
                const rm = row.querySelector('.remove-sublet');
                if (rm) {
                    rm.addEventListener('click', () => {
                        const idInput = row.querySelector('.sublet-id-input');
                        if (idInput && idInput.value && !idInput.value.startsWith('delete_')) {
                            idInput.value = 'delete_' + idInput.value;
                            row.style.display = 'none';
                        } else {
                            row.remove();
                        }
                        calculateTotal();
                    });
                }
                recalc();
            }

            document.querySelectorAll('.sublet-row').forEach(bindSubletRow);

            function addSubletRow(data = {}) {
                const tr = document.createElement('tr');
                tr.className = 'border-b border-gray-600 sublet-row';
                const productIdVal = data.product_id ?? '';
                const serviceNameVal = data.service_name ?? '';
                const qtyVal = data.quantity ?? 1;
                const costVal = data.vendor_cost ?? 0;
                const sellVal = data.unit_selling_price ?? 0;

                tr.innerHTML = `
                    <td class="p-2" width="190px">
                        <input type="hidden" name="sublets[${subletCounter}][product_id]" value="${escapeHtmlAttr(productIdVal)}">
                        <input type="text" name="sublets[${subletCounter}][service_name]" value="${escapeHtmlAttr(serviceNameVal)}" required placeholder="Nama jasa sublet" class="w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                    </td>
                    <td class="p-2" width="180px">
                        <select name="sublets[${subletCounter}][supplier_id]" required class="w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">${buildVendorOptions(data.supplier_id ?? '')}</select>
                    </td>
                    <td class="p-2" width="80px">
                        <input type="number" step="0.01" min="0.01" name="sublets[${subletCounter}][quantity]" value="${escapeHtmlAttr(qtyVal)}" required class="sublet-qty w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                    </td>
                    <td class="p-2" width="130px">
                        <input type="number" step="0.01" min="0" name="sublets[${subletCounter}][vendor_cost]" value="${escapeHtmlAttr(costVal)}" required class="sublet-cost w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 text-right">
                    </td>
                    <td class="p-2" width="130px">
                        <input type="number" step="0.01" min="0" name="sublets[${subletCounter}][unit_selling_price]" value="${escapeHtmlAttr(sellVal)}" required class="sublet-unit-selling w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2 text-right">
                    </td>
                    <td class="p-2 text-right whitespace-nowrap"><span class="sublet-selling text-gray-200" data-value="0">Rp 0</span></td>
                    <td class="p-2 text-right whitespace-nowrap"><span class="sublet-profit text-green-400">Rp 0</span></td>
                    <td class="p-2" width="120px">
                        <select name="sublets[${subletCounter}][status]" class="sublet-status w-full bg-gray-700 border border-gray-600 text-white rounded-md py-1 px-2">
                            <option value="pending">Pending</option>
                            <option value="in_progress">Proses</option>
                            <option value="completed">Selesai</option>
                        </select>
                    </td>
                    <td class="p-2 text-center">
                        <button type="button" class="remove-sublet text-red-500 hover:text-red-400">Hapus</button>
                    </td>
                `;
                document.getElementById('sublet-items-container').appendChild(tr);
                subletCounter++;
                bindSubletRow(tr);
            }

            const addSubletBtn = document.getElementById('add-sublet');
            if (addSubletBtn) {
                addSubletBtn.addEventListener('click', () => addSubletRow());
            }

            document.querySelectorAll('.pick-sublet-catalog').forEach(btn => {
                btn.addEventListener('click', () => {
                    addSubletRow({
                        product_id: btn.dataset.productId,
                        supplier_id: btn.dataset.supplierId,
                        service_name: btn.dataset.serviceName,
                        quantity: 1,
                        vendor_cost: btn.dataset.vendorCost,
                        unit_selling_price: btn.dataset.sellingPrice,
                    });
                });
            });

            // Calculate total
            function calculateTotal() {
                let totalSparepart = 0;
                let totalJasa = 0;
                let totalSublet = 0;
                let totalDiskonItem = 0;
                let subtotal = 0;
                let jasaCount = 0;
                let subletCount = 0;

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
                            jasaCount++;
                        }

                        totalDiskonItem += (subtotalValue - totalAfterDiskon);
                        subtotal += totalAfterDiskon;
                    }
                });

                document.querySelectorAll('.sublet-row').forEach(row => {
                    if (row.style.display !== 'none') {
                        const val = parseFloat(row.querySelector('.sublet-selling')?.dataset.value || 0) || 0;
                        totalSublet += val;
                        subletCount++;
                    }
                });

                const badgeJasa = document.getElementById('badge-jasa-count');
                if (badgeJasa) badgeJasa.textContent = jasaCount;
                const badgeSublet = document.getElementById('badge-sublet-count');
                if (badgeSublet) badgeSublet.textContent = subletCount;

                const grandTotal = subtotal + totalSublet;

                document.getElementById('total-sparepart').value = 'Rp ' + formatNumber(totalSparepart);
                document.getElementById('total-jasa').value = 'Rp ' + formatNumber(totalJasa);
                if (document.getElementById('total-sublet')) {
                    document.getElementById('total-sublet').value = 'Rp ' + formatNumber(totalSublet);
                }
                document.getElementById('total-diskon-item').value = 'Rp ' + formatNumber(totalDiskonItem);
                document.getElementById('total').value = 'Rp ' + formatNumber(grandTotal);

                // Update hidden inputs
                document.querySelector('input[name="total"]').value = formatNumber(grandTotal);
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
