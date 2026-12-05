<?php

namespace App\Http\Controllers;

use App\Models\Sales;
use App\Exports\Report;
use App\Models\Expense;
use App\Models\JobOrder;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Employee;
use App\Models\OrderItem;

class ReportController extends Controller
{
    public function profitLoss(Request $request)
    {


        if ($request->has('export')) {
            return $this->previewExportExcel($request);
        }
        // Default periode bulan berjalan
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Hitung pendapatan
        $invoiceIncome = Invoice::where('status', 'paid')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');

        // Hitung pendapatan
        $jobOrderIncome = JobOrder::where('status', 'completed')
            ->whereDate('service_at', '>=', $startDate)
            ->whereDate('service_at', '<=', $endDate)
            ->sum('total');

        $invoiceJoIncome = Invoice::where(['status' => 'paid', 'tipe' => 'services'])
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');
        $invoiceSoIncome = Invoice::where(['status' => 'paid', 'tipe' => 'sales'])
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->sum('total');


        $salesIncome = Sales::whereDate('sales_date', '>=', $startDate)
            ->whereDate('sales_date', '<=', $endDate)
            ->sum('total');

        $totalIncome = $invoiceIncome;

        // Hitung pengeluaran
        $purchaseExpenses = Purchase::where('status', 'paid')->whereBetween('purchase_date', [$startDate, $endDate])->whereNull('deleted_at')
            ->sum('total');

        $operationalExpenses = Expense::whereBetween('date', [$startDate, $endDate])->whereNull('deleted_at')
            ->sum('amount');


        $totalExpenses = $purchaseExpenses + $operationalExpenses;

        // Hitung laba rugi
        $profitLoss = $totalIncome - $totalExpenses;

        $chartStartDate = Carbon::now()->subDays(30);
        $chartEndDate = Carbon::now();

        $chartLabels = [];
        $incomeData = [];
        $expenseData = [];
        $profitData = [];

        for ($date = $chartStartDate; $date <= $chartEndDate; $date->addDay()) {
            $chartLabels[] = $date->format('d M');

            $dailyJobOrder = JobOrder::where('status', 'completed')
                ->whereDate('service_at', $date)
                ->sum('total');

            $dailySales = Sales::whereDate('sales_date', $date)
                ->sum('total');

            $dailyIncome = $dailyJobOrder + $dailySales;
            $incomeData[] = $dailyIncome;

            $dailyPurchases = Purchase::whereDate('purchase_date', $date)
                ->sum('total');

            $dailyExpenses = Expense::whereDate('date', $date)
                ->sum('amount');

            $dailyExpense = $dailyPurchases + $dailyExpenses;
            $expenseData[] = $dailyExpense;

            $profitData[] = $dailyIncome - $dailyExpense;
        }

        return view('report.profit-loss', compact(
            'startDate',
            'endDate',
            'jobOrderIncome',
            'salesIncome',
            'totalIncome',
            'purchaseExpenses',
            'operationalExpenses',
            'invoiceJoIncome',
            'invoiceSoIncome',
            'totalExpenses',
            'profitLoss',
            'chartLabels',
            'incomeData',
            'expenseData',
            'profitData'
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

        $jobOrderIncome = JobOrder::with('service.product', 'sparepart.product')->where('status', 'completed');

        if ($startDate) {
            $jobOrderIncome->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('service_at', '>=', $startDate);
            });
        }
        if ($endDate) {
            $jobOrderIncome->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('service_at', '<=', $endDate);
            });
        }

        $jobOrderIncome = $jobOrderIncome->get();


        $salesIncome = Sales::with('items', 'items.product');

        if ($startDate) {
            $salesIncome->when($startDate, function ($query) use ($startDate) {
                $query->whereDate('sales_date', '>=', $startDate);
            });
        }
        if ($endDate) {
            $salesIncome->when($endDate, function ($query) use ($endDate) {
                $query->whereDate('sales_date', '<=', $endDate);
            });
        }

        $salesIncome = $salesIncome->get();

        $purchaseExpenses = Purchase::with('items', 'items.product')->where('status', 'paid')->whereBetween('purchase_date', [$startDate, $endDate])->whereNull('deleted_at')->get();

        $operationalExpenses = Expense::whereBetween('date', [$startDate, $endDate])->whereNull('deleted_at')->get();

        return Excel::download(new Report($jobOrderIncome, $salesIncome, $purchaseExpenses, $operationalExpenses), 'laporan-' . $startDate . '-' . $endDate . '.xlsx');
    }

    public function picIncome(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $items = $this->picIncomeItems($startDate, $endDate);
        $summary = $this->buildPicIncomeSummary($items);

        return view('report.pic-income', compact('startDate', 'endDate', 'summary'));
    }

    public function picIncomeDetail(Employee $employee, Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $items = $this->picIncomeItems($startDate, $endDate)
            ->filter(fn($item) => $item->pics->contains('id', $employee->id));

        $rows = $items->map(function ($item) use ($employee) {
            $share = $item->pics->count() > 0 ? (float) $item->price_after_diskon / $item->pics->count() : 0;
            $jobOrder = $item->jobOrder;
            $invoice = $jobOrder?->invoice;
            $customer = $jobOrder?->customerVehicle?->customer;
            $vehicle = $jobOrder?->customerVehicle?->vehicle;

            return [
                'invoice_date_raw' => optional($invoice?->date)->format('Y-m-d H:i:s'),
                'invoice_date' => optional($invoice?->date)->format('d M Y'),
                'job_order_id' => $jobOrder?->id,
                'job_order_number' => $jobOrder?->unique_id,
                'customer' => $customer?->name,
                'vehicle' => $vehicle ? trim(($vehicle->merk ?? '') . ' - ' . ($vehicle->no_pol ?? '')) : null,
                'service' => $item->product?->name,
                'price_after_diskon' => (float) $item->price_after_diskon,
                'pic_count' => $item->pics->count(),
                'income' => $share,
            ];
        })->sortByDesc('invoice_date_raw')->values()->map(function ($row) {
            unset($row['invoice_date_raw']);
            return $row;
        })->values();

        return response()->json([
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'position' => $employee->position,
            ],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total' => $rows->sum('income'),
            'rows' => $rows,
        ]);
    }

    private function picIncomeItems(string $startDate, string $endDate)
    {
        return OrderItem::query()
            ->whereHas('product', function ($query) {
                $query->where('tipe', 'jasa');
            })
            ->whereHas('pics')
            ->whereHas('jobOrder', function ($query) use ($startDate, $endDate) {
                $query->where('status', 'completed')
                    ->whereHas('invoice', function ($invoiceQuery) use ($startDate, $endDate) {
                        $invoiceQuery->whereIn('tipe', ['services', 'service'])
                            ->where('status', 'paid')
                            ->whereDate('date', '>=', $startDate)
                            ->whereDate('date', '<=', $endDate);
                    });
            })
            ->with([
                'product',
                'pics',
                'jobOrder.invoice',
                'jobOrder.customerVehicle.customer',
                'jobOrder.customerVehicle.vehicle',
            ])
            ->get();
    }

    private function buildPicIncomeSummary($items)
    {
        $summary = [];

        foreach ($items as $item) {
            $picCount = $item->pics->count();
            if ($picCount === 0) {
                continue;
            }

            $share = (float) $item->price_after_diskon / $picCount;

            foreach ($item->pics as $pic) {
                if (!isset($summary[$pic->id])) {
                    $summary[$pic->id] = [
                        'employee' => $pic,
                        'services_count' => 0,
                        'wo_ids' => [],
                        'total_income' => 0.0,
                    ];
                }

                $summary[$pic->id]['services_count']++;
                $summary[$pic->id]['wo_ids'][$item->order_id] = true;
                $summary[$pic->id]['total_income'] += $share;
            }
        }

        return collect($summary)
            ->map(function ($row) {
                $row['wo_count'] = count($row['wo_ids']);
                unset($row['wo_ids']);
                return $row;
            })
            ->sortByDesc('total_income')
            ->values();
    }
}
