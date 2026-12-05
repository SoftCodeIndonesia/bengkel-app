<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Vehicle;
use App\Models\Customer;
use App\Models\JobOrder;
use App\Models\OrderItem;
use App\Models\Estimation;
use Illuminate\Http\Request;
use App\Models\ServicePackage;
use App\Models\Employee;
use App\Models\CustomerVehicle;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class EstimationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        if ($request->ajax()) {
            $data = Estimation::with(['customerVehicle.customer', 'customerVehicle.vehicle'])
                ->select('*')->orderBy('created_at', 'desc');


            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('customer_name', function ($row) {
                    return $row->customerVehicle->customer->name;
                })
                ->addColumn('vehicle', function ($row) {
                    return ($row->customerVehicle->vehicle?->merk ?? 'N/A') . ' - ' . ($row->customerVehicle->vehicle?->no_pol ?? 'N/A');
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
                ->addColumn('action', function ($row) {
                    $btn = '<div class="flex justify-end gap-2">';
                    $btn .= '<a href="' . route('estimation.show', $row->id) . '" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg">';
                    $btn .= '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>';
                    $btn .= '</a>';
                    $btn .= '<a href="' . route('estimation.edit', $row->id) . '" class="p-2 text-green-600 hover:bg-green-50 rounded-lg">';
                    $btn .= '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>';
                    $btn .= '</a>';


                    $btn .= '<button type="button" data-id="' . $row->id . '" data-name="' . $row->unique_id . '"class="delete-jo p-2 text-red-600 hover:bg-green-50 rounded-lg">';
                    $btn .= '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
                    $btn .= '</button>';

                    $btn .= '</div>';
                    return $btn;
                })
                ->orderColumn('service_at', 'service_at $1')
                ->orderColumn('formatted_total', 'total $1')
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        return view('estimation.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $packages = ServicePackage::all();
        $employees = Employee::orderBy('name')->get();
        return view('estimation.create', compact('packages', 'employees'));
    }

    public function toJobOrder(string $id)
    {
        $jobOrder = JobOrder::with('orderItems.product', 'orderItems.pics')->find($id);
        $employees = Employee::orderBy('name')->get();

        return view('estimation.to-job-order', compact('jobOrder', 'employees'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {



        $validated = $this->validateRequest($request);

        // dd($request->all());


        DB::transaction(function () use ($request) {

            if ($request->customer_vehicle_id) {
                $customerVehicle = CustomerVehicle::find($request->customer_vehicle_id);
            } else {
                $customer = Customer::create([
                    'name' => $request->customer_name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                ]);

                $vehicle = Vehicle::create($request->only(['merk', 'tipe', 'no_pol']));

                $customerVehicle = CustomerVehicle::create(['customer_id' => $customer->id, 'vehicle_id' => $vehicle->id]);
                $customerVehicle = CustomerVehicle::where(['customer_id' => $customer->id, 'vehicle_id' => $vehicle->id])->get()->first();
            }

            $subtotal = $request->subtotal;
            $total = $request->total;

            $diskonUnit = 'nominal';
            $diskonValue = $request->total_diskon_item ?? 0;

            $jobOrder = Estimation::create([
                'customer_vehicle_id' => $customerVehicle->id,
                'km' => $request->km,
                'service_at' => $request->service_at,
                'status' => 'estimation',
                'subtotal' => $request->total_sparepart + $request->total_jasa,
                'diskon_unit' => $diskonUnit,
                'diskon_value' => $diskonValue,
                'total' => $total,
                'notes' => $request->notes,
            ]);

            // Simpan items
            foreach ($request->items as $item) {
                $data_item = json_decode($item['product_id']);
                $product = null;
                if (gettype($data_item) == 'object') {
                    $product = Product::find($data_item->id);
                } else {
                    $product = Product::find($data_item);
                }

                $pics = $item['pics'] ?? [];
                $subtotal = $product->unit_price * $item['quantity'];

                if ($product->tipe == 'jasa') {
                    $subtotaljasa = 100000 * $item['quantity'];
                    $potongan = ($item['diskon_value'] / 100) * $subtotaljasa;
                    $data_input = [
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => 0,
                        'total_price' => $subtotaljasa,
                        'diskon_value' => $item['diskon_value'] ?? 0,
                        'price_after_diskon' => $subtotaljasa - $potongan,
                    ];
                } else {
                    $potongan = ($item['diskon_value'] / 100) * $subtotal;
                    $data_input = [
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $product->unit_price,
                        'total_price' => $subtotal,
                        'diskon_value' => $item['diskon_value'] ?? 0,
                        'price_after_diskon' => $subtotal - $potongan,
                    ];
                }



                // dd($data_input);
                $order_item = $jobOrder->orderItems()->create($data_input);
                $order_item->syncPics($pics);

                // Kurangi stok jika produk adalah sparepart
                // if ($product->tipe != 'jasa') {
                //     $product->decrement('stok', $item['quantity']);

                // MovementItem::create([
                //     'move' => 'out',
                //     'reference' => 'order_items',
                //     'reference_id' => $order_item->id,
                //     'product_id' => $product->id,
                //     'item_name' => $product->name, // pastikan ada 'name' di array
                //     'name' => 'supply',
                //     'item_description' => $product->description ?? null,
                //     'quantity' => 0,
                //     'buying_price' => $product->buying_price,
                //     'selling_price' => $product->unit_price,
                //     'total_price' => $order_item->total_price,
                //     'discount' => $potongan ?? 0,
                //     'grand_total' => $order_item->price_after_diskon,
                //     'created_by' => Auth::id(),
                //     'status' => 'pending',
                //     'est_quantity' => $order_item->quantity,
                //     'note' => null,
                // ]);
                // }
            }

            // Simpan breakdowns jika ada
            if ($request->breakdowns) {
                foreach ($request->breakdowns as $breakdown) {
                    $jobOrder->breakdowns()->create([
                        'name' => $breakdown['name']
                    ]);
                }
            }
        });
        return redirect()->route('estimation.index')->with('success', 'Job Order berhasil dibuat');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $jobOrder = Estimation::with('orderItems.product', 'orderItems.pics', 'customerVehicle.customer', 'customerVehicle.vehicle')->findOrFail($id);
        $picIncomeSummary = $jobOrder->picIncomeSummary();
        return view('estimation.show', compact('jobOrder', 'picIncomeSummary'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {

        $jobOrder = JobOrder::with('orderItems.product', 'orderItems.pics')->find($id);

        // $jobOrder->load(['orderItems.product', 'breakdowns', 'customerVehicle', 'customerVehicle.customer', 'customerVehicle.vehicle']);
        $customerVehicles = CustomerVehicle::with(['customer', 'vehicle'])->get();
        $products = Product::all();
        $employees = Employee::orderBy('name')->get();

        $total_sparepart = 0;
        $total_service = 0;

        $total_diskon = 0;

        // dd($jobOrder->orderItems);
        foreach ($jobOrder->orderItems as $key => $value) {
            if ($value->product->tipe != 'jasa') {
                $total_sparepart += $value->total_price;
            } else {
                $total_service += $value->total_price;
            }

            $diskon_nominal = $value->total_price * ($value->diskon_value / 100);
            $total_diskon += $diskon_nominal;
        }

        return view('estimation.edit', compact('jobOrder', 'customerVehicles', 'products', 'employees', 'total_sparepart', 'total_service', 'total_diskon'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {


        $validated = $this->validateRequest($request);
        $jobOrder   = JobOrder::find($id);
        DB::transaction(function () use ($request, $jobOrder) {

            if ($request->customer_vehicle_id) {
                $customerVehicle = CustomerVehicle::find($request->customer_vehicle_id);
            } else {
                $customer = Customer::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                ]);

                $vehicle = Vehicle::create($request->only(['merk', 'tipe', 'no_pol']));

                $customerVehicle = CustomerVehicle::create(['customer_id' => $customer->id, 'vehicle_id' => $vehicle->id]);
            }

            $subtotal = $request->subtotal;
            $total = $request->total;

            $diskonUnit = 'nominal';
            $diskonValue = $request->total_diskon_item ?? 0;

            $jo_data = [
                'customer_vehicle_id' => $customerVehicle->id,
                'km' => $request->km,
                'service_at' => $request->service_at,
                'status' => 'estimation',
                'subtotal' => $request->total_sparepart + $request->total_jasa,
                'diskon_unit' => $diskonUnit,
                'diskon_value' => $diskonValue,
                'total' => $total,
                'notes' => $request->notes,
            ];

            // dd($jo_data);
            $jobOrder->update($jo_data);

            // $jobOrder = JobOrder::find($jobOrder->id);


            foreach ($request->items as $item) {
                if (str_starts_with($item['id'] ?? '', 'delete_')) {
                    // Delete marked items
                    $id = str_replace('delete_', '', $item['id']);
                    OrderItem::find($id)->delete();
                } elseif (empty($item['id'])) {
                    $data_item = json_decode($item['product_id']);
                    $product = null;
                    if (gettype($data_item) == 'object') {
                        $product = Product::find($data_item->id);
                    } else {
                        $product = Product::find($data_item);
                    }

                    $pics = $item['pics'] ?? [];
                    $subtotal = $product->unit_price * $item['quantity'];


                    if ($product->tipe == 'jasa') {
                        $subtotaljasa = 100000 * $item['quantity'];
                        $potongan = ($item['diskon_value'] / 100) * $subtotaljasa;
                        $data_input = [
                            'product_id' => $product->id,
                            'quantity' => $item['quantity'],
                            'unit_price' => 0,
                            'total_price' => $subtotaljasa,
                            'diskon_value' => $item['diskon_value'] ?? 0,
                            'price_after_diskon' => $subtotaljasa - $potongan,
                        ];
                    } else {
                        $potongan = ($item['diskon_value'] / 100) * $subtotal;
                        $data_input = [
                            'product_id' => $product->id,
                            'quantity' => $item['quantity'],
                            'unit_price' => $product->unit_price,
                            'total_price' => $subtotal,
                            'diskon_value' => $item['diskon_value'] ?? 0,
                            'price_after_diskon' => $subtotal - $potongan,
                        ];
                    }

                    // dd($data_input);
                    $orderItem = $jobOrder->orderItems()->create($data_input);
                    $orderItem->syncPics($pics);
                } else {
                    $orderItem = OrderItem::find($item['id']);

                    if ($orderItem->product->tipe == 'jasa') {
                        $subtotal = 100000 * $item['quantity'];
                    } else {
                        $subtotal = $orderItem->unit_price * $item['quantity'];
                    }

                    $potongan = ($item['diskon_value'] / 100) * $subtotal;

                    $orderItem->quantity = $item['quantity'];
                    $orderItem->total_price = $subtotal;
                    $orderItem->diskon_value = $item['diskon_value'];
                    $orderItem->price_after_diskon = $subtotal - $potongan;

                    $orderItem->save();
                    $orderItem->syncPics($item['pics'] ?? []);
                }
            }

            if ($request->has('breakdowns')) {
                foreach ($request->breakdowns as $breakdown) {
                    if (str_starts_with($breakdown['id'] ?? '', 'delete_')) {
                        // Delete marked breakdowns
                        $id = str_replace('delete_', '', $breakdown['id']);
                        $jobOrder->breakdowns()->where('id', $id)->delete();
                    } elseif (empty($breakdown['id'])) {
                        // Create new breakdowns
                        $jobOrder->breakdowns()->create([
                            'name' => $breakdown['name'],
                            // other breakdown fields
                        ]);
                    } else {
                        // Update existing breakdowns
                        $jobOrder->breakdowns()->where('id', $breakdown['id'])->update([
                            'name' => $breakdown['name'],
                            // other breakdown fields
                        ]);
                    }
                }
            }
        });
        return redirect()->route('estimation.index')->with('success', 'Estimasi berhasil dibuat');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Estimation $estimation)
    {
        // Kembalikan stok jika ada (untuk sparepart)
        foreach ($estimation->orderItems as $item) {
            if ($item->product->tipe === 'barang') {
                $item->product->increment('stok', $item->quantity);
            }
        }

        $estimation->orderItems()->delete();
        $estimation->breakdowns()->delete();
        $estimation->delete();

        return redirect()->route('estimation.index')
            ->with('success', 'Data Estimasi berhasil dihapus');
    }

    protected function validateRequest(Request $request)
    {
        $rules = [
            'service_at' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required',
            'items.*.quantity' => 'required|numeric',
            'items.*.diskon_value' => 'nullable|numeric|min:0',
            'items.*.pics' => 'nullable|array',
            'items.*.pics.*' => 'integer|exists:employees,id',
            'breakdowns' => 'nullable|array',
            'breakdowns.*.name' => 'required|string|max:255',
            'diskon_unit' => 'nullable|in:percentage,nominal',
            'diskon_value' => 'nullable|numeric|min:0',
            'total' => 'required|numeric',
        ];

        // Validasi conditional
        if ($request->customer_vehicle_id == null) {
            $rules = array_merge($rules, [
                'customer_name' => 'required|string|max:255',
                'merk' => 'required|string|max:255',
                'tipe' => 'required|string|max:255',
                'no_pol' => 'required|string|max:20',
            ]);
        } else {
            $rules['customer_vehicle_id'] = 'required|exists:customer_vehicle,id';
        }

        return $request->validate($rules);
    }

    public function print(string $id)
    {
        $jobOrder = JobOrder::with('orderItems', 'orderItems.product', 'invoice', 'breakdowns', 'orderItems.product', 'customerVehicle', 'customerVehicle.customer', 'customerVehicle.vehicle')->find($id);
        $data['unique_id'] = $jobOrder->unique_id;
        $data['type'] = 'ESTIMASI';
        $data['tanggal'] = $jobOrder->service_at->format('d M Y H:i');
        $data['customer_name'] = $jobOrder->customerVehicle->customer->name;
        return view('estimation.print', compact('jobOrder', 'data'));
    }
}
