@extends('layouts.dashboard')

@section('title', 'Detail Job Order')
@php
    use App\Models\JobOrder;
@endphp
@section('content')
    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <div
            class="p-4 flex flex-col sm:flex-row sm:justify-between justify-start items-start sm:items-center border-b border-gray-600">
            <h2 class="sm:text-xl text-sm font-semibold mb-2 sm:mb-0 text-white">Detail Job Order: {{ $jobOrder->unique_id }}
            </h2>
            <div class="flex flex-col w-full sm:w-fit sm:flex-row space-x-0 sm:space-x-2">
                @php
                    $statusClasses = [
                        'draft' => 'bg-gray-500',
                        'new' => 'bg-yellow-500',
                        'progress' => 'bg-blue-800 text-blue-800',
                        'completed' =>
                            'bg-green-500 dark:bg-green-600 dark:hover:bg-green-700 dark:focus:ring-green-800',
                        'cancelled' => 'bg-red-500',
                    ];
                    $isEditable = !in_array($jobOrder->status, ['estimation', 'completed', 'cancelled'], true);
                @endphp

                <button id="dropdownDefaultButton" data-dropdown-toggle="dropdown"
                    class="text-white mb-2 sm:mb-0 {{ $statusClasses[$jobOrder->status] }} hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center inline-flex items-center "
                    type="button">{{ $jobOrder->getDisplayStatus() }} <svg class="w-2.5 h-2.5 ms-3" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 10 6">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m1 1 4 4 4-4" />
                    </svg>
                </button>
                <div id="dropdown"
                    class="z-10 hidden bg-green divide-y divide-gray-100 rounded-lg shadow-sm w-44 bg-gray-700">
                    <ul class="py-2 text-sm text-gray-700 dark:text-gray-200" aria-labelledby="dropdownDefaultButton">
                        @foreach ($jobOrder->statuses() as $status)
                            <li>
                                <a href="{{ route('job-orders.update-status', ['id' => $jobOrder->id, 'status' => $status]) }}"
                                    class="btn-update-status text-white block px-4 py-2  hover:bg-gray-600 hover:text-white">{{ $jobOrder->getDisplayStatusAction($status) }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>



                @if ($isEditable)
                    <a href="{{ route('job-orders.edit', $jobOrder->id) }}"
                        class="text-white mb-2 sm:mb-0 bg-yellow-600 hover:bg-yellow-700 px-4 py-2 rounded-lg flex items-center ">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit
                    </a>
                    @canany(['create supply requests', 'manage inventory'])
                        <a href="{{ route('supplies.create-from-job', $jobOrder->id) }}"
                            class="bg-purple-600 mb-2 sm:mb-0 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Buat Permintaan Supply
                        </a>
                    @endcanany
                @endif
                {{-- @if ($jobOrder->status == 'completed')
                    <a href="{{ route('invoices.create-from-service', $jobOrder) }}"
                        class="text-white bg-green-600 mb-2 sm:mb-0 hover:bg-green-700 px-4 py-2 rounded-lg flex items-center ">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                        Buat Invoice
                    </a>
                @endif --}}
                <a href="{{ route('job-orders.print', $jobOrder->id) }}"
                    class="text-gray-300 mb-2 sm:mb-0 bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg flex items-center border border-gray-600">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak
                </a>
                <a href="{{ route('job-orders.index') }}"
                    class="text-gray-300 mb-2 sm:mb-0 bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded-lg flex items-center border border-gray-600">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="bg-gray-700 p-4 rounded-lg border border-gray-600">
                    <h3 class="text-lg font-medium text-white mb-4">Informasi Job Order</h3>
                    <div class="space-y-6">
                        <div>
                            <p class="text-sm text-gray-400">ID Job Order</p>
                            <p class="text-white">{{ $jobOrder->unique_id }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-400">Tanggal Service</p>
                            <p class="text-white">{{ $jobOrder->service_at->format('d M Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-400">Kilometer</p>
                            <p class="text-white">{{ number_format($jobOrder->km, 0, ',', '.') }} km</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-400">Status</p>
                            @php
                                $statusClasses = [
                                    'draft' => 'bg-blue-500 text-white',
                                    'new' => 'bg-yellow-500',
                                    'progress' => 'bg-blue-100 text-blue-800',
                                    'completed' => 'bg-green-500',
                                    'cancelled' => 'bg-red-500',
                                ];
                                $statusText = [
                                    'draft' => 'New',
                                    'new' => 'New',
                                    'progress' => 'Progress',
                                    'completed' => 'Selesai',
                                    'cancelled' => 'Batal',
                                ];
                            @endphp
                            <span class="px-2 py-1 text-xs rounded-full {{ $statusClasses[$jobOrder->status] }}">
                                {{ $statusText[$jobOrder->status] }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-700 p-4 rounded-lg border border-gray-600">
                    <h3 class="text-lg font-medium text-white mb-4">Informasi Pelanggan & Kendaraan</h3>
                    <div class="space-y-6">
                        <div>
                            <p class="text-sm text-gray-400">Nama Pelanggan</p>
                            <p class="text-white">{{ $jobOrder->customerVehicle->customer->name }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-400">Telepon</p>
                            <p class="text-white">{{ $jobOrder->customerVehicle->customer->phone }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-400">Alamat</p>
                            <p class="text-white">{{ $jobOrder->customerVehicle->customer->address }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-400">Kendaraan</p>
                            <p class="text-white">
                                {{ $jobOrder->customerVehicle->vehicle->merk }}
                                {{ $jobOrder->customerVehicle->vehicle->tipe }}
                                ({{ $jobOrder->customerVehicle->vehicle->no_pol }})
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards: Total Jasa (Tanpa Sublet), Sparepart, Sublet -->
            @php
                $cardTotalJasa = $totalJasa ?? $jobOrder->orderItems->filter(fn ($item) => ($item->product->tipe ?? '') === 'jasa')->sum('price_after_diskon');
                $cardTotalSparepart = $totalSparepart ?? $jobOrder->orderItems->filter(fn ($item) => ($item->product->tipe ?? '') !== 'jasa')->sum('price_after_diskon');
                $cardTotalSublet = $totalSublet ?? $jobOrder->sublets->where('status', '!=', 'cancelled')->sum('selling_price');
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-gray-700 p-4 rounded-lg border border-gray-600">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Total Jasa (Tanpa Sublet)</p>
                    <p class="text-xl font-bold text-blue-400 mt-1">Rp {{ number_format((float) $cardTotalJasa, 0, ',', '.') }}</p>
                </div>
                <div class="bg-gray-700 p-4 rounded-lg border border-gray-600">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Total Sparepart</p>
                    <p class="text-xl font-bold text-green-400 mt-1">Rp {{ number_format((float) $cardTotalSparepart, 0, ',', '.') }}</p>
                </div>
                <div class="bg-gray-700 p-4 rounded-lg border border-gray-600">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Total Sublet</p>
                    <p class="text-xl font-bold text-purple-300 mt-1">Rp {{ number_format((float) $cardTotalSublet, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="bg-gray-700 p-4 rounded-lg border border-gray-600 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-white">Deskripsi Kerusakan</h3>
                    @if ($isEditable)
                        <button id="delete-selected-breakdowns"
                            class="hidden bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">
                            Hapus Deskripsi Terpilih
                        </button>
                    @endif
                </div>

                @if ($jobOrder->breakdowns->count() > 0)
                    @if ($isEditable)
                        <form id="delete-breakdowns-form" action="{{ route('job-orders.delete-breakdowns', $jobOrder->id) }}"
                            method="POST">
                            @csrf
                            @method('DELETE')
                            <ul class="space-y-2 pl-4">
                                @foreach ($jobOrder->breakdowns as $breakdown)
                                    <li class="text-white flex items-center">
                                        <input type="checkbox" name="breakdowns[]" value="{{ $breakdown->id }}"
                                            class="breakdown-checkbox mr-3 rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        {{ $breakdown->name }}
                                    </li>
                                @endforeach
                            </ul>
                        </form>
                    @else
                        <ul class="space-y-2 pl-4">
                            @foreach ($jobOrder->breakdowns as $breakdown)
                                <li class="text-white flex items-center">
                                    {{ $breakdown->name }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="text-gray-400">Tidak ada data breakdown pemeriksaan</p>
                @endif
            </div>

            <div class="bg-gray-700 p-4 rounded-lg border border-gray-600 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-white">Catatan</h3>

                </div>

                <p class="text-gray-400">{{ $jobOrder->notes ?? 'Tidak Ada Catatan' }}</p>
            </div>

            <div class="bg-gray-700 p-4 rounded-lg border border-gray-600 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-white">Sparepart/Jasa</h3>
                    @if ($isEditable)
                        <button id="delete-selected"
                            class="hidden bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">
                            Hapus Item Terpilih
                        </button>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <form id="delete-items-form" action="{{ route('job-orders.delete-items', $jobOrder->id) }}"
                        method="POST">
                        @csrf
                        @method('DELETE')
                        <table class="w-full text-sm text-left text-gray-400">
                            <thead class="text-xs uppercase bg-gray-600 text-gray-300">
                                <tr>
                                    @if ($isEditable)
                                        <th class="px-4 py-3 w-10">
                                            <input type="checkbox" id="select-all"
                                                class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        </th>
                                    @endif
                                    <th class="px-4 py-3">No</th>
                                    <th class="px-4 py-3">Sparepart/Jasa</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3 text-right">FRT/QTY</th>
                                    <th class="px-4 py-3 text-right">Harga Satuan</th>
                                    <th class="px-4 py-3 text-right">Subtotal</th>
                                    <th class="px-4 py-3 text-right">Diskon</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $index = 1;
                                @endphp
                                @foreach ($jobOrder->orderItems as $item)
                                    @if ($item->product->tipe != 'jasa')
                                        <tr class="border-b border-gray-600">
                                            @if ($isEditable)
                                                <td class="px-4 py-3">
                                                    <input type="checkbox" name="items[]" value="{{ $item->id }}"
                                                        class="item-checkbox rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                                </td>
                                            @endif
                                            <td class="px-4 py-3">{{ $index }}</td>
                                            <td class="px-4 py-3">{{ $item->product->name }}</td>
                                            <td class="px-4 py-3">{{ $item->product->tipe }}</td>

                                            <td class="px-4 py-3 text-right">{{ $item->quantity }}
                                            </td>
                                            <td class="px-4 py-3 text-right">Rp
                                                {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right">Rp
                                                {{ number_format($item->total_price, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right">Rp
                                                {{ number_format($item->unit_price * $item->quantity * ($item->diskon_value / 100), 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-right">Rp
                                                {{ number_format($item->price_after_diskon, 0, ',', '.') }}</td>
                                        </tr>
                                        @php
                                            $index++;
                                        @endphp
                                    @endif
                                @endforeach
                                @foreach ($jobOrder->orderItems as $item)
                                    @if ($item->product->tipe == 'jasa')
                                        <tr class="border-b border-gray-600">
                                            @if ($isEditable)
                                                <td class="px-4 py-3">
                                                    <input type="checkbox" name="items[]" value="{{ $item->id }}"
                                                        class="item-checkbox rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                                </td>
                                            @endif
                                            <td class="px-4 py-3">{{ $index }}</td>
                                            <td class="px-4 py-3">{{ $item->product->name }}</td>
                                            <td class="px-4 py-3">Jasa</td>

                                            <td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') ?: '0' }}
                                            </td>
                                            <td class="px-4 py-3 text-right"></td>
                                            <td class="px-4 py-3 text-right">Rp
                                                {{ number_format($item->total_price, 0, ',', '.') }}</td>
                                            @if ($item->product->tipe != 'jasa')
                                                <td class="px-4 py-3 text-right">Rp
                                                    {{ number_format($item->unit_price * $item->quantity * ($item->diskon_value / 100), 0, ',', '.') }}
                                                </td>
                                            @elseif($item->product->tipe == 'jasa')
                                                <td class="px-4 py-3 text-right">Rp
                                                    {{ number_format(100000 * $item->quantity * ($item->diskon_value / 100), 0, ',', '.') }}
                                                </td>
                                            @endif
                                            <td class="px-4 py-3 text-right">Rp
                                                {{ number_format($item->price_after_diskon, 0, ',', '.') }}</td>
                                        </tr>
                                        @php
                                            $index++;
                                        @endphp
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </form>
                </div>
            </div>

            <div class="bg-gray-700 p-4 rounded-lg border border-gray-600 mb-6">
                @php
                    $hasUnbilledSublets = $jobOrder->sublets
                        ->where('status', '!=', 'cancelled')
                        ->contains(fn ($s) => !$s->isBilled());
                @endphp
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-white">Jasa Sublet (Internal)</h3>
                    @if ($hasUnbilledSublets && Route::has('bills.create-from-sublets'))
                        <a href="{{ route('bills.create-from-sublets', ['job_order_id' => $jobOrder->id]) }}"
                            class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-1.5 rounded text-sm">
                            Buat Tagihan Sublet
                        </a>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    @if ($jobOrder->sublets->count() > 0)
                        <table class="w-full text-sm text-left text-gray-300">
                            <thead class="text-xs uppercase bg-gray-600 text-gray-300">
                                <tr>
                                    <th class="px-4 py-3">Vendor</th>
                                    <th class="px-4 py-3">Jasa Sublet</th>
                                    <th class="px-4 py-3 text-right">Qty</th>
                                    <th class="px-4 py-3 text-right">Modal Vendor</th>
                                    <th class="px-4 py-3 text-right">Markup</th>
                                    <th class="px-4 py-3 text-right">Harga Jual</th>
                                    <th class="px-4 py-3 text-right">Profit</th>
                                    <th class="px-4 py-3">Tagihan</th>
                                    @if ($isEditable)
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jobOrder->sublets as $sublet)
                                    @php $isBilled = $sublet->isBilled(); @endphp
                                    <tr class="border-b border-gray-600">
                                        <td class="px-4 py-3">{{ $sublet->supplier->name ?? '-' }}</td>
                                        <td class="px-4 py-3">
                                            {{ $sublet->service_name }}
                                            @if ($sublet->description)
                                                <div class="text-xs text-gray-400">{{ $sublet->description }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format((float) $sublet->quantity, 2, '.', ''), '0'), '.') ?: '0' }}</td>
                                        <td class="px-4 py-3 text-right">Rp {{ number_format($sublet->vendor_total, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            {{ $sublet->markup_type === 'percentage' ? rtrim(rtrim($sublet->markup_value, '0'), '.') . '%' : 'Rp ' . number_format($sublet->markup_value, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-medium text-white">Rp {{ number_format($sublet->selling_price, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-green-400">Rp {{ number_format($sublet->profit, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3">
                                            @if ($isBilled)
                                                <a href="{{ route('bills.show', $sublet->activeBillItem->bill_id) }}"
                                                    class="px-2 py-1 text-xs rounded-full bg-green-600 hover:bg-green-700 text-white">
                                                    Sudah Ditagihkan
                                                </a>
                                            @else
                                                <span class="px-2 py-1 text-xs rounded-full bg-gray-500 text-white">Belum Ditagihkan</span>
                                            @endif
                                        </td>
                                        @if ($isEditable)
                                            <td class="px-4 py-3 text-right">
                                                @if (!$isBilled)
                                                    <form action="{{ route('job-order-sublets.destroy', $sublet->id) }}" method="POST"
                                                        onsubmit="return confirm('Hapus jasa sublet ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-400 hover:text-red-300 text-xs">Hapus</button>
                                                    </form>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-gray-400">Tidak ada jasa sublet pada Work Order ini.</p>
                    @endif
                </div>
            </div>

            <div class="bg-gray-700 p-4 rounded-lg border border-gray-600 mb-6">
                <h3 class="text-lg font-medium text-white mb-4">Rincian Biaya</h3>
                <div class="overflow-x-auto">
                    <div class="flex justify-between mb-2 items-center">
                        <span class="text-gray-300">Subtotal:</span>
                        <span id="subtotal" class="text-gray-300">Rp
                            {{ number_format($jobOrder->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between mb-2">
                        <span class="text-gray-300">Diskon:</span>
                        @if ($jobOrder->diskon_unit == 'percentage')
                            <span id="subtotal" class="text-gray-300">({{ $jobOrder->diskon_value }}%)</span>
                        @else
                            <span id="subtotal" class="text-gray-300">Rp
                                {{ number_format($jobOrder->diskon_value, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    <div class="flex justify-between text-lg font-medium">
                        <span class="text-gray-300">Total:</span>
                        <span id="total" class="text-blue-400">Rp
                            {{ number_format($jobOrder->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            @if ($jobOrder->status != 'completed' && $jobOrder->status != 'progress')
                <div class="flex justify-end space-x-4">
                    <form action="{{ route('job-orders.destroy', $jobOrder->id) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="text-white bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg flex items-center"
                            onclick="return confirm('Apakah Anda yakin ingin menghapus job order ini?')">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Hapus
                        </button>
                    </form>

                </div>
            @endif

        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Status update confirmation
        $('.btn-update-status').click(function(e) {
            e.preventDefault();
            var href = $(this).attr('href');
            Swal.fire({
                title: 'Ubah Status?',
                text: "Pastikan status yang dipilih sudah sesuai.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#aaa',
                confirmButtonText: 'Ya, ubah',
                background: '#1f2937',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        });

        // Checkbox functionality
        $(document).ready(function() {
            // Select all checkbox
            $('#select-all').change(function() {
                $('.item-checkbox').prop('checked', $(this).prop('checked'));
                toggleDeleteButton();
            });

            // Individual checkbox
            $('.item-checkbox').change(function() {
                if (!$(this).prop('checked')) {
                    $('#select-all').prop('checked', false);
                }
                toggleDeleteButton();
            });

            // Toggle delete button visibility
            function toggleDeleteButton() {
                const anyChecked = $('.item-checkbox:checked').length > 0;
                $('#delete-selected').toggleClass('hidden', !anyChecked);
            }

            // Delete selected items
            $('#delete-selected').click(function(e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Hapus Item Terpilih?',
                    text: "Item yang dihapus tidak dapat dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal',
                    background: '#1f2937',
                    color: '#fff'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#delete-items-form').submit();
                    }
                });
            });

            function toggleBreakdownDeleteButton() {
                const anyChecked = $('.breakdown-checkbox:checked').length > 0;
                $('#delete-selected-breakdowns').toggleClass('hidden', !anyChecked);
            }

            // Breakdown checkbox change event
            $('.breakdown-checkbox').change(function() {
                toggleBreakdownDeleteButton();
            });

            // Delete selected breakdowns
            $('#delete-selected-breakdowns').click(function(e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Hapus Breakdown Terpilih?',
                    text: "Breakdown yang dihapus tidak dapat dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal',
                    background: '#1f2937',
                    color: '#fff'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#delete-breakdowns-form').submit();
                    }
                });
            });
        });
    </script>
@endpush
