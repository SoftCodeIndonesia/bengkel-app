<?php

namespace App\Http\Controllers;

use App\Exports\Report;
use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\Sales;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function profitLoss(Request $request)
    {
        if ($request->has('export')) {
            return $this->previewExportExcel($request);
        }

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $today = Carbon::today()->format('Y-m-d');

        $woInvoiceIds = Invoice::withTrashed()->where('tipe', 'services')->select('id');
        $soInvoiceIds = Invoice::withTrashed()->where('tipe', 'sales')->select('id');
        $poBillIds = Bill::withTrashed()->where('source_type', 'purchase')->select('id');
        $subletBillIds = Bill::withTrashed()->where('source_type', 'sublet')->select('id');

        // Cash IN (single-door from cash_transactions)
        $cashInBase = fn () => CashTransaction::where('type', 'in')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate);

        $cashInWo = (float) $cashInBase()
            ->where('reference_type', 'invoice')
            ->whereIn('reference_id', $woInvoiceIds)
            ->sum('amount');

        $cashInSo = (float) $cashInBase()
            ->where('reference_type', 'invoice')
            ->whereIn('reference_id', $soInvoiceIds)
            ->sum('amount');

        $totalIncome = (float) $cashInBase()->sum('amount');

        // Compatibility aliases for Blade & existing callers
        $invoiceJoIncome = $cashInWo;
        $invoiceSoIncome = $cashInSo;

        // Cash OUT (single-door from cash_transactions)
        $cashOutBase = fn () => CashTransaction::where('type', 'out')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate);

        $cashOutPurchase = (float) $cashOutBase()
            ->where('reference_type', 'bill')
            ->whereIn('reference_id', $poBillIds)
            ->sum('amount');

        $cashOutSublet = (float) $cashOutBase()
            ->where('reference_type', 'bill')
            ->whereIn('reference_id', $subletBillIds)
            ->sum('amount');

        $cashOutOperational = (float) $cashOutBase()
            ->whereNull('reference_type')
            ->sum('amount');

        $totalExpenses = (float) $cashOutBase()->sum('amount');

        // Compatibility aliases
        $purchaseExpenses = $cashOutPurchase;
        $operationalExpenses = $cashOutOperational;
        $subletExpenses = $cashOutSublet;

        // Arus Kas Bersih
        $profitLoss = $totalIncome - $totalExpenses;

        // Detail Cash IN & OUT rows for period
        $cashInRows = $this->getCashInRows($startDate, $endDate);
        $cashOutRows = $this->getCashOutRows($startDate, $endDate);

        // Operational Cash OUT grouped by category
        $operationalByCategory = $cashOutRows
            ->whereNull('reference_type')
            ->groupBy(fn (CashTransaction $tx) => $tx->expenseCategory->name ?? 'Tanpa Kategori')
            ->map(fn (Collection $items, string $name) => [
                'name' => $name,
                'total' => (float) $items->sum('amount'),
                'count' => $items->count(),
            ])
            ->sortByDesc('total')
            ->values();

        // 30-day Cash Flow trend chart
        $chartStartDate = Carbon::now()->subDays(30)->startOfDay();
        $chartEndDate = Carbon::now()->endOfDay();

        $chartLabels = [];
        $incomeData = [];
        $expenseData = [];
        $profitData = [];

        for ($date = $chartStartDate->copy(); $date->lte($chartEndDate); $date->addDay()) {
            $chartLabels[] = $date->format('d M');

            $dailyIncome = (float) CashTransaction::where('type', 'in')
                ->whereDate('transaction_date', $date)
                ->sum('amount');

            $dailyExpense = (float) CashTransaction::where('type', 'out')
                ->whereDate('transaction_date', $date)
                ->sum('amount');

            $incomeData[] = $dailyIncome;
            $expenseData[] = $dailyExpense;
            $profitData[] = $dailyIncome - $dailyExpense;
        }

        // AR / Piutang monitoring
        $receivables = $this->getOpenReceivables($today);
        $totalReceivable = (float) $receivables->sum('remaining_amount');
        $overdueReceivablesCount = $receivables->where('is_overdue', true)->count();

        // AP / Utang monitoring
        $payables = $this->getOpenPayables($today);
        $totalPayable = (float) $payables->sum('remaining_amount');
        $payablePo = (float) $payables->where('source_type', 'purchase')->sum('remaining_amount');
        $payableSublet = (float) $payables->where('source_type', 'sublet')->sum('remaining_amount');
        $overduePayablesCount = $payables->where('is_overdue', true)->count();

        // Sublet profit summary for period (based on WO service_at)
        $sublets = $this->getSubletsForPeriod($startDate, $endDate);
        $subletRevenue = (float) $sublets->sum('selling_price');
        $subletVendorCost = (float) $sublets->sum('vendor_total');
        $subletProfit = (float) $sublets->sum('profit');

        return view('report.profit-loss', compact(
            'startDate',
            'endDate',
            'cashInWo',
            'cashInSo',
            'invoiceJoIncome',
            'invoiceSoIncome',
            'totalIncome',
            'cashOutPurchase',
            'cashOutSublet',
            'cashOutOperational',
            'purchaseExpenses',
            'subletExpenses',
            'operationalExpenses',
            'totalExpenses',
            'profitLoss',
            'cashInRows',
            'cashOutRows',
            'operationalByCategory',
            'chartLabels',
            'incomeData',
            'expenseData',
            'profitData',
            'receivables',
            'totalReceivable',
            'overdueReceivablesCount',
            'payables',
            'totalPayable',
            'payablePo',
            'payableSublet',
            'overduePayablesCount',
            'sublets',
            'subletRevenue',
            'subletVendorCost',
            'subletProfit'
        ));
    }

    public function previewExportExcel(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        $jobOrderIncome = JobOrder::with('service', 'sparepart')->where('status', 'completed')
            ->whereBetween('service_at', [$startDate, $endDate])->get();

        $salesIncome = Sales::whereBetween('sales_date', [$startDate, $endDate])->get();
        return view('report.preview-excel', compact('jobOrderIncome', 'salesIncome'));
    }

    public function exportExcel(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $today = Carbon::today()->format('Y-m-d');

        $cashInRows = $this->getCashInRows($startDate, $endDate);
        $cashOutRows = $this->getCashOutRows($startDate, $endDate);
        $receivables = $this->getOpenReceivables($today);
        $payables = $this->getOpenPayables($today);
        $sublets = $this->getSubletsForPeriod($startDate, $endDate);

        return Excel::download(
            new Report($cashInRows, $cashOutRows, $receivables, $payables, $sublets),
            'laporan-keuangan-' . $startDate . '-' . $endDate . '.xlsx'
        );
    }

    private function getCashInRows(string $startDate, string $endDate): Collection
    {
        return CashTransaction::with([
            'paymentTerm',
            'recorder',
            'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Invoice::class => ['customer'],
                ]);
            },
        ])
            ->where('type', 'in')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();
    }

    private function getCashOutRows(string $startDate, string $endDate): Collection
    {
        return CashTransaction::with([
            'paymentTerm',
            'expenseCategory',
            'recorder',
            'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Bill::class => ['supplier'],
                ]);
            },
        ])
            ->where('type', 'out')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();
    }

    private function getOpenReceivables(string $today): Collection
    {
        return Invoice::with(['customer', 'paymentTerms'])
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC')
            ->orderBy('date')
            ->get()
            ->each(function (Invoice $invoice) use ($today) {
                $invoice->is_overdue = $this->isDocumentOverdue($invoice->due_date, $invoice->paymentTerms, $today);
                $invoice->effective_due_date = $this->resolveEffectiveDueDate($invoice->due_date, $invoice->paymentTerms);
            });
    }

    private function getOpenPayables(string $today): Collection
    {
        return Bill::with(['supplier', 'paymentTerms'])
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC')
            ->orderBy('bill_date')
            ->get()
            ->each(function (Bill $bill) use ($today) {
                $bill->is_overdue = $this->isDocumentOverdue($bill->due_date, $bill->paymentTerms, $today);
                $bill->effective_due_date = $this->resolveEffectiveDueDate($bill->due_date, $bill->paymentTerms);
            });
    }

    private function getSubletsForPeriod(string $startDate, string $endDate): Collection
    {
        return JobOrderSublet::with(['jobOrder', 'supplier'])
            ->where('status', '!=', 'cancelled')
            ->whereHas('jobOrder', function ($query) use ($startDate, $endDate) {
                $query->whereDate('service_at', '>=', $startDate)
                    ->whereDate('service_at', '<=', $endDate);
            })
            ->orderByDesc('id')
            ->get();
    }

    private function isDocumentOverdue($dueDate, Collection $terms, string $today): bool
    {
        if ($dueDate && Carbon::parse($dueDate)->format('Y-m-d') < $today) {
            return true;
        }

        return $terms->contains(function ($term) use ($today) {
            return $term->status !== 'paid'
                && $term->due_date
                && Carbon::parse($term->due_date)->format('Y-m-d') < $today;
        });
    }

    private function resolveEffectiveDueDate($dueDate, Collection $terms): ?string
    {
        if ($dueDate) {
            return Carbon::parse($dueDate)->format('Y-m-d');
        }

        $nextUnpaidTerm = $terms
            ->filter(fn ($term) => $term->status !== 'paid' && $term->due_date)
            ->sortBy(fn ($term) => Carbon::parse($term->due_date)->format('Y-m-d'))
            ->first();

        return $nextUnpaidTerm ? Carbon::parse($nextUnpaidTerm->due_date)->format('Y-m-d') : null;
    }
}
