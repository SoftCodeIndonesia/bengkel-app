<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Services\CashTransactionService;
use App\Support\ActionDropdown;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class CashTransactionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = CashTransaction::query()
                ->with(['reference', 'paymentTerm', 'expenseCategory', 'recorder'])
                ->select(['cash_transactions.*']);

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }
            if ($request->filled('start_date')) {
                $query->whereDate('transaction_date', '>=', $request->input('start_date'));
            }
            if ($request->filled('end_date')) {
                $query->whereDate('transaction_date', '<=', $request->input('end_date'));
            }
            if ($request->filled('payment_method')) {
                $query->where('payment_method', $request->input('payment_method'));
            }
            if ($request->filled('reference_type')) {
                $refFilter = $request->input('reference_type');
                if ($refFilter === 'operational') {
                    $query->where('type', 'out')->whereNull('reference_type');
                } else {
                    $query->where('reference_type', $refFilter);
                }
            }
            if ($request->filled('expense_category_id')) {
                $query->where('expense_category_id', $request->input('expense_category_id'));
            }

            $summaryQuery = clone $query;
            $totalIn = (float) (clone $summaryQuery)->where('type', 'in')->sum('amount');
            $totalOut = (float) (clone $summaryQuery)->where('type', 'out')->sum('amount');
            $netCashFlow = $totalIn - $totalOut;

            $query->orderByDesc('transaction_date')->orderByDesc('id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('transaction_date_formatted', function (CashTransaction $tx) {
                    return $tx->transaction_date ? $tx->transaction_date->format('d-M-Y') : '-';
                })
                ->addColumn('type_badge', function (CashTransaction $tx) {
                    if ($tx->type === 'in') {
                        return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-600 text-white">CASH IN</span>';
                    }
                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-600 text-white">CASH OUT</span>';
                })
                ->addColumn('source_label', function (CashTransaction $tx) {
                    $termSuffix = $tx->paymentTerm ? ' (' . e($tx->paymentTerm->name) . ')' : '';

                    if ($tx->reference_type === 'invoice' && $tx->reference) {
                        $source = $tx->reference->tipe === 'sales' ? 'SO' : 'WO';
                        return 'Invoice ' . $source . ': ' . e($tx->reference->unique_id) . $termSuffix;
                    }
                    if ($tx->reference_type === 'bill' && $tx->reference) {
                        $source = $tx->reference->source_type === 'sublet' ? 'Sublet' : 'PO';
                        return 'Tagihan ' . $source . ': ' . e($tx->reference->bill_number) . $termSuffix;
                    }
                    return 'Operasional: ' . e($tx->expenseCategory->name ?? '-');
                })
                ->addColumn('payment_method_label', function (CashTransaction $tx) {
                    return match ($tx->payment_method) {
                        'bank_transfer' => 'Transfer Bank',
                        'qris' => 'QRIS',
                        'other' => 'Lainnya',
                        default => 'Cash',
                    };
                })
                ->addColumn('amount_formatted', function (CashTransaction $tx) {
                    $prefix = $tx->type === 'in' ? '+ ' : '- ';
                    $color = $tx->type === 'in' ? 'text-green-400' : 'text-red-400';
                    return '<span class="font-semibold ' . $color . '">' . $prefix . 'Rp ' . number_format((float) $tx->amount, 0, ',', '.') . '</span>';
                })
                ->addColumn('recorder_name', function (CashTransaction $tx) {
                    return $tx->recorder->name ?? '-';
                })
                ->addColumn('action', function (CashTransaction $tx) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('cash-transactions.show', $tx->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'form',
                            'label' => 'Hapus',
                            'action' => route('cash-transactions.destroy', $tx->id),
                            'method' => 'DELETE',
                            'confirm' => 'Batalkan/hapus transaksi kas ini? Status tagihan terkait akan dihitung ulang.',
                            'color' => 'red',
                            'icon' => 'trash',
                        ],
                    ]);
                })
                ->with([
                    'total_in' => $totalIn,
                    'total_out' => $totalOut,
                    'net_cash_flow' => $netCashFlow,
                ])
                ->rawColumns(['type_badge', 'amount_formatted', 'action'])
                ->toJson();
        }

        $categories = ExpenseCategory::orderBy('name')->get();
        return view('cash-transactions.index', compact('categories'));
    }

    public function create(Request $request)
    {
        $selectedInvoiceId = $request->input('invoice_id');
        $selectedBillId = $request->input('bill_id');

        $type = $request->input('type');
        if (!in_array($type, ['in', 'out'], true)) {
            $type = $selectedBillId ? 'out' : 'in';
        }

        $mode = $request->input('mode');
        if (!in_array($mode, ['bill', 'operational'], true)) {
            $mode = $selectedBillId ? 'bill' : 'bill';
        }

        $categories = ExpenseCategory::orderBy('name')->get();
        $unpaidInvoices = $this->getUnpaidInvoicesPayload();
        $unpaidBills = $this->getUnpaidBillsPayload();

        return view('cash-transactions.create', compact(
            'type',
            'mode',
            'selectedInvoiceId',
            'selectedBillId',
            'categories',
            'unpaidInvoices',
            'unpaidBills'
        ));
    }

    public function referenceInvoices()
    {
        return response()->json($this->getUnpaidInvoicesPayload());
    }

    public function referenceBills()
    {
        return response()->json($this->getUnpaidBillsPayload());
    }

    public function store(Request $request, CashTransactionService $cashService)
    {
        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'transaction_date' => 'required|date',
            'payment_method' => 'required|in:cash,bank_transfer,qris,other',
            'amount' => 'required|numeric|gt:0',
            'out_mode' => 'nullable|in:bill,operational',
            'reference_id' => 'nullable|integer',
            'invoice_id' => 'nullable|integer',
            'bill_id' => 'nullable|integer',
            'payment_term_id' => 'nullable|integer',
            'expense_category_id' => 'nullable|integer',
            'description' => 'nullable|string',
            'attachment' => 'nullable|file|max:5120',
        ]);

        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('cash-transactions', 'public');
            $validated['original_filename'] = $request->file('attachment')->getClientOriginalName();
        }

        if ($validated['type'] === 'in') {
            $tx = $cashService->recordCashIn([
                'reference_id' => $validated['reference_id'] ?? $validated['invoice_id'] ?? null,
                'payment_term_id' => $validated['payment_term_id'] ?? null,
                'expense_category_id' => $validated['expense_category_id'] ?? null,
                'transaction_date' => $validated['transaction_date'],
                'payment_method' => $validated['payment_method'],
                'amount' => $validated['amount'],
                'description' => $validated['description'] ?? null,
                'attachment' => $validated['attachment'] ?? null,
                'original_filename' => $validated['original_filename'] ?? null,
            ]);
        } else {
            $outMode = $validated['out_mode'] ?? (!empty($validated['bill_id']) || !empty($validated['reference_id']) ? 'bill' : 'operational');
            $isBill = $outMode === 'bill';

            $tx = $cashService->recordCashOut([
                'reference_type' => $isBill ? 'bill' : null,
                'reference_id' => $isBill ? ($validated['reference_id'] ?? $validated['bill_id'] ?? null) : null,
                'payment_term_id' => $validated['payment_term_id'] ?? null,
                'expense_category_id' => $isBill ? ($validated['expense_category_id'] ?? null) : ($validated['expense_category_id'] ?? null),
                'transaction_date' => $validated['transaction_date'],
                'payment_method' => $validated['payment_method'],
                'amount' => $validated['amount'],
                'description' => $validated['description'] ?? null,
                'attachment' => $validated['attachment'] ?? null,
                'original_filename' => $validated['original_filename'] ?? null,
            ]);
        }

        return redirect()->route('cash-transactions.show', $tx->id)
            ->with('success', 'Transaksi ' . ($tx->type === 'in' ? 'Cash IN' : 'Cash OUT') . ' berhasil dicatat.');
    }

    public function show(CashTransaction $cashTransaction)
    {
        $cashTransaction->load(['reference', 'paymentTerm', 'expenseCategory', 'recorder']);
        return view('cash-transactions.show', compact('cashTransaction'));
    }

    public function destroy(CashTransaction $cashTransaction, CashTransactionService $cashService)
    {
        $cashService->deleteTransaction($cashTransaction);

        return redirect()->route('cash-transactions.index')
            ->with('success', 'Transaksi kas berhasil dihapus dan status tagihan terkait telah diperbarui.');
    }

    private function getUnpaidInvoicesPayload(): array
    {
        return Invoice::with(['paymentTerms' => fn ($q) => $q->where('status', '!=', 'paid')->orderBy('sequence')])
            ->where('status', '!=', 'paid')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Invoice $invoice) {
                return [
                    'id' => $invoice->id,
                    'number' => $invoice->unique_id,
                    'tipe' => $invoice->tipe,
                    'customer_name' => $invoice->customer_name,
                    'payment_type' => $invoice->payment_type,
                    'total' => (float) $invoice->total,
                    'paid_amount' => (float) $invoice->paid_amount,
                    'remaining_amount' => $invoice->remaining_amount,
                    'due_date' => $invoice->due_date?->format('Y-m-d'),
                    'terms' => $invoice->paymentTerms->map(fn ($term) => [
                        'id' => $term->id,
                        'sequence' => $term->sequence,
                        'name' => $term->name,
                        'amount' => (float) $term->amount,
                        'paid_amount' => (float) $term->paid_amount,
                        'remaining_amount' => $term->remaining_amount,
                        'due_date' => $term->due_date?->format('Y-m-d'),
                    ])->values()->all(),
                ];
            })->values()->all();
    }

    private function getUnpaidBillsPayload(): array
    {
        return Bill::with([
            'supplier',
            'paymentTerms' => fn ($q) => $q->where('status', '!=', 'paid')->orderBy('sequence'),
        ])
            ->where('status', '!=', 'paid')
            ->orderByDesc('bill_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Bill $bill) {
                return [
                    'id' => $bill->id,
                    'number' => $bill->bill_number,
                    'source_type' => $bill->source_type,
                    'supplier_name' => $bill->supplier->name ?? '-',
                    'payment_type' => $bill->payment_type,
                    'total' => (float) $bill->total,
                    'paid_amount' => (float) $bill->paid_amount,
                    'remaining_amount' => $bill->remaining_amount,
                    'due_date' => $bill->due_date?->format('Y-m-d'),
                    'terms' => $bill->paymentTerms->map(fn ($term) => [
                        'id' => $term->id,
                        'sequence' => $term->sequence,
                        'name' => $term->name,
                        'amount' => (float) $term->amount,
                        'paid_amount' => (float) $term->paid_amount,
                        'remaining_amount' => $term->remaining_amount,
                        'due_date' => $term->due_date?->format('Y-m-d'),
                    ])->values()->all(),
                ];
            })->values()->all();
    }
}
