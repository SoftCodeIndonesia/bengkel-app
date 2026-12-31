@extends('layouts.dashboard')

@section('title', 'Dashboard')

@push('styles')
    <style>
        .db-shell {
            background-color: #1f2937;
            border: 1px solid #374151;
            overflow: hidden;
        }

        .db-header {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #4b5563;
        }

        @media (min-width: 768px) {
            .db-header {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }

        .db-header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
        }

        .db-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 0.875rem;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #ffffff;
            text-decoration: none;
            white-space: nowrap;
            border: 0;
            cursor: pointer;
            transition: opacity 0.15s ease;
        }

        .db-btn:hover { opacity: 0.9; }
        .db-btn-blue { background-color: #2563eb; }
        .db-btn-green { background-color: #16a34a; }
        .db-btn-gray { background-color: #4b5563; color: #e5e7eb; }
        .db-btn-sm { padding: 0.25rem 0.6rem; font-size: 0.75rem; }

        .db-body {
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .db-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .db-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1280px) {
            .db-kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .db-kpi-card {
            background-color: #374151;
            border: 1px solid #4b5563;
            border-radius: 0.75rem;
            padding: 1rem 1.125rem;
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }

        .db-kpi-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .db-kpi-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #9ca3af;
            margin: 0;
        }

        .db-kpi-value {
            font-size: 1.375rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0.2rem 0 0;
            line-height: 1.25;
        }

        .db-kpi-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.625rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #ffffff;
        }

        .db-kpi-icon svg { width: 1.25rem; height: 1.25rem; }
        .db-bg-green { background-color: #16a34a; }
        .db-bg-red { background-color: #dc2626; }
        .db-bg-blue { background-color: #2563eb; }
        .db-bg-amber { background-color: #d97706; }
        .db-bg-purple { background-color: #7c3aed; }
        .db-bg-teal { background-color: #0d9488; }

        .db-kpi-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.75rem;
            color: #d1d5db;
            padding-top: 0.5rem;
            border-top: 1px solid #4b5563;
            margin-top: 0.25rem;
        }

        .db-link {
            color: #60a5fa;
            text-decoration: none;
            font-weight: 500;
        }

        .db-link:hover { text-decoration: underline; }

        .db-section-title {
            font-size: 0.875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #d1d5db;
            margin: 0 0 0.75rem;
        }

        .db-action-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
        }

        @media (min-width: 640px) {
            .db-action-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .db-action-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        .db-action-tile {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
            padding: 0.875rem 1rem;
            border-radius: 0.625rem;
            background-color: #374151;
            border: 1px solid #4b5563;
            border-left-width: 4px;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }

        .db-action-tile:hover { background-color: #414d5e; }
        .db-action-alert { border-left-color: #f59e0b; }
        .db-action-danger { border-left-color: #ef4444; }
        .db-action-ok { border-left-color: #22c55e; }

        .db-action-count {
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .db-action-label {
            font-size: 0.75rem;
            color: #d1d5db;
            line-height: 1.3;
        }

        .db-two-col {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1.25rem;
            align-items: start;
        }

        @media (min-width: 1024px) {
            .db-two-col {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .db-card {
            background-color: #374151;
            border: 1px solid #4b5563;
            border-radius: 0.75rem;
            overflow: hidden;
        }

        .db-card-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.875rem 1.125rem;
            border-bottom: 1px solid #4b5563;
        }

        .db-card-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: #ffffff;
            margin: 0;
        }

        .db-card-subtitle {
            font-size: 0.75rem;
            color: #9ca3af;
            margin: 0.15rem 0 0;
        }

        .db-table-wrap {
            overflow-x: auto;
        }

        .db-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8125rem;
            text-align: left;
            color: #e5e7eb;
        }

        .db-table thead {
            background-color: #4b5563;
            color: #d1d5db;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .db-table th,
        .db-table td {
            padding: 0.65rem 0.875rem;
            border-bottom: 1px solid #4b5563;
            vertical-align: middle;
        }

        .db-table tbody tr:last-child td { border-bottom: 0; }
        .db-table tbody tr:hover { background-color: rgba(75, 85, 99, 0.35); }
        .db-right { text-align: right; }
        .db-nowrap { white-space: nowrap; }

        .db-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.15rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .db-pill-red { background-color: #dc2626; color: #ffffff; }
        .db-pill-amber { background-color: #f59e0b; color: #111827; }
        .db-pill-green { background-color: #16a34a; color: #ffffff; }
        .db-pill-blue { background-color: #2563eb; color: #ffffff; }
        .db-pill-gray { background-color: #4b5563; color: #e5e7eb; }

        .db-text-green { color: #4ade80; }
        .db-text-red { color: #f87171; }
        .db-text-amber { color: #fbbf24; }
        .db-text-blue { color: #60a5fa; }
        .db-text-muted { color: #9ca3af; font-size: 0.75rem; }

        .db-empty {
            padding: 1.5rem 1rem;
            text-align: center;
            font-size: 0.8125rem;
            color: #9ca3af;
        }
    </style>
@endpush

@section('content')
    @php
        $fmtQty = fn ($val) => rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.') ?: '0';
        $dueBadge = function ($dueDate) use ($today) {
            if (!$dueDate) return ['label' => '-', 'class' => 'db-pill-gray'];
            $diff = (int) $today->diffInDays($dueDate->copy()->startOfDay(), false);
            if ($diff < 0) return ['label' => 'Overdue ' . abs($diff) . 'h', 'class' => 'db-pill-red'];
            if ($diff === 0) return ['label' => 'Hari Ini', 'class' => 'db-pill-amber'];
            return ['label' => 'H-' . $diff, 'class' => 'db-pill-blue'];
        };
    @endphp

    <div class="db-shell">
        <div class="db-header">
            <div>
                <h2 class="text-xl font-semibold text-white">Dashboard</h2>
                <p class="db-text-muted">{{ $today->translatedFormat('l, d F Y') }}</p>
            </div>
            <div class="db-header-actions">
                <a href="{{ route('job-orders.create') }}" class="db-btn db-btn-blue">+ Buat WO</a>
                @can('manage finance')
                    @if (Route::has('cash-transactions.create'))
                        <a href="{{ route('cash-transactions.create') }}" class="db-btn db-btn-green">+ Cash IN / OUT</a>
                    @endif
                @endcan
            </div>
        </div>

        <div class="db-body">
            <!-- Blok 1: KPI Cards -->
            <div class="db-kpi-grid">
                @canany(['manage finance', 'view reports'])
                    <div class="db-kpi-card">
                        <div class="db-kpi-top">
                            <div>
                                <p class="db-kpi-label">Cash IN (Hari Ini)</p>
                                <h3 class="db-kpi-value db-text-green">Rp {{ number_format($todayCashIn, 0, ',', '.') }}</h3>
                            </div>
                            <span class="db-kpi-icon db-bg-green">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m0 0l-5-5m5 5l5-5" />
                                </svg>
                            </span>
                        </div>
                        <div class="db-kpi-meta">
                            <span>Bulan ini: <strong class="text-white">Rp {{ number_format($monthCashIn, 0, ',', '.') }}</strong></span>
                            @if (Route::has('cash-transactions.index'))
                                <a href="{{ route('cash-transactions.index', ['type' => 'in']) }}" class="db-link">Detail</a>
                            @endif
                        </div>
                    </div>

                    <div class="db-kpi-card">
                        <div class="db-kpi-top">
                            <div>
                                <p class="db-kpi-label">Cash OUT (Hari Ini)</p>
                                <h3 class="db-kpi-value db-text-red">Rp {{ number_format($todayCashOut, 0, ',', '.') }}</h3>
                            </div>
                            <span class="db-kpi-icon db-bg-red">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20V4m0 0l-5 5m5-5l5 5" />
                                </svg>
                            </span>
                        </div>
                        <div class="db-kpi-meta">
                            <span>Bulan ini: <strong class="text-white">Rp {{ number_format($monthCashOut, 0, ',', '.') }}</strong></span>
                            @if (Route::has('cash-transactions.index'))
                                <a href="{{ route('cash-transactions.index', ['type' => 'out']) }}" class="db-link">Detail</a>
                            @endif
                        </div>
                    </div>

                    <div class="db-kpi-card">
                        <div class="db-kpi-top">
                            <div>
                                <p class="db-kpi-label">Net Cash Flow (Bulan Ini)</p>
                                <h3 class="db-kpi-value {{ $monthNetCashFlow >= 0 ? 'db-text-green' : 'db-text-red' }}">
                                    Rp {{ number_format($monthNetCashFlow, 0, ',', '.') }}
                                </h3>
                            </div>
                            <span class="db-kpi-icon db-bg-teal">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 17l6-6 4 4 8-8" />
                                </svg>
                            </span>
                        </div>
                        <div class="db-kpi-meta">
                            <span>Cash IN dikurangi Cash OUT</span>
                            @if (Route::has('reports.profit-loss'))
                                <a href="{{ route('reports.profit-loss') }}" class="db-link">Laporan</a>
                            @endif
                        </div>
                    </div>
                @endcanany

                <div class="db-kpi-card">
                    <div class="db-kpi-top">
                        <div>
                            <p class="db-kpi-label">WO Aktif di Bengkel</p>
                            <h3 class="db-kpi-value">{{ $activeWoCount }}</h3>
                        </div>
                        <span class="db-kpi-icon db-bg-blue">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
                            </svg>
                        </span>
                    </div>
                    <div class="db-kpi-meta">
                        <span>Masuk hari ini: <strong class="text-white">{{ $todayJobOrders }}</strong></span>
                        <a href="{{ route('job-orders.index') }}" class="db-link">Lihat WO</a>
                    </div>
                </div>

                @canany(['manage invoices', 'manage finance', 'view reports'])
                    <div class="db-kpi-card">
                        <div class="db-kpi-top">
                            <div>
                                <p class="db-kpi-label">Total Piutang Pelanggan</p>
                                <h3 class="db-kpi-value {{ $totalReceivables > 0 ? 'db-text-amber' : 'db-text-green' }}">
                                    Rp {{ number_format($totalReceivables, 0, ',', '.') }}
                                </h3>
                            </div>
                            <span class="db-kpi-icon db-bg-amber">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 9v1" />
                                </svg>
                            </span>
                        </div>
                        <div class="db-kpi-meta">
                            <span>
                                {{ $openInvoicesCount }} invoice
                                @if ($overdueInvoicesCount > 0)
                                    <span class="db-pill db-pill-red">{{ $overdueInvoicesCount }} overdue</span>
                                @endif
                            </span>
                            <a href="{{ route('invoices.index') }}" class="db-link">Invoice</a>
                        </div>
                    </div>
                @endcanany

                @canany(['manage finance', 'view reports'])
                    <div class="db-kpi-card">
                        <div class="db-kpi-top">
                            <div>
                                <p class="db-kpi-label">Total Hutang Vendor</p>
                                <h3 class="db-kpi-value {{ $totalPayables > 0 ? 'db-text-red' : 'db-text-green' }}">
                                    Rp {{ number_format($totalPayables, 0, ',', '.') }}
                                </h3>
                            </div>
                            <span class="db-kpi-icon db-bg-purple">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                </svg>
                            </span>
                        </div>
                        <div class="db-kpi-meta">
                            <span>
                                {{ $openBillsCount }} tagihan
                                @if ($overdueBillsCount > 0)
                                    <span class="db-pill db-pill-red">{{ $overdueBillsCount }} overdue</span>
                                @endif
                            </span>
                            @if (Route::has('bills.index'))
                                <a href="{{ route('bills.index') }}" class="db-link">Tagihan</a>
                            @endif
                        </div>
                    </div>
                @endcanany
            </div>

            <!-- Blok 2: Perlu Tindakan -->
            <div>
                <h3 class="db-section-title">Perlu Tindakan</h3>
                <div class="db-action-grid">
                    <a href="{{ route('job-orders.index') }}"
                        class="db-action-tile {{ $woCompletedUnbilledCount > 0 ? 'db-action-alert' : 'db-action-ok' }}">
                        <span class="db-action-count {{ $woCompletedUnbilledCount > 0 ? 'db-text-amber' : 'db-text-green' }}">{{ $woCompletedUnbilledCount }}</span>
                        <span class="db-action-label">WO Selesai Belum Di-Invoice</span>
                    </a>

                    <a href="{{ Route::has('bills.create-from-sublets') ? route('bills.create-from-sublets') : route('job-orders.index') }}"
                        class="db-action-tile {{ $unbilledSubletsCount > 0 ? 'db-action-alert' : 'db-action-ok' }}">
                        <span class="db-action-count {{ $unbilledSubletsCount > 0 ? 'db-text-amber' : 'db-text-green' }}">{{ $unbilledSubletsCount }}</span>
                        <span class="db-action-label">Sublet Belum Masuk Bill</span>
                    </a>

                    <a href="{{ route('supplies.index') }}"
                        class="db-action-tile {{ $pendingSuppliesCount > 0 ? 'db-action-alert' : 'db-action-ok' }}">
                        <span class="db-action-count {{ $pendingSuppliesCount > 0 ? 'db-text-amber' : 'db-text-green' }}">{{ $pendingSuppliesCount }}</span>
                        <span class="db-action-label">Supply Sparepart Pending</span>
                    </a>

                    <a href="{{ route('purchases.index') }}"
                        class="db-action-tile {{ $orderedPurchasesCount > 0 ? 'db-action-alert' : 'db-action-ok' }}">
                        <span class="db-action-count {{ $orderedPurchasesCount > 0 ? 'db-text-amber' : 'db-text-green' }}">{{ $orderedPurchasesCount }}</span>
                        <span class="db-action-label">PO Menunggu Diterima</span>
                    </a>

                    <a href="{{ route('products.index') }}"
                        class="db-action-tile {{ $lowStockCount > 0 ? 'db-action-danger' : 'db-action-ok' }}">
                        <span class="db-action-count {{ $lowStockCount > 0 ? 'db-text-red' : 'db-text-green' }}">{{ $lowStockCount }}</span>
                        <span class="db-action-label">Stok Sparepart Kritis (&le; 5)</span>
                    </a>
                </div>
            </div>

            <!-- Blok 3: Reminder Jatuh Tempo Pembayaran -->
            <div class="db-two-col">
                <!-- Kiri: Invoice Pelanggan Jatuh Tempo -->
                <div class="db-card">
                    <div class="db-card-header">
                        <div>
                            <h3 class="db-card-title">
                                Invoice Pelanggan Jatuh Tempo
                                <span class="db-pill {{ $dueInvoices->count() > 0 ? 'db-pill-amber' : 'db-pill-gray' }}">{{ $dueInvoices->count() }}</span>
                            </h3>
                            <p class="db-card-subtitle">Overdue dan jatuh tempo 7 hari ke depan</p>
                        </div>
                        <a href="{{ route('invoices.index') }}" class="db-link text-sm">Semua invoice</a>
                    </div>
                    @if ($dueInvoices->count() > 0)
                        <div class="db-table-wrap">
                            <table class="db-table">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Jatuh Tempo</th>
                                        <th class="db-right">Sisa</th>
                                        <th class="db-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dueInvoices as $inv)
                                        @php $badge = $dueBadge($inv->due_date); @endphp
                                        <tr>
                                            <td>
                                                <a href="{{ route('invoices.show', $inv->id) }}" class="db-link">{{ $inv->unique_id }}</a>
                                                <div class="db-text-muted">{{ $inv->customer_name }}</div>
                                            </td>
                                            <td class="db-nowrap">
                                                <div>{{ $inv->due_date?->format('d M Y') }}</div>
                                                <span class="db-pill {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                            </td>
                                            <td class="db-right db-nowrap font-semibold">Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }}</td>
                                            <td class="db-right db-nowrap">
                                                @if (Route::has('cash-transactions.create'))
                                                    <a href="{{ route('cash-transactions.create', ['type' => 'in', 'invoice_id' => $inv->id]) }}" class="db-btn db-btn-green db-btn-sm">Bayar</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="db-empty">Tidak ada invoice jatuh tempo dalam 7 hari ke depan.</div>
                    @endif
                </div>

                <!-- Kanan: Tagihan Vendor Jatuh Tempo -->
                <div class="db-card">
                    <div class="db-card-header">
                        <div>
                            <h3 class="db-card-title">
                                Tagihan Vendor Jatuh Tempo
                                <span class="db-pill {{ $dueBills->count() > 0 ? 'db-pill-red' : 'db-pill-gray' }}">{{ $dueBills->count() }}</span>
                            </h3>
                            <p class="db-card-subtitle">Overdue dan jatuh tempo 7 hari ke depan</p>
                        </div>
                        @if (Route::has('bills.index'))
                            <a href="{{ route('bills.index') }}" class="db-link text-sm">Semua tagihan</a>
                        @endif
                    </div>
                    @if ($dueBills->count() > 0)
                        <div class="db-table-wrap">
                            <table class="db-table">
                                <thead>
                                    <tr>
                                        <th>Tagihan</th>
                                        <th>Jatuh Tempo</th>
                                        <th class="db-right">Sisa</th>
                                        <th class="db-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dueBills as $bill)
                                        @php $badge = $dueBadge($bill->due_date); @endphp
                                        <tr>
                                            <td>
                                                <a href="{{ route('bills.show', $bill->id) }}" class="db-link">{{ $bill->bill_number }}</a>
                                                <div class="db-text-muted">{{ $bill->supplier->name ?? '-' }}</div>
                                            </td>
                                            <td class="db-nowrap">
                                                <div>{{ $bill->due_date?->format('d M Y') }}</div>
                                                <span class="db-pill {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                            </td>
                                            <td class="db-right db-nowrap font-semibold">Rp {{ number_format($bill->remaining_amount, 0, ',', '.') }}</td>
                                            <td class="db-right db-nowrap">
                                                @if (Route::has('cash-transactions.create'))
                                                    <a href="{{ route('cash-transactions.create', ['type' => 'out', 'bill_id' => $bill->id]) }}" class="db-btn db-btn-green db-btn-sm">Bayar</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="db-empty">Tidak ada tagihan vendor jatuh tempo dalam 7 hari ke depan.</div>
                    @endif
                </div>
            </div>

            <!-- Blok 4: Inventori Singkat -->
            <div class="db-two-col">
                <div class="db-card">
                    <div class="db-card-header">
                        <div>
                            <h3 class="db-card-title">Stok Sparepart Kritis (&le; 5)</h3>
                            <p class="db-card-subtitle">Barang yang perlu segera di-restock</p>
                        </div>
                        <a href="{{ route('products.index') }}" class="db-link text-sm">Semua sparepart</a>
                    </div>
                    @if ($lowStockProducts->count() > 0)
                        <div class="db-table-wrap">
                            <table class="db-table">
                                <thead>
                                    <tr>
                                        <th>Sparepart</th>
                                        <th>Grade</th>
                                        <th class="db-right">Stok</th>
                                        <th class="db-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($lowStockProducts as $product)
                                        <tr>
                                            <td>
                                                <a href="{{ route('products.show', $product->id) }}" class="db-link">{{ $product->name }}</a>
                                            </td>
                                            <td class="db-nowrap">{{ $product->grade ?? '-' }}</td>
                                            <td class="db-right db-nowrap font-semibold {{ (int) $product->stok <= 0 ? 'db-text-red' : 'db-text-amber' }}">{{ $product->stok }}</td>
                                            <td class="db-right db-nowrap">
                                                @if ((int) $product->stok <= 0)
                                                    <span class="db-pill db-pill-red">Habis</span>
                                                @else
                                                    <span class="db-pill db-pill-amber">Menipis</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="db-empty">Seluruh stok sparepart dalam kondisi aman (&gt; 5).</div>
                    @endif
                </div>

                <div class="db-card">
                    <div class="db-card-header">
                        <div>
                            <h3 class="db-card-title">Top 5 Fast Moving Sparepart</h3>
                            <p class="db-card-subtitle">Penjualan sparepart tertinggi bulan ini</p>
                        </div>
                    </div>
                    @if ($fastMovingProducts->count() > 0)
                        <div class="db-table-wrap">
                            <table class="db-table">
                                <thead>
                                    <tr>
                                        <th>Sparepart</th>
                                        <th>Grade</th>
                                        <th class="db-right">Terjual</th>
                                        <th class="db-right">Pendapatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($fastMovingProducts as $product)
                                        <tr>
                                            <td class="text-white font-medium">{{ $product->name }}</td>
                                            <td class="db-nowrap">{{ $product->grade }}</td>
                                            <td class="db-right db-nowrap">{{ $fmtQty($product->total_sold) }}</td>
                                            <td class="db-right db-nowrap">Rp {{ number_format($product->total_revenue, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="db-empty">Belum ada transaksi sparepart bulan ini.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
