<?php

namespace App\Http\Controllers;

use App\Models\Sales;
use App\Models\Supply;
use App\Models\Product;
use App\Models\JobOrder;
use App\Models\Supplier;
use App\Models\OrderItem;
use App\Models\SupplyItem;
use App\Models\MovementItem;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

class SupplyController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $supplies = Supply::with(['salesOrder', 'salesOrder.items', 'jobOrder.customerVehicle.customer', 'jobOrder.customerVehicle.vehicle', 'creator'])
                ->select('supplies.*')
                ->orderByDesc('supplies.id');

            return DataTables::of($supplies)
                ->addIndexColumn()
                ->addColumn('job_order', function ($supply) {
                    // echo json_encode($supply->jobOrder);
                    if ($supply->jobOrder != null) {
                        return '#' . $supply->jobOrder->unique_id ?? '-' . '<br>' .
                            '<span class="text-gray-400">' . $supply->jobOrder->customerVehicle->vehicle->merk . ' ' . $supply->jobOrder->customerVehicle->vehicle->tipe . '</span>';
                    } else {
                        return '#' . $supply->salesOrder->unique_id ?? '-';
                    }
                })
                ->addColumn('count_part', function ($supply) {
                    return '<span class="text-gray-400">' . $supply->items()->count() . '</span>';
                })
                ->addColumn('created_at', function ($supply) {
                    return '<span class="text-gray-400">' . $supply->created_at->format('d-m-Y') . '</span>';
                })
                ->addColumn('created_by', function ($supply) {
                    return '<span class="text-gray-400">' . $supply->creator->name . '</span>';
                })
                ->addColumn('status_badge', function ($supply) {
                    $statusClasses = [
                        'pending' => 'bg-yellow-500 text-white',
                        'processed' => 'bg-blue-500 text-white',
                        'completed' => 'bg-green-500 text-white',
                        'cancelled' => 'bg-red-500 text-white',
                    ];
                    return '<span class="px-2 py-1 rounded-full text-xs ' . $statusClasses[$supply->status] . '">' .
                        ucfirst($supply->status) .
                        '</span>';
                })
                ->addColumn('action', function ($supply) {
                    $items = [
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('supplies.show', $supply->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                    ];

                    if ($supply->status == 'pending' || $supply->status == 'processed') {
                        $items[] = [
                            'type' => 'link',
                            'label' => 'Penuhi',
                            'href' => route('supplies.fulfill', $supply->id),
                            'color' => 'green',
                            'icon' => 'check',
                        ];
                    }

                    $items[] = [
                        'type' => 'link',
                        'label' => 'Hapus',
                        'href' => route('supplies.destroy', $supply->id),
                        'class' => 'delete-btn',
                        'color' => 'red',
                        'icon' => 'trash',
                    ];

                    return ActionDropdown::render($items);
                })
                ->rawColumns(['job_order', 'count_part', 'created_at', 'created_by', 'status_badge', 'action'])
                ->make(true);
        }

        return view('supplies.index');
    }

    public function supplyDatatable(Request $request)
    {
        $supplies = Supply::with(['jobOrder.customerVehicle.customer', 'items', 'items.product', 'jobOrder.customerVehicle.vehicle', 'creator'])
            ->select('supplies.*')
            ->orderByDesc('supplies.id');

        return DataTables::of($supplies)
            ->addIndexColumn()
            ->addColumn('job_order_unique', function ($supply) {
                if ($supply->jobOrder != null) {
                    return '#' . $supply->jobOrder->unique_id ?? '-' . '<br>' .
                        '<span class="text-gray-400">' . $supply->jobOrder->customerVehicle->vehicle->merk . ' ' . $supply->jobOrder->customerVehicle->vehicle->tipe . '</span>';
                } else {
                    return '#' . $supply->salesOrder->unique_id;
                }
            })
            ->addColumn('count_part', function ($supply) {
                return '<span class="text-gray-400">' . $supply->items()->count() . '</span>';
            })
            ->addColumn('created_at', function ($supply) {
                return '<span class="text-gray-400">' . $supply->created_at->format('d-m-Y') . '</span>';
            })
            ->addColumn('created_by', function ($supply) {
                return '<span class="text-gray-400">' . $supply->creator->name . '</span>';
            })
            ->addColumn('created_at', function ($supply) {
                return '<span class="text-gray-400">' . $supply->created_at->format('d-m-Y') . '</span>';
            })
            ->addColumn('status_badge', function ($supply) {
                $statusClasses = [
                    'pending' => 'bg-yellow-500 text-white',
                    'processed' => 'bg-blue-500 text-white',
                    'completed' => 'bg-green-500 text-white',
                    'cancelled' => 'bg-red-500 text-white',
                ];
                return '<span class="px-2 py-1 rounded-full text-xs ' . $statusClasses[$supply->status] . '">' .
                    ucfirst($supply->status) .
                    '</span>';
            })
            ->rawColumns(['job_order_unique', 'count_part', 'created_at', 'created_by', 'status_badge', 'action'])
            ->make(true);
    }

    public function createFromJobOrder($jobOrderId)
    {

        $supplies = Supply::where('job_order_id', $jobOrderId)->get()->first();

        if ($supplies) {
            return redirect()->route('supplies.show', $supplies->id);
        }

        $jobOrder = JobOrder::with(['customerVehicle.customer', 'customerVehicle.vehicle', 'sparepart', 'sparepart.supplyItem', 'sparepart.product'])
            ->findOrFail($jobOrderId);



        $type = 'wo';

        $suppliers = Supplier::all();

        return view('supplies.create', compact('jobOrder', 'suppliers', 'type'));
    }
    public function createFromSales($salesId)
    {


        $supplies = Supply::where('sales_id', $salesId)->get()->first();
        if ($supplies) {
            return redirect()->route('supplies.fulfill', $supplies->id);
        }

        $salesOrder = Sales::with('customer')->find($salesId);

        // dd($jobOrder->sparepart);
        $type = 'sales';

        $suppliers = Supplier::all();

        return view('supplies.create', compact('salesOrder', 'suppliers', 'type'));
    }

    public function store(Request $request)
    {
        if ($request->filled('sales_id') && !auth()->user()->can('manage inventory')) {
            abort(403, 'Anda hanya dapat membuat permintaan supply dari job order.');
        }

        if ($request->has('sales_id')) {
            return $this->storeSO($request);
        } else {
            return $this->storeWO($request);
        }
    }

    private function storeSO(Request $request)
    {

        $validated = $request->validate([
            'sales_id' => 'required|exists:sales,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.sales_item_id' => 'required|exists:sales_items,id',
            'items.*.quantity_requested' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);


        $supply = Supply::create([
            'sales_id' => $validated['sales_id'],
            'notes' => $validated['notes'],
            'created_by' => auth()->id(),
            'status' => 'pending',
        ]);

        foreach ($validated['items'] as $item) {
            SupplyItem::create([
                'supply_id' => $supply->id,
                'product_id' => $item['product_id'],
                'sales_item_id' => $item['sales_item_id'],
                'quantity_requested' => $item['quantity_requested'],
                'unit_price' => $item['unit_price'],
                'total_price' => $item['quantity_requested'] * $item['unit_price'],
                'status' => 'pending',
            ]);
        }

        return redirect()->route('supplies.show', $supply->id)
            ->with('success', 'Permintaan supply berhasil dibuat');
    }
    private function storeWO(Request $request)
    {
        // dd($request->all());
        $validated = $request->validate([
            'job_order_id' => 'required|exists:job_orders,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.item_id' => 'required|exists:order_items,id',
            'items.*.quantity_requested' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $supply = Supply::create([
            'job_order_id' => $validated['job_order_id'],
            'notes' => $validated['notes'],
            'created_by' => auth()->id(),
            'status' => 'pending',
        ]);

        foreach ($validated['items'] as $item) {
            SupplyItem::create([
                'supply_id' => $supply->id,
                'product_id' => $item['product_id'],
                'item_id' => $item['item_id'],
                'quantity_requested' => $item['quantity_requested'],
                'unit_price' => $item['unit_price'],
                'total_price' => $item['quantity_requested'] * $item['unit_price'],
                'status' => 'pending',
            ]);
        }

        return redirect()->route('supplies.show', $supply->id)
            ->with('success', 'Permintaan supply berhasil dibuat');
    }

    public function show(Supply $supply)
    {
        $supply->load([
            'salesOrder',
            'salesOrder.customer',
            'jobOrder.customerVehicle.customer',
            'jobOrder.customerVehicle.vehicle',
            'items.product',
            'items.orderItem',
            'creator'
        ]);

        return view('supplies.show', compact('supply'));
    }

    public function fulfillForm(Supply $supply)
    {
        $supply->load(['items.product']);
        $products = Product::whereIn('id', $supply->items->pluck('product_id'))->get();

        if ($supply->job_order_id) {
            $type = 'wo';
        } else if ($supply->sales_id) {
            $type = 'sales';
        }

        // dd($supply);

        return view('supplies.fulfill', compact('supply', 'products', 'type'));
    }

    public function fulfill(Request $request, Supply $supply)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:supply_items,id,supply_id,' . $supply->id,
            'items.*.quantity_fulfilled' => 'required|integer|min:0',
        ]);

        DB::beginTransaction();

        try {
            $supply->update([
                'status' => 'processed',
            ]);

            $allFulfilled = true;

            foreach ($validated['items'] as $itemData) {
                $item = SupplyItem::find($itemData['id']);
                $quantityFulfilled = $itemData['quantity_fulfilled'];

                $newFulfilled = $item->quantity_fulfilled + $quantityFulfilled;
                $status = 'partial';

                if ($newFulfilled >= $item->quantity_requested) {
                    $status = 'fulfilled';
                } else {
                    $allFulfilled = false;
                }

                $item->update([
                    'quantity_fulfilled' => $newFulfilled,
                    'status' => $status,
                ]);

                // Update product stock
                if ($quantityFulfilled > 0) {
                    $product = $item->product;
                    $product->stok -= $quantityFulfilled;
                    $product->save();
                }
            }

            if ($allFulfilled) {
                $supply->update(['status' => 'completed']);
            }
            DB::commit();
            return redirect()->route('supplies.show', $supply->id)
                ->with('success', 'Pemenuhan supply berhasil diperbarui');
        } catch (\Throwable $th) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }


    public function destroy(Supply $supply): JsonResponse
    {
        try {
            // Hapus supply items terlebih dahulu
            $supply->items()->delete();
            $supply->delete();

            return response()->json([
                'success' => true,
                'message' => 'Permintaan supply berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus permintaan supply'
            ], 500);
        }
    }

    // app/Http/Controllers/SupplyController.php
    public function selectJobOrder(Request $request)
    {

        if ($request->ajax()) {
            $data = JobOrder::with(['customerVehicle.customer', 'customerVehicle.vehicle'])->whereHas('sparepart')->where('status', '!=', 'estimation')->doesntHave('supply')
                ->select('*');


            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('customer_name', function ($row) {
                    return $row->customerVehicle->customer->name;
                })
                ->addColumn('vehicle', function ($row) {
                    return $row->customerVehicle->vehicle->merk . ' - ' . $row->customerVehicle->vehicle->no_pol;
                })
                ->addColumn('formatted_total', function ($row) {
                    return 'Rp ' . number_format($row->total, 0, ',', '.');
                })
                ->addColumn('service_at', function ($row) {
                    return $row->service_at->format('d M Y H:i');
                })
                ->addColumn('status_badge', function ($row) {
                    $statusClass = [
                        'estimation' => 'bg-yellow-100 text-yellow-800',
                        'draft' => 'bg-gray-100 text-gray-800',
                        'progress' => 'bg-blue-100 text-blue-800',
                        'completed' => 'bg-green-100 text-green-800',
                        'cancelled' => 'bg-red-100 text-red-800'
                    ];
                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full ' . $statusClass[$row->status] . '">' . ucfirst($row->status) . '</span>';
                })
                ->addColumn('action', function ($jobOrder) {
                    return '<a href="' . route('supplies.create-from-job', $jobOrder->id) . '" class="text-blue-500 hover:text-blue-400">Pilih</a>';
                })
                ->orderColumn('service_at', 'service_at $1')
                ->orderColumn('formatted_total', 'total $1')
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        return view('supplies.select-job-order');
    }
    public function salectSalesOrder(Request $request)
    {

        if ($request->ajax()) {
            $sales = Sales::with('customer')->whereHas('items')->doesntHave('supply');

            return DataTables::of($sales)
                ->addIndexColumn()
                ->addColumn('action', function ($sales) {
                    return '<a href="' . route('supplies.create-sales-order', $sales->id) . '" class="text-blue-500 hover:text-blue-400">Pilih</a>';
                })
                ->editColumn('sales_date', function ($sale) {
                    return $sale->sales_date->format('d M Y H:i');
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('supplies.select-job-order');
    }

    public function createFromSelected(JobOrder $jobOrder)
    {
        $suppliers = Supplier::all();
        return view('supplies.create-from-selected', compact('jobOrder', 'suppliers'));
    }
}
