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
                ->with('customer')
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
                $invoices->orderBy('date', 'DESC');
            }

            return DataTables::of($invoices)
                ->addIndexColumn()
                ->addColumn('date', function ($invoice) {
                    return $invoice->date->format('d-M-Y');
                })
                ->addColumn('action', function ($invoice) {
                    $action = '';
                    $action .= '<div class="flex justify-end space-x-2">';
                    $action .= '<a href="' . route('invoices.show', $invoice->id) . '" class="text-blue-500 hover:text-blue-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </a>';
                    if ($invoice->status == 'unpaid') {
                        $action .= '<a href="' . route('invoices.edit', $invoice->id) . '" class="text-yellow-500 hover:text-yellow-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </a>';
                    }
                    $action .= '<a href="' . route('invoices.duplicate', $invoice->id) . '" class="text-green-500 hover:text-green-600" title="Duplikat Invoice">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                            </svg>
                        </a>';
                    $action .=  '<a href="' . route('invoices.print', $invoice->id) . '" target="_blank" class="text-red-500 hover:text-red-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                        </a>';
                    $action .= '<button type="button" class="delete-invoice text-red-600 hover:text-red-700" data-id="' . $invoice->id . '" data-unique="' . e($invoice->unique_id) . '" title="Hapus Invoice">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>';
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
                ->with('customer')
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
                ->where('invoices.tipe', 'sales')
                ->whereNull('invoices.deleted_at');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services')
                ->whereNull('invoices.deleted_at');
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
                ->where('invoices.tipe', 'sales')
                ->whereNull('invoices.deleted_at');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services')
                ->whereNull('invoices.deleted_at');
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
                ->where('invoices.tipe', 'sales')
                ->whereNull('invoices.deleted_at');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services')
                ->whereNull('invoices.deleted_at');
        })->where('status', 'completed')->get();
        return view('invoices.createFrom', [
            'type' => 'services',
            'reference' => $jobOrder,
            'customers' => Customer::all(),
            'sales' => $sales,
            'jobOrders' => $workOrders,
        ]);
    }

    public function duplicate(Invoice $invoice)
    {
        $reference = $invoice->reference;
        $customer = $invoice->customer;

        $sales = Sales::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'sales.id')
                ->where('invoices.tipe', 'sales')
                ->whereNull('invoices.deleted_at');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services')
                ->whereNull('invoices.deleted_at');
        })->where('status', 'completed')->get();

        return view('invoices.create', [
            'type' => $invoice->tipe,
            'reference' => $reference,
            'customer' => $customer,
            'sales' => $sales,
            'jobOrders' => $workOrders,
            'source' => $invoice,
        ]);
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();

        return redirect()->route('invoices.index')
            ->with('success', 'Invoice berhasil dihapus');
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $validated = $request->validate([
            'tipe' => 'required|in:sales,services',
            'reference_id' => 'required',
            'customer_id' => 'required|exists:customers,id',
            'diskon_value' => 'nullable|numeric|min:0',
            'status' => 'required',
            'date' => 'required',
            'duplicate_from' => 'nullable|exists:invoices,id',
        ]);

        $source = $request->filled('duplicate_from')
            ? Invoice::find($request->input('duplicate_from'))
            : null;

        if ($source) {
            $validated['subtotal'] = $source->subtotal;
            $validated['diskon_unit'] = $source->diskon_unit ?? 'nominal';
            $validated['diskon_value'] = $source->diskon_value ?? 0;
            $validated['total'] = $source->total;
        } elseif ($validated['tipe'] === 'sales') {
            $sale = Sales::findOrFail($validated['reference_id']);
            $validated['subtotal'] = $sale->subtotal;
            $validated['total'] = $sale->total;
        } else {
            $jobOrder = JobOrder::findOrFail($validated['reference_id']);
            $validated['subtotal'] = $jobOrder->subtotal;
            $validated['total'] = $jobOrder->total;
        }

        $customer = Customer::find($validated['customer_id']);

        $invoice = Invoice::create([
            'tipe' => $validated['tipe'],
            'reference_id' => $validated['reference_id'],
            'status' => $validated['status'],
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_address' => $customer->address ?? '',
            'subtotal' => $validated['subtotal'],
            'diskon_unit' => $validated['diskon_unit'] ?? 'nominal',
            'diskon_value' => $validated['diskon_value'] ?? 0,
            'total' => $validated['total'],
            'date' => $validated['date'],
        ]);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Invoice berhasil dibuat');
    }

    public function show(Invoice $invoice)
    {

        return view('invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice)
    {
        $reference = $invoice->reference;
        $customer = $invoice->customer;

        $sales = Sales::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'sales.id')
                ->where('invoices.tipe', 'sales')
                ->whereNull('invoices.deleted_at');
        })->get();

        $workOrders = JobOrder::whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('invoices')
                ->whereColumn('invoices.reference_id', 'job_orders.id')
                ->where('invoices.tipe', 'services')
                ->whereNull('invoices.deleted_at');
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

    public function update(Request $request, Invoice $invoice)
    {

        $validated = $request->validate([
            'reference_id' => 'required',
            'customer_id' => 'required|exists:customers,id',
            'subtotal' => 'required|numeric',
            'diskon_unit' => 'nullable|in:percentage,nominal',
            'diskon_value' => 'nullable|numeric',
            'total' => 'required|numeric',
            'status' => 'required|in:paid,unpaid'
        ]);

        $customer = Customer::find($validated['customer_id']);

        $invoice->update([
            'reference_id' => $validated['reference_id'],
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_address' => $customer->address,
            'status' => $validated['status'],
            'subtotal' => $validated['subtotal'],
            'diskon_unit' => $validated['diskon_unit'],
            'diskon_value' => $validated['diskon_value'] ?? 0,
            'total' => $validated['total'],
        ]);

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice berhasil diperbarui');
    }
    public function status(Request $request, $id)
    {

        $validated = $request->validate([
            'status' => 'required|in:paid,unpaid'
        ]);

        $invoice = Invoice::find($id);

        $invoice->update([
            'status' => $validated['status'],
        ]);

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Invoice berhasil diperbarui');
    }

    public function print(string $id)
    {

        $invoice = Invoice::with('reference')->find($id);
        if ($invoice->tipe == 'services') {
            $item = $invoice->reference()->with('orderItems')->get()->first()->orderItems;
            // dd($item);
        } else {
            $item = $invoice->reference()->with('items')->get()->first()->items;
        }
        $data['unique_id'] = $invoice->unique_id;
        $data['tanggal'] = $invoice->created_at->format('d/m/Y');
        $data['customer_name'] = $invoice->customer_name;
        $data['type'] = 'INVOICE';

        // $pdf = Pdf::loadView('invoices.print', compact('invoice'));
        // return $pdf->stream('invoice-' . $invoice->unique_id . '.pdf');
        return view('invoices.print', compact('invoice', 'item', 'data'));
    }
}
