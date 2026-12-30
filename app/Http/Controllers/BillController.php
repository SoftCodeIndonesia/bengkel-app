<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\JobOrderSublet;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\CashTransactionService;
use App\Services\PaymentTermService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class BillController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $bills = Bill::query()
                ->with(['supplier', 'cashTransactions'])
                ->select(['bills.*']);

            if ($request->filled('source_type')) {
                $bills->where('source_type', $request->input('source_type'));
            }
            if ($request->filled('status')) {
                $bills->where('status', $request->input('status'));
            }
            if ($request->filled('supplier_id')) {
                $bills->where('supplier_id', $request->input('supplier_id'));
            }
            if ($request->boolean('overdue')) {
                $bills->where('status', '!=', 'paid')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', Carbon::today());
            }

            $bills->orderByDesc('bill_date')->orderByDesc('id');

            return DataTables::of($bills)
                ->addIndexColumn()
                ->addColumn('source_label', function (Bill $bill) {
                    return $bill->source_type === 'sublet' ? 'Sublet (WO)' : 'PO Sparepart';
                })
                ->addColumn('supplier_name', function (Bill $bill) {
                    return $bill->supplier->name ?? '-';
                })
                ->addColumn('bill_date_formatted', function (Bill $bill) {
                    return $bill->bill_date ? $bill->bill_date->format('d-M-Y') : '-';
                })
                ->addColumn('due_date_formatted', function (Bill $bill) {
                    return $bill->due_date ? $bill->due_date->format('d-M-Y') : '-';
                })
                ->addColumn('payment_type_label', function (Bill $bill) {
                    return match ($bill->payment_type) {
                        'tempo' => 'Tempo',
                        'installment' => 'Bertahap',
                        default => 'Cash',
                    };
                })
                ->addColumn('total_formatted', function (Bill $bill) {
                    return 'Rp ' . number_format((float) $bill->total, 0, ',', '.');
                })
                ->addColumn('paid_amount_formatted', function (Bill $bill) {
                    return 'Rp ' . number_format((float) $bill->paid_amount, 0, ',', '.');
                })
                ->addColumn('remaining_amount_formatted', function (Bill $bill) {
                    return 'Rp ' . number_format($bill->remaining_amount, 0, ',', '.');
                })
                ->addColumn('status_badge', function (Bill $bill) {
                    $class = match ($bill->status) {
                        'paid' => 'bg-green-500 text-gray-900',
                        'partial' => 'bg-blue-500 text-white',
                        default => 'bg-yellow-500 text-gray-900',
                    };
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold ' . $class . '">' . strtoupper($bill->status) . '</span>';
                })
                ->addColumn('action', function (Bill $bill) {
                    $canModify = $bill->status === 'unpaid' && !$bill->hasPayments();
                    $html = '<div class="flex justify-end space-x-2">';
                    $html .= '<a href="' . route('bills.show', $bill->id) . '" class="text-blue-500 hover:text-blue-400" title="Detail">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </a>';
                    if ($canModify) {
                        $html .= '<a href="' . route('bills.edit', $bill->id) . '" class="text-yellow-500 hover:text-yellow-400" title="Edit">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </a>';
                        $html .= '<form action="' . route('bills.destroy', $bill->id) . '" method="POST" class="inline" onsubmit="return confirm(\'Hapus tagihan ini?\')">
                            <input type="hidden" name="_token" value="' . csrf_token() . '">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="text-gray-400 hover:text-red-500" title="Hapus">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['status_badge', 'action'])
                ->toJson();
        }

        $suppliers = Supplier::orderBy('name')->get();
        return view('bills.index', compact('suppliers'));
    }

    public function create(Request $request)
    {
        $sourceType = $request->input('source_type', 'purchase');
        if (!in_array($sourceType, ['purchase', 'sublet'], true)) {
            $sourceType = 'purchase';
        }

        $unbilledPurchases = Purchase::with('supplier')
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('activeBillItem')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->get();

        $subletVendors = Supplier::sublet()->orderBy('name')->get();

        $selectedPurchase = null;
        if ($request->filled('purchase_id')) {
            $selectedPurchase = $unbilledPurchases->firstWhere('id', (int) $request->input('purchase_id'));
        }

        $selectedSupplierId = $request->input('supplier_id');
        $jobOrderId = $request->input('job_order_id');
        $unbilledSublets = collect();

        if ($selectedSupplierId) {
            $unbilledSublets = $this->queryUnbilledSublets((int) $selectedSupplierId, $jobOrderId ? (int) $jobOrderId : null);
        } elseif ($jobOrderId) {
            $firstUnbilled = JobOrderSublet::where('job_order_id', (int) $jobOrderId)
                ->where('status', '!=', 'cancelled')
                ->whereDoesntHave('activeBillItem')
                ->first();
            if ($firstUnbilled) {
                $selectedSupplierId = $firstUnbilled->supplier_id;
                $unbilledSublets = $this->queryUnbilledSublets((int) $selectedSupplierId, (int) $jobOrderId);
            }
        }

        return view('bills.create', compact(
            'sourceType',
            'unbilledPurchases',
            'subletVendors',
            'selectedPurchase',
            'selectedSupplierId',
            'jobOrderId',
            'unbilledSublets'
        ));
    }

    public function createFromPurchase(Purchase $purchase)
    {
        if ($purchase->isBilled()) {
            return redirect()->route('bills.show', $purchase->activeBillItem->bill_id)
                ->with('info', 'PO ini sudah memiliki tagihan aktif.');
        }

        if ($purchase->status === 'cancelled') {
            return redirect()->route('purchases.show', $purchase->id)
                ->with('error', 'PO yang sudah dibatalkan tidak dapat dibuatkan tagihan.');
        }

        return redirect()->route('bills.create', [
            'source_type' => 'purchase',
            'purchase_id' => $purchase->id,
        ]);
    }

    public function createFromSublets(Request $request)
    {
        return redirect()->route('bills.create', array_filter([
            'source_type' => 'sublet',
            'supplier_id' => $request->input('supplier_id'),
            'job_order_id' => $request->input('job_order_id'),
        ]));
    }

    public function unbilledSublets(Supplier $supplier, Request $request)
    {
        $jobOrderId = $request->filled('job_order_id') ? (int) $request->input('job_order_id') : null;
        $sublets = $this->queryUnbilledSublets($supplier->id, $jobOrderId);

        return response()->json($sublets->map(function (JobOrderSublet $sublet) {
            return [
                'id' => $sublet->id,
                'job_order_id' => $sublet->job_order_id,
                'wo_number' => $sublet->jobOrder->unique_id ?? '-',
                'service_name' => $sublet->service_name,
                'quantity' => (float) $sublet->quantity,
                'vendor_cost' => (float) $sublet->vendor_cost,
                'vendor_total' => (float) $sublet->vendor_total,
                'status' => $sublet->status,
            ];
        })->values());
    }

    public function store(Request $request, PaymentTermService $termService, CashTransactionService $cashService)
    {
        $validated = $request->validate([
            'source_type' => 'required|in:purchase,sublet',
            'purchase_id' => 'nullable|required_if:source_type,purchase|integer|exists:purchases,id',
            'supplier_id' => 'nullable|required_if:source_type,sublet|integer|exists:suppliers,id',
            'sublet_ids' => 'nullable|required_if:source_type,sublet|array|min:1',
            'sublet_ids.*' => 'required|integer|distinct',
            'supplier_invoice_number' => 'nullable|string|max:255',
            'bill_date' => 'required|date',
            'payment_type' => 'required|in:cash,tempo,installment',
            'due_date' => 'nullable|required_if:payment_type,tempo|date',
            'terms' => 'nullable|required_if:payment_type,installment|array|min:2',
            'pay_now' => 'nullable|boolean',
            'payment_method' => 'nullable|required_if:pay_now,1|in:cash,bank_transfer,qris,other',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|max:5120',
        ], [
            'due_date.required_if' => 'Tanggal jatuh tempo wajib diisi untuk pembayaran Tempo.',
            'terms.required_if' => 'Jadwal tahapan wajib diisi untuk pembayaran Bertahap.',
            'terms.min' => 'Pembayaran bertahap minimal memiliki 2 tahapan.',
        ]);

        $attachmentPath = null;
        $originalFilename = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('bills', 'public');
            $originalFilename = $request->file('attachment')->getClientOriginalName();
        }

        $dueDate = $validated['due_date'] ?? null;
        if ($validated['payment_type'] === 'installment' && empty($dueDate)) {
            $dueDate = collect($request->input('terms', []))
                ->pluck('due_date')
                ->filter()
                ->sort()
                ->values()
                ->last();
        }

        $bill = DB::transaction(function () use ($request, $validated, $dueDate, $attachmentPath, $originalFilename, $termService, $cashService) {
            $itemsToCreate = [];

            if ($validated['source_type'] === 'purchase') {
                $purchase = Purchase::query()->lockForUpdate()->findOrFail($validated['purchase_id']);

                if ($purchase->status === 'cancelled') {
                    throw ValidationException::withMessages([
                        'purchase_id' => 'PO yang sudah dibatalkan tidak dapat dibuatkan tagihan.',
                    ]);
                }
                if ($purchase->isBilled()) {
                    throw ValidationException::withMessages([
                        'purchase_id' => 'PO ini sudah memiliki tagihan aktif.',
                    ]);
                }

                $supplierId = $purchase->supplier_id;
                $total = round((float) $purchase->total, 2);
                $itemsToCreate[] = [
                    'item_type' => 'purchase',
                    'item_id' => $purchase->id,
                    'description' => 'PO ' . ($purchase->invoice_number ?: '#' . $purchase->id),
                    'amount' => $total,
                ];
            } else {
                $supplierId = (int) $validated['supplier_id'];
                $subletIds = array_values(array_map('intval', $validated['sublet_ids']));
                $sublets = JobOrderSublet::with('jobOrder')
                    ->lockForUpdate()
                    ->whereIn('id', $subletIds)
                    ->get();

                if ($sublets->count() !== count($subletIds)) {
                    throw ValidationException::withMessages([
                        'sublet_ids' => 'Sebagian item sublet tidak ditemukan.',
                    ]);
                }

                $total = 0.0;
                foreach ($sublets as $sublet) {
                    if ((int) $sublet->supplier_id !== $supplierId) {
                        throw ValidationException::withMessages([
                            'sublet_ids' => "Sublet \"{$sublet->service_name}\" bukan milik vendor yang dipilih.",
                        ]);
                    }
                    if ($sublet->status === 'cancelled') {
                        throw ValidationException::withMessages([
                            'sublet_ids' => "Sublet \"{$sublet->service_name}\" sudah dibatalkan dan tidak dapat ditagihkan.",
                        ]);
                    }
                    if ($sublet->isBilled()) {
                        throw ValidationException::withMessages([
                            'sublet_ids' => "Sublet \"{$sublet->service_name}\" sudah masuk ke tagihan aktif lain.",
                        ]);
                    }

                    $amount = round((float) $sublet->vendor_total, 2);
                    $total += $amount;
                    $woNumber = $sublet->jobOrder->unique_id ?? ('WO #' . $sublet->job_order_id);
                    $itemsToCreate[] = [
                        'item_type' => 'sublet',
                        'item_id' => $sublet->id,
                        'description' => "{$sublet->service_name} ({$woNumber})",
                        'amount' => $amount,
                    ];
                }
                $total = round($total, 2);
            }

            $bill = Bill::create([
                'source_type' => $validated['source_type'],
                'supplier_id' => $supplierId,
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'bill_date' => $validated['bill_date'],
                'due_date' => $dueDate,
                'payment_type' => $validated['payment_type'],
                'total' => $total,
                'paid_amount' => 0,
                'status' => 'unpaid',
                'notes' => $validated['notes'] ?? null,
                'attachment' => $attachmentPath,
                'original_filename' => $originalFilename,
                'created_by' => auth()->id(),
            ]);

            foreach ($itemsToCreate as $item) {
                BillItem::create(array_merge($item, ['bill_id' => $bill->id]));
            }

            $termService->syncTerms(
                $bill,
                $validated['payment_type'],
                $total,
                $request->input('terms', [])
            );

            if ($validated['payment_type'] === 'cash' && $request->boolean('pay_now')) {
                $cashService->recordCashOut([
                    'reference_type' => 'bill',
                    'reference_id' => $bill->id,
                    'transaction_date' => $validated['bill_date'],
                    'payment_method' => $validated['payment_method'] ?? 'cash',
                    'amount' => $total,
                    'description' => 'Pembayaran tunai Tagihan ' . $bill->bill_number,
                ]);
            }

            return $bill;
        });

        return redirect()->route('bills.show', $bill->id)
            ->with('success', 'Tagihan berhasil dibuat.');
    }

    public function show(Bill $bill)
    {
        $bill->load(['supplier', 'items', 'paymentTerms', 'cashTransactions.paymentTerm', 'creator']);
        return view('bills.show', compact('bill'));
    }

    public function edit(Bill $bill)
    {
        if ($bill->hasPayments() || $bill->status !== 'unpaid') {
            return redirect()->route('bills.show', $bill->id)
                ->with('error', 'Tagihan yang sudah memiliki pembayaran tidak dapat diedit.');
        }

        $bill->load(['supplier', 'items', 'paymentTerms']);
        return view('bills.edit', compact('bill'));
    }

    public function update(Request $request, Bill $bill, PaymentTermService $termService)
    {
        if ($bill->hasPayments() || $bill->status !== 'unpaid') {
            return redirect()->route('bills.show', $bill->id)
                ->with('error', 'Tagihan yang sudah memiliki pembayaran tidak dapat diedit.');
        }

        $validated = $request->validate([
            'supplier_invoice_number' => 'nullable|string|max:255',
            'bill_date' => 'required|date',
            'payment_type' => 'required|in:cash,tempo,installment',
            'due_date' => 'nullable|required_if:payment_type,tempo|date',
            'terms' => 'nullable|required_if:payment_type,installment|array|min:2',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|max:5120',
        ]);

        $dueDate = $validated['due_date'] ?? null;
        if ($validated['payment_type'] === 'installment' && empty($dueDate)) {
            $dueDate = collect($request->input('terms', []))
                ->pluck('due_date')
                ->filter()
                ->sort()
                ->values()
                ->last();
        }

        DB::transaction(function () use ($request, $bill, $validated, $dueDate, $termService) {
            $payload = [
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'bill_date' => $validated['bill_date'],
                'payment_type' => $validated['payment_type'],
                'due_date' => $dueDate,
                'notes' => $validated['notes'] ?? null,
            ];

            if ($request->hasFile('attachment')) {
                if ($bill->attachment && Storage::disk('public')->exists($bill->attachment)) {
                    Storage::disk('public')->delete($bill->attachment);
                }
                $payload['attachment'] = $request->file('attachment')->store('bills', 'public');
                $payload['original_filename'] = $request->file('attachment')->getClientOriginalName();
            }

            $bill->update($payload);

            $termService->syncTerms(
                $bill,
                $validated['payment_type'],
                (float) $bill->total,
                $request->input('terms', [])
            );
        });

        return redirect()->route('bills.show', $bill->id)
            ->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function destroy(Bill $bill)
    {
        if ($bill->status === 'paid' || $bill->hasPayments()) {
            return redirect()->back()
                ->with('error', 'Tagihan yang sudah memiliki pembayaran tidak dapat dihapus. Batalkan transaksi kas terlebih dahulu.');
        }

        $bill->delete();

        return redirect()->route('bills.index')
            ->with('success', 'Tagihan berhasil dihapus.');
    }

    private function queryUnbilledSublets(int $supplierId, ?int $jobOrderId = null)
    {
        return JobOrderSublet::with('jobOrder')
            ->where('supplier_id', $supplierId)
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('activeBillItem')
            ->when($jobOrderId, fn ($q) => $q->where('job_order_id', $jobOrderId))
            ->orderByDesc('id')
            ->get();
    }
}
