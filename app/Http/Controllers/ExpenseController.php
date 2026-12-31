<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;
use App\Models\ExpenseCategory;
use Yajra\DataTables\DataTables;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

class ExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = ExpenseCategory::all();
        return view('expenses.index', compact('categories'));
    }

    public function getExpenses(Request $request)
    {
        $expenses = Expense::with(['category', 'recorder'])
            ->select(['id', 'date', 'expense_category_id', 'description', 'amount', 'payment_method', 'recorded_by', 'deleted_at'])
            ->when($request->start_date, function ($q) use ($request) {
                $q->whereDate('date', '>=', $request->start_date);
            })
            ->when($request->end_date, function ($q) use ($request) {
                $q->whereDate('date', '<=', $request->end_date);
            })
            ->when($request->category_id, function ($q) use ($request) {
                $q->where('expense_category_id', $request->category_id);
            })
            ->when($request->payment_method, function ($q) use ($request) {
                $q->where('payment_method', $request->payment_method);
            })
            ->whereNull('deleted_at')
            ->orderBy('date', 'desc');

        // Clone untuk summary supaya filter tetap sama
        $summaryQuery = clone $expenses;

        $totalCash = (clone $summaryQuery)->where('payment_method', 'cash')->sum('amount');
        $totalTransfer = (clone $summaryQuery)->where('payment_method', 'bank_transfer')->sum('amount');
        $totalCredit = (clone $summaryQuery)->where('payment_method', 'credit')->sum('amount');
        $grandTotal = (clone $summaryQuery)->sum('amount');

        return DataTables::of($expenses)
            ->addColumn('date_formatted', function ($expense) {
                return $expense->date->format('d/m/Y');
            })
            ->addColumn('category_name', function ($expense) {
                return $expense->category->name;
            })
            ->addColumn('amount_formatted', function ($expense) {
                return 'Rp ' . number_format($expense->amount, 2);
            })
            ->addColumn('action', function ($expense) {
                return ActionDropdown::render([
                    [
                        'type' => 'link',
                        'label' => 'Edit',
                        'href' => route('expenses.edit', $expense->id),
                        'color' => 'yellow',
                        'icon' => 'edit',
                    ],
                    [
                        'type' => 'button',
                        'label' => 'Hapus',
                        'class' => 'btn-delete',
                        'color' => 'red',
                        'icon' => 'trash',
                        'attrs' => [
                            'data-id' => $expense->id,
                            'data-name' => $expense->description,
                        ],
                    ],
                ]);
            })
            ->with([
                'total_cash' => $totalCash,
                'total_transfer' => $totalTransfer,
                'total_credit' => $totalCredit,
                'grand_total' => $grandTotal,
            ])
            ->rawColumns(['action'])
            ->make(true);
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        return view('expenses.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'payment_method' => 'required|in:cash,bank_transfer,credit',
            'invoice_number' => 'nullable|string|unique:expenses'
        ]);

        $validated['recorded_by'] = auth()->id();

        Expense::create($validated);

        return redirect()->route('expenses.index')
            ->with('success', 'Pengeluaran berhasil dicatat');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Expense $expense)
    {
        // dd($expense);
        // dd();
        $categories = ExpenseCategory::orderBy('name')->get();
        return view('expenses.edit', compact('expense', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Expense $expense)
    {
        // dd($expense);
        $validated = $request->validate([
            'date' => 'required|date',
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'payment_method' => 'required|in:cash,bank_transfer,credit',
            'invoice_number' => 'nullable|string|unique:expenses,invoice_number,' . $expense->id
        ]);

        $expense->update($validated);

        return redirect()->route('expenses.index')
            ->with('success', 'Pengeluaran berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $expense = Expense::find($id);
        if ($expense) {
            $expense->delete();
            return back()->with('success', 'Pengeluaran berhasil dihapus');
        } else {
            return back()->with('error', 'Data Tidak Di Temukan!');
        }
    }

    public function report(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
        $category = $request->input('category_id');

        $query = Expense::with('category')
            ->whereBetween('date', [$startDate, $endDate]);

        if ($category) {
            $query->where('expense_category_id', $category);
        }

        $expenses = $query->orderBy('date')->get();
        $categories = ExpenseCategory::orderBy('name')->get();

        return view('expenses.report', compact('expenses', 'categories', 'startDate', 'endDate'));
    }
}
