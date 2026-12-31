@extends('layouts.dashboard')

@section('title', 'Dashboard Kendaraan - ' . $vehicle->no_pol)

@push('styles')
    <style>
        .vehicle-plate-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.85rem;
            border-radius: 0.5rem;
            background-color: #111827;
            border: 2px solid #f59e0b;
            color: #fbbf24;
            font-weight: 800;
            letter-spacing: 0.08em;
            font-size: 1.125rem;
            line-height: 1.4;
        }

        .vehicle-search-wrap {
            position: relative;
            width: 100%;
            max-width: 22rem;
        }

        .vehicle-search-input {
            width: 100%;
            background-color: #374151;
            border: 1px solid #4b5563;
            color: #f9fafb;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem 0.5rem 2.25rem;
            font-size: 0.875rem;
        }

        .vehicle-search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 1px #3b82f6;
        }

        .vehicle-search-icon {
            position: absolute;
            left: 0.7rem;
            top: 50%;
            transform: translateY(-50%);
            width: 1rem;
            height: 1rem;
            color: #9ca3af;
            pointer-events: none;
        }

        .vehicle-search-results {
            display: none;
            position: absolute;
            top: calc(100% + 0.25rem);
            left: 0;
            right: 0;
            z-index: 60;
            background-color: #1f2937;
            border: 1px solid #4b5563;
            border-radius: 0.5rem;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.5);
            max-height: 18rem;
            overflow-y: auto;
        }

        .vehicle-search-results.is-open {
            display: block;
        }

        .vehicle-search-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            padding: 0.625rem 0.75rem;
            border-bottom: 1px solid #374151;
            color: #f3f4f6;
            text-decoration: none;
            font-size: 0.8125rem;
        }

        .vehicle-search-item:last-child {
            border-bottom: 0;
        }

        .vehicle-search-item:hover {
            background-color: #374151;
        }

        .vd-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .vd-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .vd-kpi-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        .vd-kpi-card {
            background-color: #374151;
            border: 1px solid #4b5563;
            border-radius: 0.5rem;
            padding: 1rem;
        }

        .vd-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.375rem;
            border-bottom: 1px solid #4b5563;
            margin-bottom: 1rem;
        }

        .vd-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.625rem 0.9rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #9ca3af;
            background: transparent;
            border: 0;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            cursor: pointer;
            white-space: nowrap;
            transition: color 0.15s ease, border-color 0.15s ease;
        }

        .vd-tab-btn:hover {
            color: #e5e7eb;
        }

        .vd-tab-btn.is-active {
            color: #60a5fa;
            border-bottom-color: #3b82f6;
        }

        .vd-tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.4rem;
            padding: 0.1rem 0.45rem;
            font-size: 0.7rem;
            font-weight: 700;
            border-radius: 9999px;
            background-color: #374151;
            color: #d1d5db;
        }

        .vd-tab-btn.is-active .vd-tab-badge {
            background-color: #1d4ed8;
            color: #ffffff;
        }

        .vd-tab-panel {
            display: none;
        }

        .vd-tab-panel.is-active {
            display: block;
        }

        .vd-progress-track {
            width: 100%;
            height: 0.75rem;
            border-radius: 9999px;
            background-color: #1f2937;
            overflow: hidden;
            display: flex;
            margin-bottom: 1rem;
        }

        .vd-header {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #4b5563;
        }

        @media (min-width: 1024px) {
            .vd-header {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }

        .vd-header-actions {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            align-items: stretch;
        }

        @media (min-width: 640px) {
            .vd-header-actions {
                flex-direction: row;
                align-items: center;
            }
        }

        .vd-insights-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1.25rem;
            align-items: stretch;
        }

        @media (min-width: 1024px) {
            .vd-insights-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .vd-card {
            background-color: #374151;
            border: 1px solid #4b5563;
            border-radius: 0.75rem;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .vd-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding-bottom: 0.75rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid #4b5563;
        }

        .vd-card-title {
            font-size: 1rem;
            font-weight: 600;
            color: #ffffff;
            margin: 0;
            line-height: 1.4;
        }

        .vd-card-body {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
            flex: 1;
        }

        .vd-card-footer {
            margin-top: auto;
            padding-top: 0.875rem;
            border-top: 1px solid #4b5563;
        }

        .vd-spec-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.875rem 1rem;
        }

        .vd-spec-full {
            grid-column: 1 / -1;
        }

        .vd-spec-label {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-bottom: 0.15rem;
        }

        .vd-spec-value {
            font-size: 0.875rem;
            color: #f9fafb;
            font-weight: 500;
            word-break: break-word;
            line-height: 1.4;
        }

        .vd-divider-top {
            margin-top: 1rem;
            padding-top: 0.875rem;
            border-top: 1px solid #4b5563;
        }

        .vd-owner-list {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
            font-size: 0.75rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .vd-cost-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            padding: 0.625rem 0.75rem;
            background-color: #1f2937;
            border: 1px solid #4b5563;
            border-radius: 0.5rem;
            font-size: 0.875rem;
        }

        .vd-cost-dot {
            display: inline-block;
            width: 0.625rem;
            height: 0.625rem;
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .vd-cost-amount {
            text-align: right;
            font-weight: 600;
            color: #ffffff;
            white-space: nowrap;
        }

        .vd-cost-pct {
            font-size: 0.75rem;
            color: #9ca3af;
            font-weight: 400;
            margin-left: 0.25rem;
        }

        .vd-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.875rem;
        }

        .vd-empty {
            text-align: center;
            padding: 2.25rem 1rem;
            color: #9ca3af;
            font-size: 0.875rem;
        }

        .vd-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.15rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
        }

        .vd-text-amber { color: #fbbf24; }
        .vd-text-green { color: #4ade80; }
        .vd-text-blue { color: #60a5fa; }
        .vd-text-muted { color: #9ca3af; }
        .vd-font-normal { font-weight: 400; }

        .vd-table tbody tr:hover {
            background-color: rgba(75, 85, 99, 0.35);
        }

        .vd-align-top {
            vertical-align: top;
        }

        .vd-list {
            list-style: disc;
            padding-left: 1.25rem;
            margin: 0;
        }

        .vd-list li + li {
            margin-top: 0.25rem;
        }

        .vd-card-note {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-top: 0.375rem;
            line-height: 1.4;
        }
    </style>
@endpush

@section('content')
    @php
        $totalComposition = $totalSparepartCost + $totalServiceCost;
        $sparepartPct = $totalComposition > 0 ? round(($totalSparepartCost / $totalComposition) * 100, 1) : 0;
        $servicePct = $totalComposition > 0 ? round(100 - $sparepartPct, 1) : 0;

        $woStatusColors = [
            'draft' => 'bg-gray-600 text-gray-200',
            'new' => 'bg-yellow-500 text-gray-900',
            'progress' => 'bg-blue-600 text-white',
            'completed' => 'bg-green-600 text-white',
            'cancelled' => 'bg-red-600 text-white',
            'estimation' => 'bg-purple-600 text-white',
        ];
        $invoiceStatusColors = [
            'paid' => 'bg-green-600 text-white',
            'partial' => 'bg-blue-600 text-white',
            'unpaid' => 'bg-yellow-500 text-gray-900',
        ];
        $paymentTypeLabels = [
            'cash' => 'Cash',
            'tempo' => 'Tempo',
            'installment' => 'Bertahap',
        ];
        $fmtQty = fn ($val) => rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.') ?: '0';
        $engagementCount = $estimations->count() + $appointments->count() + $followUps->count();
    @endphp

    <div class="bg-gray-800 shadow overflow-hidden border border-gray-600">
        <!-- Top Header & Quick Search -->
        <div class="vd-header">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <span class="vehicle-plate-badge">{{ $vehicle->no_pol }}</span>
                <div>
                    <h2 class="text-xl font-semibold text-white">
                        {{ $vehicle->merk }} {{ $vehicle->tipe ?? '' }}
                    </h2>
                    <p class="text-sm text-gray-400">
                        Pemilik:
                        @if ($customer)
                            <a href="{{ route('customers.show', $customer->id) }}" class="text-blue-400 hover:underline font-medium">
                                {{ $customer->name }}
                            </a>
                        @else
                            <span class="text-gray-300">-</span>
                        @endif
                        @if ($activeVisits > 0)
                            <span class="vd-pill ml-2 bg-blue-600 text-white">
                                {{ $activeVisits }} WO Aktif
                            </span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="vd-header-actions">
                <div class="vehicle-search-wrap">
                    <svg class="vehicle-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                    </svg>
                    <input type="text" id="vehicle-quick-search" class="vehicle-search-input"
                        placeholder="Cari plat nomor / pemilik..." autocomplete="off">
                    <div id="vehicle-search-results" class="vehicle-search-results"></div>
                </div>

                <a href="{{ route('job-orders.create') }}"
                    class="text-white bg-green-600 hover:bg-green-700 px-3 py-2 rounded-lg text-sm font-medium text-center whitespace-nowrap">
                    + Buat WO
                </a>
                <a href="{{ route('estimation.create') }}"
                    class="text-white bg-purple-600 hover:bg-purple-700 px-3 py-2 rounded-lg text-sm font-medium text-center whitespace-nowrap">
                    + Estimasi
                </a>
                <a href="{{ route('vehicles.edit', $vehicle->id) }}"
                    class="text-white bg-blue-600 hover:bg-blue-700 px-3 py-2 rounded-lg text-sm font-medium text-center whitespace-nowrap">
                    Edit
                </a>
                <a href="{{ route('vehicles.index') }}"
                    class="text-gray-200 bg-gray-700 hover:bg-gray-600 px-3 py-2 rounded-lg text-sm font-medium text-center border border-gray-600 whitespace-nowrap">
                    Kembali
                </a>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <!-- KPI Summary Cards -->
            <div class="vd-kpi-grid">
                <div class="vd-kpi-card">
                    <p class="text-xs uppercase font-semibold text-gray-400">KM Terakhir</p>
                    <p class="text-2xl font-bold text-white mt-1">
                        {{ $latestKm !== null ? number_format($latestKm, 0, ',', '.') . ' km' : '-' }}
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                        @if ($latestKmDate)
                            {{ $latestKmDate->format('d M Y') }}
                            @if ($kmDelta !== null)
                                <span class="text-blue-400 ml-1">(+{{ number_format($kmDelta, 0, ',', '.') }} km)</span>
                            @endif
                        @else
                            Belum ada data KM
                        @endif
                    </p>
                </div>

                <div class="vd-kpi-card">
                    <p class="text-xs uppercase font-semibold text-gray-400">Total Kunjungan</p>
                    <p class="text-2xl font-bold text-white mt-1">{{ $completedVisits }} <span class="text-sm vd-font-normal text-gray-400">selesai</span></p>
                    <p class="text-xs mt-1">
                        @if ($activeVisits > 0)
                            <span class="text-blue-400 font-medium">{{ $activeVisits }} WO sedang aktif</span>
                        @else
                            <span class="text-gray-400">Total {{ $workOrders->count() }} WO tercatat</span>
                        @endif
                    </p>
                </div>

                <div class="vd-kpi-card">
                    <p class="text-xs uppercase font-semibold text-gray-400">Total Belanja Servis</p>
                    <p class="text-2xl font-bold text-green-400 mt-1">Rp {{ number_format($totalSpending, 0, ',', '.') }}</p>
                    <p class="text-xs text-gray-400 mt-1">Dari {{ $invoices->count() }} invoice servis</p>
                </div>

                <div class="vd-kpi-card">
                    <p class="text-xs uppercase font-semibold text-gray-400">Sisa Tagihan / Piutang</p>
                    <p class="text-2xl font-bold mt-1 {{ $outstandingAmount > 0 ? 'vd-text-amber' : 'vd-text-green' }}">
                        Rp {{ number_format($outstandingAmount, 0, ',', '.') }}
                    </p>
                    <p class="text-xs mt-1">
                        @if ($outstandingAmount > 0)
                            <span class="vd-text-amber font-medium">{{ $unpaidInvoiceCount }} invoice belum lunas</span>
                        @else
                            <span class="vd-text-green font-medium">Lunas</span>
                        @endif
                    </p>
                </div>

                <div class="vd-kpi-card">
                    <p class="text-xs uppercase font-semibold text-gray-400">Servis Terakhir</p>
                    <p class="text-xl font-bold text-white mt-1">
                        {{ $lastServiceWo && $lastServiceWo->service_at ? $lastServiceWo->service_at->format('d M Y') : '-' }}
                    </p>
                    <p class="text-xs mt-1">
                        @if ($daysSinceLastService !== null)
                            <span class="{{ $daysSinceLastService > 180 ? 'vd-text-amber font-medium' : 'vd-text-muted' }}">
                                {{ $daysSinceLastService === 0 ? 'Hari ini' : $daysSinceLastService . ' hari lalu' }}
                                @if ($daysSinceLastService > 180)
                                    • Perlu Follow-Up
                                @endif
                            </span>
                        @else
                            <span class="vd-text-muted">Belum pernah servis</span>
                        @endif
                    </p>
                </div>
            </div>

            <!-- Profile, Odometer Chart & Cost Composition -->
            <div class="vd-insights-grid">
                <!-- Profil Kendaraan & Pemilik -->
                <div class="vd-card">
                    <div class="vd-card-header">
                        <h3 class="vd-card-title">Profil Kendaraan &amp; Pemilik</h3>
                    </div>
                    <div class="vd-card-body">
                        <div class="vd-spec-grid">
                            <div>
                                <p class="vd-spec-label">Merk</p>
                                <p class="vd-spec-value">{{ $vehicle->merk }}</p>
                            </div>
                            <div>
                                <p class="vd-spec-label">Tipe</p>
                                <p class="vd-spec-value">{{ $vehicle->tipe ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="vd-spec-label">No. Polisi</p>
                                <p class="vd-spec-value vd-text-amber">{{ $vehicle->no_pol }}</p>
                            </div>
                            <div>
                                <p class="vd-spec-label">Telepon</p>
                                <p class="vd-spec-value">{{ $customer?->phone ?? '-' }}</p>
                            </div>
                            <div class="vd-spec-full">
                                <p class="vd-spec-label">Nama Pemilik</p>
                                @if ($customer)
                                    <a href="{{ route('customers.show', $customer->id) }}" class="vd-spec-value vd-text-blue hover:underline">
                                        {{ $customer->name }}
                                    </a>
                                @else
                                    <p class="vd-spec-value">-</p>
                                @endif
                            </div>
                            <div class="vd-spec-full">
                                <p class="vd-spec-label">Email</p>
                                <p class="vd-spec-value">{{ $customer?->email ?? '-' }}</p>
                            </div>
                            <div class="vd-spec-full">
                                <p class="vd-spec-label">Alamat</p>
                                <p class="vd-spec-value">{{ $customer?->address ?? '-' }}</p>
                            </div>
                        </div>

                        @if ($ownershipHistory->count() > 1)
                            <div class="vd-divider-top">
                                <p class="text-xs font-semibold uppercase vd-text-muted mb-2">Riwayat Pemilik ({{ $ownershipHistory->count() }})</p>
                                <ul class="vd-owner-list">
                                    @foreach ($ownershipHistory as $own)
                                        <li class="flex justify-between items-center text-gray-300">
                                            <span>
                                                {{ $own->customer?->name ?? 'Pemilik terhapus' }}
                                                @if ($own->trashed())
                                                    <span class="vd-text-muted">(Sebelumnya)</span>
                                                @else
                                                    <span class="vd-text-green">(Aktif)</span>
                                                @endif
                                            </span>
                                            <span class="vd-text-muted">{{ $own->created_at ? $own->created_at->format('d M Y') : '-' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Komposisi Biaya Servis -->
                <div class="vd-card">
                    <div class="vd-card-header">
                        <h3 class="vd-card-title">Komposisi Biaya Servis</h3>
                    </div>
                    <div class="vd-card-body">
                        <div class="vd-progress-track">
                            <div style="width: {{ $sparepartPct }}%; background-color: #3b82f6;"></div>
                            <div style="width: {{ $servicePct }}%; background-color: #10b981;"></div>
                        </div>

                        <div class="vd-cost-box">
                            <span class="flex items-center gap-2 text-gray-300">
                                <span class="vd-cost-dot" style="background-color: #3b82f6;"></span>
                                Sparepart
                            </span>
                            <span class="vd-cost-amount">
                                Rp {{ number_format($totalSparepartCost, 0, ',', '.') }}
                                <span class="vd-cost-pct">({{ $sparepartPct }}%)</span>
                            </span>
                        </div>

                        <div class="vd-cost-box">
                            <span class="flex items-center gap-2 text-gray-300">
                                <span class="vd-cost-dot" style="background-color: #10b981;"></span>
                                Jasa &amp; Sublet
                            </span>
                            <span class="vd-cost-amount">
                                Rp {{ number_format($totalServiceCost, 0, ',', '.') }}
                                <span class="vd-cost-pct">({{ $servicePct }}%)</span>
                            </span>
                        </div>

                        <div class="vd-card-footer">
                            <div class="vd-total-row">
                                <span class="text-gray-300 font-medium">Total Nilai Pekerjaan</span>
                                <span class="vd-text-blue font-bold">Rp {{ number_format($totalComposition, 0, ',', '.') }}</span>
                            </div>
                            <p class="vd-card-note">
                                Dihitung dari seluruh Work Order non-batal (tidak termasuk estimasi).
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs Riwayat Lengkap -->
            <div class="vd-card">
                <div class="vd-tabs" role="tablist" aria-label="Riwayat Kendaraan">
                    <button type="button" role="tab" class="vd-tab-btn is-active" data-vd-tab="work-orders" aria-selected="true">
                        <span>Work Order</span>
                        <span class="vd-tab-badge">{{ $workOrders->count() }}</span>
                    </button>
                    <button type="button" role="tab" class="vd-tab-btn" data-vd-tab="parts-services" aria-selected="false">
                        <span>Sparepart &amp; Jasa</span>
                        <span class="vd-tab-badge">{{ $partServiceHistory->count() }}</span>
                    </button>
                    <button type="button" role="tab" class="vd-tab-btn" data-vd-tab="complaints" aria-selected="false">
                        <span>Keluhan &amp; Pekerjaan</span>
                        <span class="vd-tab-badge">{{ $complaintsHistory->count() }}</span>
                    </button>
                    <button type="button" role="tab" class="vd-tab-btn" data-vd-tab="invoices" aria-selected="false">
                        <span>Invoice &amp; Pembayaran</span>
                        <span class="vd-tab-badge">{{ $invoices->count() }}</span>
                    </button>
                    <button type="button" role="tab" class="vd-tab-btn" data-vd-tab="engagement" aria-selected="false">
                        <span>Estimasi, Appointment &amp; Follow-Up</span>
                        <span class="vd-tab-badge">{{ $engagementCount }}</span>
                    </button>
                </div>

                <!-- Tab 1: Work Orders -->
                <div id="vd-panel-work-orders" class="vd-tab-panel is-active">
                    @if ($workOrders->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="vd-table min-w-full divide-y divide-gray-600 text-sm">
                                <thead class="bg-gray-600 text-gray-300 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left">No. WO</th>
                                        <th class="px-4 py-3 text-left">Tanggal</th>
                                        <th class="px-4 py-3 text-right">KM</th>
                                        <th class="px-4 py-3 text-left">Status WO</th>
                                        <th class="px-4 py-3 text-left">Status Invoice</th>
                                        <th class="px-4 py-3 text-right">Total</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-600 text-gray-200">
                                    @foreach ($workOrders as $wo)
                                        @php
                                            $woActions = [
                                                [
                                                    'type' => 'link',
                                                    'label' => 'Detail WO',
                                                    'href' => route('job-orders.show', $wo->id),
                                                    'color' => 'blue',
                                                    'icon' => 'eye',
                                                ],
                                            ];
                                            if ($wo->invoice) {
                                                $woActions[] = [
                                                    'type' => 'link',
                                                    'label' => 'Detail Invoice',
                                                    'href' => route('invoices.show', $wo->invoice->id),
                                                    'color' => 'green',
                                                    'icon' => 'cash',
                                                ];
                                            }
                                        @endphp
                                        <tr class="">
                                            <td class="px-4 py-3 font-medium text-white whitespace-nowrap">{{ $wo->unique_id }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $wo->service_at ? $wo->service_at->format('d M Y H:i') : '-' }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                {{ (float) $wo->km > 0 ? number_format((float) $wo->km, 0, ',', '.') . ' km' : '-' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="vd-pill {{ $woStatusColors[$wo->status] ?? 'bg-gray-600 text-gray-200' }}">
                                                    {{ ucfirst($wo->status) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if ($wo->invoice)
                                                    <span class="vd-pill {{ $invoiceStatusColors[$wo->invoice->status] ?? 'bg-gray-600 text-white' }}">
                                                        {{ ucfirst($wo->invoice->status) }}
                                                    </span>
                                                @elseif ($wo->status === 'completed')
                                                    <span class="vd-pill bg-gray-600 text-gray-200">
                                                        Belum Invoice
                                                    </span>
                                                @else
                                                    <span class="text-gray-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-white">
                                                Rp {{ number_format((float) $wo->total, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                {!! \App\Support\ActionDropdown::render($woActions) !!}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="vd-empty">
                            Belum ada riwayat Work Order untuk kendaraan ini.
                        </div>
                    @endif
                </div>

                <!-- Tab 2: Sparepart & Jasa -->
                <div id="vd-panel-parts-services" class="vd-tab-panel">
                    <div class="flex flex-col sm:flex-row gap-3 mb-4">
                        <input type="text" id="part-history-search"
                            class="flex-1 bg-gray-800 border border-gray-600 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:border-blue-500"
                            placeholder="Cari sparepart / jasa (contoh: oli, kampas, busi)...">
                        <select id="part-history-category"
                            class="bg-gray-800 border border-gray-600 text-white rounded-md px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                            <option value="">Semua Kategori</option>
                            <option value="Sparepart">Sparepart</option>
                            <option value="Jasa">Jasa</option>
                        </select>
                    </div>

                    @if ($partServiceHistory->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="vd-table min-w-full divide-y divide-gray-600 text-sm" id="part-history-table">
                                <thead class="bg-gray-600 text-gray-300 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Tanggal</th>
                                        <th class="px-4 py-3 text-right">KM</th>
                                        <th class="px-4 py-3 text-left">Kategori</th>
                                        <th class="px-4 py-3 text-left">Nama Part / Jasa</th>
                                        <th class="px-4 py-3 text-left">Grade</th>
                                        <th class="px-4 py-3 text-right">Qty</th>
                                        <th class="px-4 py-3 text-right">Total</th>
                                        <th class="px-4 py-3 text-left">No. WO</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-600 text-gray-200">
                                    @foreach ($partServiceHistory as $entry)
                                        <tr class="part-history-row"
                                            data-category="{{ $entry['category'] }}"
                                            data-search="{{ strtolower($entry['name'] . ' ' . $entry['wo_unique_id'] . ' ' . $entry['grade']) }}">
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $entry['date'] ? $entry['date']->format('d M Y') : '-' }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                {{ (float) $entry['km'] > 0 ? number_format((float) $entry['km'], 0, ',', '.') . ' km' : '-' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="vd-pill {{ $entry['category'] === 'Sparepart' ? 'bg-blue-600 text-white' : 'bg-green-600 text-white' }}">
                                                    {{ $entry['category'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 font-medium text-white">{{ $entry['name'] }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $entry['grade'] }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ $fmtQty($entry['quantity']) }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format((float) $entry['total'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <a href="{{ route('job-orders.show', $entry['wo_id']) }}" class="text-blue-400 hover:underline">
                                                    {{ $entry['wo_unique_id'] }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div id="part-history-empty" class="hidden text-center py-6 text-gray-400 text-sm">
                                Tidak ada riwayat sparepart / jasa yang cocok dengan pencarian.
                            </div>
                        </div>
                    @else
                        <div class="vd-empty">
                            Belum ada riwayat sparepart atau jasa untuk kendaraan ini.
                        </div>
                    @endif
                </div>

                <!-- Tab 3: Keluhan & Pekerjaan -->
                <div id="vd-panel-complaints" class="vd-tab-panel">
                    @if ($complaintsHistory->count() > 0)
                        <div class="space-y-4">
                            @foreach ($complaintsHistory as $wo)
                                <div class="bg-gray-800 border border-gray-600 rounded-lg p-4">
                                    <div class="flex flex-wrap justify-between items-center gap-2 border-b border-gray-700 pb-2 mb-3">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('job-orders.show', $wo->id) }}" class="text-blue-400 hover:underline font-semibold">
                                                {{ $wo->unique_id }}
                                            </a>
                                            <span class="vd-pill {{ $woStatusColors[$wo->status] ?? 'bg-gray-600 text-gray-200' }}">
                                                {{ ucfirst($wo->status) }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            {{ $wo->service_at ? $wo->service_at->format('d M Y H:i') : '-' }}
                                            @if ((float) $wo->km > 0)
                                                • {{ number_format((float) $wo->km, 0, ',', '.') }} km
                                            @endif
                                        </div>
                                    </div>

                                    @if ($wo->breakdowns->isNotEmpty())
                                        <div class="mb-2">
                                            <p class="text-xs uppercase font-semibold text-gray-400 mb-1">Keluhan / Pekerjaan:</p>
                                            <ul class="vd-list text-sm text-gray-200">
                                                @foreach ($wo->breakdowns as $bd)
                                                    <li>{{ $bd->name }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @if (filled($wo->notes))
                                        <div class="mt-2">
                                            <p class="text-xs uppercase font-semibold text-gray-400 mb-1">Catatan:</p>
                                            <p class="text-sm text-gray-300">{{ $wo->notes }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="vd-empty">
                            Belum ada catatan keluhan atau rincian pekerjaan.
                        </div>
                    @endif
                </div>

                <!-- Tab 4: Invoice & Pembayaran -->
                <div id="vd-panel-invoices" class="vd-tab-panel">
                    @if ($invoices->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="vd-table min-w-full divide-y divide-gray-600 text-sm">
                                <thead class="bg-gray-600 text-gray-300 uppercase text-xs">
                                    <tr>
                                        <th class="px-4 py-3 text-left">No. Invoice</th>
                                        <th class="px-4 py-3 text-left">Tanggal</th>
                                        <th class="px-4 py-3 text-left">Tipe Bayar</th>
                                        <th class="px-4 py-3 text-right">Total</th>
                                        <th class="px-4 py-3 text-right">Terbayar</th>
                                        <th class="px-4 py-3 text-right">Sisa</th>
                                        <th class="px-4 py-3 text-left">Status</th>
                                        <th class="px-4 py-3 text-left">Riwayat Cash IN</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-600 text-gray-200">
                                    @foreach ($invoices as $inv)
                                        @php
                                            $invActions = [
                                                [
                                                    'type' => 'link',
                                                    'label' => 'Detail',
                                                    'href' => route('invoices.show', $inv->id),
                                                    'color' => 'blue',
                                                    'icon' => 'eye',
                                                ],
                                            ];
                                            if ($inv->status !== 'paid' && Route::has('cash-transactions.create')) {
                                                $invActions[] = [
                                                    'type' => 'link',
                                                    'label' => 'Catat Cash IN',
                                                    'href' => route('cash-transactions.create', ['type' => 'in', 'invoice_id' => $inv->id]),
                                                    'color' => 'green',
                                                    'icon' => 'cash',
                                                ];
                                            }
                                            $invActions[] = [
                                                'type' => 'link',
                                                'label' => 'Cetak',
                                                'href' => route('invoices.print', $inv->id),
                                                'target' => '_blank',
                                                'color' => 'gray',
                                                'icon' => 'print',
                                            ];
                                        @endphp
                                        <tr class="vd-align-top">
                                            <td class="px-4 py-3 font-medium text-white whitespace-nowrap">{{ $inv->unique_id }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $inv->date ? $inv->date->format('d M Y') : '-' }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ $paymentTypeLabels[$inv->payment_type] ?? 'Cash' }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap font-medium text-white">Rp {{ number_format((float) $inv->total, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap text-green-400">Rp {{ number_format((float) $inv->paid_amount, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap {{ $inv->remaining_amount > 0 ? 'vd-text-amber' : 'text-gray-300' }}">
                                                Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="vd-pill {{ $invoiceStatusColors[$inv->status] ?? 'bg-gray-600 text-white' }}">
                                                    {{ ucfirst($inv->status) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                @if ($inv->cashTransactions->count() > 0)
                                                    <ul class="space-y-1 text-xs">
                                                        @foreach ($inv->cashTransactions as $tx)
                                                            <li class="whitespace-nowrap">
                                                                <span class="text-white font-medium">{{ $tx->transaction_number }}</span>
                                                                <span class="text-gray-400">({{ $tx->transaction_date ? $tx->transaction_date->format('d M Y') : '-' }}, {{ strtoupper(str_replace('_', ' ', $tx->payment_method)) }})</span>
                                                                <span class="text-green-400 font-semibold">Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <span class="text-xs text-gray-400">Belum ada pembayaran</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                {!! \App\Support\ActionDropdown::render($invActions) !!}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="vd-empty">
                            Belum ada invoice servis untuk kendaraan ini.
                        </div>
                    @endif
                </div>

                <!-- Tab 5: Estimasi, Appointment & Follow-Up -->
                <div id="vd-panel-engagement" class="vd-tab-panel space-y-6">
                    <!-- Estimasi -->
                    <div>
                        <h4 class="text-sm uppercase font-semibold text-gray-300 mb-3">Estimasi ({{ $estimations->count() }})</h4>
                        @if ($estimations->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="vd-table min-w-full divide-y divide-gray-600 text-sm">
                                    <thead class="bg-gray-600 text-gray-300 uppercase text-xs">
                                        <tr>
                                            <th class="px-4 py-2 text-left">No. Estimasi</th>
                                            <th class="px-4 py-2 text-left">Tanggal</th>
                                            <th class="px-4 py-2 text-right">KM</th>
                                            <th class="px-4 py-2 text-right">Total</th>
                                            <th class="px-4 py-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-600 text-gray-200">
                                        @foreach ($estimations as $est)
                                            <tr class="">
                                                <td class="px-4 py-2 font-medium text-white whitespace-nowrap">{{ $est->unique_id }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap">{{ $est->service_at ? $est->service_at->format('d M Y H:i') : '-' }}</td>
                                                <td class="px-4 py-2 text-right whitespace-nowrap">{{ (float) $est->km > 0 ? number_format((float) $est->km, 0, ',', '.') . ' km' : '-' }}</td>
                                                <td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format((float) $est->total, 0, ',', '.') }}</td>
                                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                                    <a href="{{ route('estimation.show', $est->id) }}" class="text-blue-400 hover:underline">Detail</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-sm text-gray-400">Belum ada estimasi untuk kendaraan ini.</p>
                        @endif
                    </div>

                    <!-- Appointment -->
                    <div class="pt-4 border-t border-gray-600">
                        <h4 class="text-sm uppercase font-semibold text-gray-300 mb-3">Appointment ({{ $appointments->count() }})</h4>
                        @if ($appointments->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="vd-table min-w-full divide-y divide-gray-600 text-sm">
                                    <thead class="bg-gray-600 text-gray-300 uppercase text-xs">
                                        <tr>
                                            <th class="px-4 py-2 text-left">Tanggal &amp; Jam</th>
                                            <th class="px-4 py-2 text-left">Permintaan Servis</th>
                                            <th class="px-4 py-2 text-left">Status</th>
                                            <th class="px-4 py-2 text-left">Catatan</th>
                                            <th class="px-4 py-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-600 text-gray-200">
                                        @foreach ($appointments as $appt)
                                            <tr class="">
                                                <td class="px-4 py-2 whitespace-nowrap">{{ $appt->date }} {{ $appt->time }}</td>
                                                <td class="px-4 py-2 text-white">{{ $appt->service_request }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap">
                                                    <span class="vd-pill bg-gray-600 text-gray-200">
                                                        {{ ucfirst($appt->status ?? '-') }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 text-gray-300">{{ $appt->notes ?? '-' }}</td>
                                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                                    <a href="{{ route('appointments.show', $appt->id) }}" class="text-blue-400 hover:underline">Detail</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-sm text-gray-400">Belum ada appointment untuk kendaraan ini.</p>
                        @endif
                    </div>

                    <!-- Follow-Up -->
                    <div class="pt-4 border-t border-gray-600">
                        <h4 class="text-sm uppercase font-semibold text-gray-300 mb-3">Follow-Up ({{ $followUps->count() }})</h4>
                        @if ($followUps->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="vd-table min-w-full divide-y divide-gray-600 text-sm">
                                    <thead class="bg-gray-600 text-gray-300 uppercase text-xs">
                                        <tr>
                                            <th class="px-4 py-2 text-left">Tgl Servis Terakhir</th>
                                            <th class="px-4 py-2 text-left">Tgl Kontak</th>
                                            <th class="px-4 py-2 text-left">Metode</th>
                                            <th class="px-4 py-2 text-left">Respons</th>
                                            <th class="px-4 py-2 text-left">Catatan</th>
                                            <th class="px-4 py-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-600 text-gray-200">
                                        @foreach ($followUps as $fu)
                                            <tr class="">
                                                <td class="px-4 py-2 whitespace-nowrap">{{ $fu->last_service_date ? $fu->last_service_date->format('d M Y') : '-' }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap">{{ $fu->contact_date ? $fu->contact_date->format('d M Y') : '-' }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap">{{ ucfirst($fu->contact_method ?? '-') }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap">
                                                    <span class="vd-pill bg-gray-600 text-gray-200">
                                                        {{ ucfirst(str_replace('_', ' ', $fu->response_status ?? '-')) }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 text-gray-300">{{ $fu->notes ?? '-' }}</td>
                                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                                    <a href="{{ route('follow-ups.edit', $fu->id) }}" class="vd-text-amber hover:underline">Edit</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-sm text-gray-400">Belum ada riwayat follow-up untuk kendaraan ini.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Tab switcher
            document.querySelectorAll('.vd-tab-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const target = btn.dataset.vdTab;
                    document.querySelectorAll('.vd-tab-btn').forEach(function(b) {
                        b.classList.remove('is-active');
                        b.setAttribute('aria-selected', 'false');
                    });
                    document.querySelectorAll('.vd-tab-panel').forEach(function(panel) {
                        panel.classList.remove('is-active');
                    });
                    btn.classList.add('is-active');
                    btn.setAttribute('aria-selected', 'true');
                    const activePanel = document.getElementById('vd-panel-' + target);
                    if (activePanel) activePanel.classList.add('is-active');
                });
            });

            // 2. Live filter for Sparepart & Jasa tab
            const partSearch = document.getElementById('part-history-search');
            const partCategory = document.getElementById('part-history-category');
            const partEmpty = document.getElementById('part-history-empty');

            function filterPartHistory() {
                const q = (partSearch?.value || '').trim().toLowerCase();
                const cat = partCategory?.value || '';
                let visible = 0;

                document.querySelectorAll('.part-history-row').forEach(function(row) {
                    const matchesText = !q || (row.dataset.search || '').includes(q);
                    const matchesCat = !cat || row.dataset.category === cat;
                    if (matchesText && matchesCat) {
                        row.style.display = '';
                        visible++;
                    } else {
                        row.style.display = 'none';
                    }
                });

                if (partEmpty) {
                    partEmpty.classList.toggle('hidden', visible > 0);
                }
            }

            if (partSearch) partSearch.addEventListener('input', filterPartHistory);
            if (partCategory) partCategory.addEventListener('change', filterPartHistory);

            // 3. Debounced Quick Vehicle Search
            const searchInput = document.getElementById('vehicle-quick-search');
            const searchResults = document.getElementById('vehicle-search-results');
            let searchTimer = null;

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            if (searchInput && searchResults) {
                searchInput.addEventListener('input', function() {
                    const q = searchInput.value.trim();
                    clearTimeout(searchTimer);

                    if (q.length < 2) {
                        searchResults.innerHTML = '';
                        searchResults.classList.remove('is-open');
                        return;
                    }

                    searchTimer = setTimeout(function() {
                        fetch(`{{ route('vehicles.search') }}?q=${encodeURIComponent(q)}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        })
                            .then(function(res) { return res.json(); })
                            .then(function(items) {
                                if (!Array.isArray(items) || items.length === 0) {
                                    searchResults.innerHTML = '<div class="px-3 py-2 text-xs text-gray-400">Kendaraan tidak ditemukan.</div>';
                                    searchResults.classList.add('is-open');
                                    return;
                                }
                                searchResults.innerHTML = items.map(function(v) {
                                    return `<a href="${escapeHtml(v.url)}" class="vehicle-search-item">
                                        <div>
                                            <div class="font-bold vd-text-amber">${escapeHtml(v.no_pol)}</div>
                                            <div class="text-xs text-gray-400">${escapeHtml(v.merk)} ${escapeHtml(v.tipe || '')}</div>
                                        </div>
                                        <div class="text-xs text-gray-300 text-right">${escapeHtml(v.customer_name)}</div>
                                    </a>`;
                                }).join('');
                                searchResults.classList.add('is-open');
                            })
                            .catch(function() {
                                searchResults.innerHTML = '<div class="px-3 py-2 text-xs text-red-400">Gagal mencari kendaraan.</div>';
                                searchResults.classList.add('is-open');
                            });
                    }, 250);
                });

                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.vehicle-search-wrap')) {
                        searchResults.classList.remove('is-open');
                    }
                });
            }
        });
    </script>
@endpush
