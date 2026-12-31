<?php

namespace App\Http\Controllers;

use App\Models\Sales;
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\JobOrder;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Services\CashTransactionService;
use App\Services\PaymentTermService;
use App\Services\ReminderWebhookService;
use Yajra\DataTables\Facades\DataTables;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {

            $columnOrder = [
                '0' => 'created_at',
                '2' => 'date',
                '5' => 'total',
            ];

            $invoices = Invoice::query()
                ->with(['customer', 'cashTransactions'])
                ->select(['invoices.*']);


            // Filter by date range
            if ($request->has('date_range') && !empty($request->date_range)) {
                $dates = explode(' - ', $request->date_range);
                $startDate = date('Y-m-d', strtotime($dates[0]));
                $endDate = date('Y-m-d', strtotime($dates[1]));

                $invoices->whereBetween('invoices.date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            }

            // Filter by type
            if ($request->has('type') && !empty($request->type)) {
                $invoices->where('tipe', $request->type);
            }

            // Filter by status
            if ($request->has('status') && !empty($request->status)) {
                $invoices->where('status', $request->status);
            }

            if ($request->has('order')) {
                foreach ($request->order as $key => $order) {
                    $invoices->orderBy($columnOrder[$order['column']], $order['dir']);
                }
            } else {
                $invoices->orderBy('date', 'DESC')->orderByDesc('id');
            }

            return DataTables::of($invoices)
                ->addIndexColumn()
                ->addColumn('date', function ($invoice) {
                    return $invoice->date->format('d-M-Y');
                })
                ->addColumn('payment_type_label', function ($invoice) {
                    return match ($invoice->payment_type) {
                        'tempo' => 'Tempo',
                        'installment' => 'Bertahap',
                        default => 'Cash',
                    };
                })
                ->addColumn('paid_amount_formatted', function ($invoice) {
                    return 'Rp ' . number_format((float) $invoice->paid_amount, 0, ',', '.');
                })
                ->addColumn('remaining_amount_formatted', function ($invoice) {
                    return 'Rp ' . number_format($invoice->remaining_amount, 0, ',', '.');
                })
                ->addColumn('due_date_formatted', function ($invoice) {
                    return $invoice->due_date ? $invoice->due_date->format('d-M-Y') : '-';
                })
                ->addColumn('action', function ($invoice) {
                    $hasPayments = $invoice->hasPayments();
                    $action = '';
                    $action .= '<div class="flex justify-end space-x-2">';
                    $action .= '<a href="' . route('invoices.show', $invoice->id) . '" class="text-blue-500 hover:text-blue-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </a>';
                    if ($invoice->status === 'unpaid' && !$hasPayments) {
                        $action .= '<a href="' . route('invoices.edit', $invoice->id) . '" class="text-yellow-500 hover:text-yellow-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </a>';
                    }
                    $action .=  '<a href="' . route('invoices.print', $invoice->id) . '" target="_blank" class="text-red-500 hover:text-red-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                        </a>';
                    if ($invoice->status !== 'paid' && !$hasPayments) {
                        $action .= '<form action="' . route('invoices.destroy', $invoice->id) . '" method="POST" class="inline" onsubmit="return confirm(\'Hapus invoice ini?\')">
                            <input type="hidden" name="_token" value="' . csrf_token() . '">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="text-gray-400 hover:text-red-500">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>';
                    }
                    $action .= '</div>';
                    return $action;
                })
                ->rawColumns(['action'])
                ->toJson();
        }

        return view('invoices.index');
    }

    public function data(Request $request)
    {
        try {
            $invoices = Invoice::query()
                ->with(['customer', 'cashTransactions'])
                ->select(['invoices.*']);


            // // Filter by date range
            // if ($request->has('date_range') && !empty($request->date_range)) {
            //     $dates = explode(' - ', $request->date_range);
            //     $startDate = date('Y-m-d', strtotime($dates[0]));
            //     $endDate = date('Y-m-d', strtotime($dates[1]));

            //     $invoices->whereBetween('invoices.date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            // }

            // // Filter by type
            // if ($request->has('type') && !empty($request->type)) {
            //     $invoices->where('tipe', $request->type);
            // }

            // // Filter by status
            // if ($request->has('status') && !empty($request->status)) {
            //     $invoices->where('status', $request->status);
            // }

            $invoices->orderByDesc('date')->orderByDesc('id');

            return DataTables::of($invoices)
                ->addIndexColumn()
                ->addColumn('date', function ($invoice) {
                    return $invoice->date->format('d-M-Y');
                })
                ->addColumn('action', function ($invoice) {
                    return '
                <div class="flex justify-end space-x-2">
                    <a href="' . route('invoices.show', $invoice->id) . '" class="text-blue-500 hover:text-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </a>
                    <a href="' . route('invoices.edit', $invoice->id) . '" class="text-yellow-500 hover:text-yellow-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                    </a>
                    <a href="' . route('invoices.print', $invoice->id) . '" target="_blank" class="text-red-500 hover:text-red-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                    </a>
                </div>
            ';
                })
                ->rawColumns(['action'])
                ->toJson();
        } catch (\Throwable $th) {
            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Terjadi kesalahan saat memuat data'
            ]);
        }
    }

    public function create(Request $request)
    {
        $type = $request->query('type');
        $referenceId = $request->query('reference_id');


        $reference = null;
        $customer = null;

        if ($type && $referenceId) {
            if ($type === 'sales') {
                $reference = Sales::with(['customer', 'items.product'])->where('unique_id', $referenceId)->first();
            } else {
                $reference = JobOrder::with(['customerVehicle.customer', 'customerVehicle.vehicle', 'items.product'])
                    ->where('unique_id', $referenceId)
                    ->first();
            }

            if ($reference) {
                $customer = $type === 'sales'
                    ? $reference->customer
                    : $reference->customerVehicle->customer;
            }
        }

        $sales = Sales::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'sales.id')
                ->where('invoices.tipe', 'sales');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services');
        })->where('status', 'completed')->get();



        return view('invoices.create', [
            'type' => $type,
            'reference' => $reference,
            'customer' => $customer,
            'sales' => $sales,
            'jobOrders' => $workOrders,
        ]);
    }

    public function createFromSale(Sales $sale)
    {
        $sales = Sales::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'sales.id')
                ->where('invoices.tipe', 'sales');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services');
        })->where('status', 'completed')->get();
        return view('invoices.createFrom', [
            'type' => 'sales',
            'reference' => $sale,
            'customers' => Customer::all(),
            'sales' => $sales,
            'jobOrders' => $workOrders,
        ]);
    }

    public function createFromService(JobOrder $jobOrder)
    {
        $sales = Sales::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'sales.id')
                ->where('invoices.tipe', 'sales');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services');
        })->where('status', 'completed')->get();
        return view('invoices.createFrom', [
            'type' => 'services',
            'reference' => $jobOrder,
            'customers' => Customer::all(),
            'sales' => $sales,
            'jobOrders' => $workOrders,
        ]);
    }

    public function store(Request $request, PaymentTermService $termService, CashTransactionService $cashService)
    {
        $validated = $request->validate([
            'tipe' => 'required|in:sales,services',
            'reference_id' => 'required|integer',
            'customer_id' => 'required|exists:customers,id',
            'diskon_value' => 'nullable|numeric|min:0',
            'date' => 'required|date',
            'payment_type' => 'required|in:cash,tempo,installment',
            'due_date' => 'nullable|required_if:payment_type,tempo|date',
            'terms' => 'nullable|required_if:payment_type,installment|array|min:2',
            'pay_now' => 'nullable|boolean',
            'payment_method' => 'nullable|required_if:pay_now,1|in:cash,bank_transfer,qris,other',
        ], [
            'due_date.required_if' => 'Tanggal jatuh tempo wajib diisi untuk pembayaran Tempo.',
            'terms.required_if' => 'Jadwal tahapan wajib diisi untuk pembayaran Bertahap.',
            'terms.min' => 'Pembayaran bertahap minimal memiliki 2 tahapan.',
        ]);

        if ($validated['tipe'] === 'sales') {
            $sale = Sales::findOrFail($validated['reference_id']);
            $subtotal = (float) $sale->subtotal;
            $total = (float) $sale->total;
            $diskonValue = (float) ($sale->diskon_value ?? 0);
        } else {
            $jobOrder = JobOrder::findOrFail($validated['reference_id']);
            $subtotal = (float) $jobOrder->subtotal;
            $total = (float) $jobOrder->total;
            $diskonValue = (float) ($jobOrder->diskon_value ?? 0);
        }

        $dueDate = $validated['due_date'] ?? null;
        if ($validated['payment_type'] === 'installment' && empty($dueDate)) {
            $termDueDates = collect($request->input('terms', []))
                ->pluck('due_date')
                ->filter()
                ->sort()
                ->values();
            $dueDate = $termDueDates->last();
        }

        $customer = Customer::findOrFail($validated['customer_id']);

        $invoice = DB::transaction(function () use ($request, $validated, $customer, $subtotal, $total, $diskonValue, $dueDate, $termService, $cashService) {
            $invoice = Invoice::create([
                'tipe' => $validated['tipe'],
                'reference_id' => $validated['reference_id'],
                'status' => 'unpaid',
                'payment_type' => $validated['payment_type'],
                'due_date' => $dueDate,
                'paid_amount' => 0,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_address' => $customer->address ?? '',
                'subtotal' => $subtotal,
                'diskon_unit' => 'nominal',
                'diskon_value' => $diskonValue,
                'total' => $total,
                'date' => $validated['date'],
            ]);

            $termService->syncTerms(
                $invoice,
                $validated['payment_type'],
                $total,
                $request->input('terms', [])
            );

            if ($validated['payment_type'] === 'cash' && $request->boolean('pay_now')) {
                $cashService->recordCashIn([
                    'reference_id' => $invoice->id,
                    'transaction_date' => $validated['date'],
                    'payment_method' => $validated['payment_method'] ?? 'cash',
                    'amount' => $total,
                    'description' => 'Pembayaran tunai Invoice ' . $invoice->unique_id,
                ]);
            }

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Invoice berhasil dibuat');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'paymentTerms', 'cashTransactions.paymentTerm']);

        $reference = null;
        if ($invoice->tipe === 'services') {
            $reference = $invoice->jobOrder()->with(['orderItems.product', 'sublets'])->first();
        } else {
            $reference = $invoice->sale()->with(['items.product'])->first();
        }

        return view('invoices.show', compact('invoice', 'reference'));
    }

    public function edit(Invoice $invoice)
    {
        if ($invoice->hasPayments() || $invoice->status !== 'unpaid') {
            return redirect()->route('invoices.show', $invoice->id)
                ->with('error', 'Invoice yang sudah memiliki pembayaran tidak dapat diedit.');
        }

        $invoice->load('paymentTerms');
        $reference = $invoice->reference;
        $customer = $invoice->customer;

        $sales = Sales::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'sales.id')
                ->where('invoices.tipe', 'sales');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services');
        })->where('status', 'completed')->get();


        return view('invoices.edit', [
            'invoice' => $invoice,
            'reference' => $reference,
            'customer' => $customer,
            'type' => $invoice->tipe,
            'sales' => $sales,
            'jobOrders' => $workOrders,
        ]);
    }

    public function update(Request $request, Invoice $invoice, PaymentTermService $termService)
    {
        if ($invoice->hasPayments() || $invoice->status !== 'unpaid') {
            return redirect()->route('invoices.show', $invoice->id)
                ->with('error', 'Invoice yang sudah memiliki pembayaran tidak dapat diedit.');
        }

        $validated = $request->validate([
            'reference_id' => 'required|integer',
            'customer_id' => 'required|exists:customers,id',
            'date' => 'nullable|date',
            'subtotal' => 'required|numeric',
            'diskon_unit' => 'nullable|in:percentage,nominal',
            'diskon_value' => 'nullable|numeric',
            'total' => 'required|numeric',
            'payment_type' => 'required|in:cash,tempo,installment',
            'due_date' => 'nullable|required_if:payment_type,tempo|date',
            'terms' => 'nullable|required_if:payment_type,installment|array|min:2',
        ], [
            'due_date.required_if' => 'Tanggal jatuh tempo wajib diisi untuk pembayaran Tempo.',
            'terms.required_if' => 'Jadwal tahapan wajib diisi untuk pembayaran Bertahap.',
            'terms.min' => 'Pembayaran bertahap minimal memiliki 2 tahapan.',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);

        $dueDate = $validated['due_date'] ?? null;
        if ($validated['payment_type'] === 'installment' && empty($dueDate)) {
            $termDueDates = collect($request->input('terms', []))
                ->pluck('due_date')
                ->filter()
                ->sort()
                ->values();
            $dueDate = $termDueDates->last();
        }

        DB::transaction(function () use ($request, $invoice, $validated, $customer, $dueDate, $termService) {
            $invoice->update([
                'reference_id' => $validated['reference_id'],
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_address' => $customer->address ?? '',
                'date' => $validated['date'] ?? $invoice->date,
                'payment_type' => $validated['payment_type'],
                'due_date' => $dueDate,
                'status' => 'unpaid',
                'paid_amount' => 0,
                'subtotal' => $validated['subtotal'],
                'diskon_unit' => $validated['diskon_unit'] ?? 'nominal',
                'diskon_value' => $validated['diskon_value'] ?? 0,
                'total' => $validated['total'],
            ]);

            $termService->syncTerms(
                $invoice,
                $validated['payment_type'],
                (float) $validated['total'],
                $request->input('terms', [])
            );
        });

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice berhasil diperbarui');
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->status === 'paid' || $invoice->hasPayments()) {
            return redirect()->back()
                ->with('error', 'Invoice yang sudah memiliki pembayaran tidak dapat dihapus. Batalkan transaksi kas terlebih dahulu.');
        }

        $invoice->delete();

        return redirect()->route('invoices.index')
            ->with('success', 'Invoice berhasil dihapus');
    }

    public function status(Request $request, $id)
    {
        return redirect()->route('invoices.show', $id)
            ->with('error', 'Status lunas tidak dapat diubah manual. Silakan catat pembayaran melalui menu Cash IN.');
    }

    public function print(string $id)
    {
        $invoice = Invoice::with(['customer', 'paymentTerms'])->findOrFail($id);
        if ($invoice->tipe === 'services') {
            $reference = $invoice->jobOrder()->with([
                'orderItems.product',
                'sublets',
                'breakdowns',
                'customerVehicle.vehicle',
            ])->first();
            $item = $reference?->orderItems ?? collect();
        } else {
            $reference = $invoice->sale()->with('items.product')->first();
            $item = $reference?->items ?? collect();
        }
        $data['unique_id'] = $invoice->unique_id;
        $data['tanggal'] = $invoice->created_at->format('d/m/Y');
        $data['customer_name'] = $invoice->customer_name;
        $data['type'] = 'INVOICE';

        return view('invoices.print', compact('invoice', 'item', 'data', 'reference'));
    }

    private function sendInvoicePaidWebhook(Invoice $invoice)
    {
        $jobOrder = $invoice->reference;
        if (!$jobOrder || !$jobOrder instanceof JobOrder) {
            return;
        }
        app(ReminderWebhookService::class)->sendJobOrder(
            $jobOrder,
            $invoice->customer_name,
            $invoice->customer?->phone,
            'Webhook invoice paid failed',
            'After Service'
        );
    }
}
