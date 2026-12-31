<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\SalesItem;
use App\Models\Supply;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $upcomingLimit = $today->copy()->addDays(7);

        // 1. Cash Flow KPIs (Cash IN / OUT)
        $todayCashIn = (float) CashTransaction::where('type', 'in')
            ->whereDate('transaction_date', $today)
            ->sum('amount');
        $monthCashIn = (float) CashTransaction::where('type', 'in')
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $monthEnd)
            ->sum('amount');

        $todayCashOut = (float) CashTransaction::where('type', 'out')
            ->whereDate('transaction_date', $today)
            ->sum('amount');
        $monthCashOut = (float) CashTransaction::where('type', 'out')
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $monthEnd)
            ->sum('amount');

        $monthNetCashFlow = $monthCashIn - $monthCashOut;

        // 2. Work Order KPIs
        $activeWoCount = JobOrder::whereIn('status', ['draft', 'new', 'progress'])->count();
        $todayJobOrders = JobOrder::where('status', '!=', 'estimation')
            ->whereDate('service_at', $today)
            ->count();

        // 3. Receivables (Piutang Pelanggan) & Payables (Hutang Vendor)
        $openInvoices = Invoice::whereIn('status', ['unpaid', 'partial'])
            ->get(['id', 'total', 'paid_amount', 'due_date', 'status']);
        $totalReceivables = (float) $openInvoices->sum(fn ($inv) => max(0.0, (float) $inv->total - (float) $inv->paid_amount));
        $openInvoicesCount = $openInvoices->count();
        $overdueInvoicesCount = $openInvoices->filter(fn ($inv) => $inv->due_date && $inv->due_date->lt($today))->count();

        $openBills = Bill::whereIn('status', ['unpaid', 'partial'])
            ->get(['id', 'total', 'paid_amount', 'due_date', 'status']);
        $totalPayables = (float) $openBills->sum(fn ($bill) => max(0.0, (float) $bill->total - (float) $bill->paid_amount));
        $openBillsCount = $openBills->count();
        $overdueBillsCount = $openBills->filter(fn ($bill) => $bill->due_date && $bill->due_date->lt($today))->count();

        // 4. Action-Needed Counters
        $woCompletedUnbilledCount = JobOrder::where('status', 'completed')
            ->whereDoesntHave('invoice')
            ->count();
        $unbilledSubletsCount = JobOrderSublet::where('status', '!=', 'cancelled')
            ->whereDoesntHave('activeBillItem')
            ->count();
        $pendingSuppliesCount = Supply::whereIn('status', ['pending', 'processed'])->count();
        $orderedPurchasesCount = Purchase::where('status', 'ordered')->count();
        $lowStockCount = Product::where('tipe', 'barang')->where('stok', '<=', 5)->count();

        // 5. Reminders
        $dueInvoices = Invoice::whereIn('status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $upcomingLimit)
            ->orderBy('due_date')
            ->orderBy('id')
            ->take(8)
            ->get();

        $dueBills = Bill::with('supplier')
            ->whereIn('status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $upcomingLimit)
            ->orderBy('due_date')
            ->orderBy('id')
            ->take(8)
            ->get();

        // 6. Inventory Insights (Zero N+1)
        $lowStockProducts = Product::where('tipe', 'barang')
            ->where('stok', '<=', 5)
            ->orderBy('stok')
            ->orderBy('name')
            ->take(8)
            ->get();

        $woFast = OrderItem::query()
            ->select(
                'order_items.product_id',
                DB::raw('SUM(order_items.quantity) as qty'),
                DB::raw('SUM(COALESCE(order_items.price_after_diskon, order_items.total_price)) as revenue')
            )
            ->join('job_orders', 'job_orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNull('job_orders.deleted_at')
            ->whereNull('products.deleted_at')
            ->where('products.tipe', 'barang')
            ->where('job_orders.status', 'completed')
            ->whereBetween('job_orders.service_at', [
                $monthStart->copy()->startOfDay(),
                $monthEnd->copy()->endOfDay(),
            ])
            ->groupBy('order_items.product_id')
            ->get();

        $salesFast = SalesItem::query()
            ->select(
                'sales_items.product_id',
                DB::raw('SUM(sales_items.quantity) as qty'),
                DB::raw('SUM(COALESCE(sales_items.total_price, sales_items.quantity * sales_items.unit_price)) as revenue')
            )
            ->join('sales', 'sales.id', '=', 'sales_items.sales_id')
            ->join('products', 'products.id', '=', 'sales_items.product_id')
            ->whereNull('sales.deleted_at')
            ->whereNull('products.deleted_at')
            ->where('products.tipe', 'barang')
            ->whereBetween('sales.sales_date', [
                $monthStart->copy()->startOfDay(),
                $monthEnd->copy()->endOfDay(),
            ])
            ->groupBy('sales_items.product_id')
            ->get();

        $aggregated = [];
        foreach ($woFast as $row) {
            $pid = (int) $row->product_id;
            $aggregated[$pid] = [
                'product_id' => $pid,
                'total_sold' => (float) $row->qty,
                'total_revenue' => (float) $row->revenue,
            ];
        }
        foreach ($salesFast as $row) {
            $pid = (int) $row->product_id;
            if (!isset($aggregated[$pid])) {
                $aggregated[$pid] = [
                    'product_id' => $pid,
                    'total_sold' => 0.0,
                    'total_revenue' => 0.0,
                ];
            }
            $aggregated[$pid]['total_sold'] += (float) $row->qty;
            $aggregated[$pid]['total_revenue'] += (float) $row->revenue;
        }

        usort($aggregated, fn ($a, $b) => $b['total_sold'] <=> $a['total_sold']);
        $topFast = array_slice($aggregated, 0, 5);
        $topProductIds = array_column($topFast, 'product_id');
        $topProductsMap = empty($topProductIds)
            ? collect()
            : Product::whereIn('id', $topProductIds)->get()->keyBy('id');

        $fastMovingProducts = collect($topFast)->map(function ($row) use ($topProductsMap) {
            $product = $topProductsMap->get($row['product_id']);
            return (object) [
                'id' => $row['product_id'],
                'name' => $product?->name ?? 'Produk terhapus',
                'grade' => $product?->grade ?? '-',
                'total_sold' => $row['total_sold'],
                'total_revenue' => $row['total_revenue'],
            ];
        });

        return view('dashboard', compact(
            'today',
            'todayCashIn',
            'monthCashIn',
            'todayCashOut',
            'monthCashOut',
            'monthNetCashFlow',
            'activeWoCount',
            'todayJobOrders',
            'totalReceivables',
            'openInvoicesCount',
            'overdueInvoicesCount',
            'totalPayables',
            'openBillsCount',
            'overdueBillsCount',
            'woCompletedUnbilledCount',
            'unbilledSubletsCount',
            'pendingSuppliesCount',
            'orderedPurchasesCount',
            'lowStockCount',
            'dueInvoices',
            'dueBills',
            'lowStockProducts',
            'fastMovingProducts'
        ));
    }
}
