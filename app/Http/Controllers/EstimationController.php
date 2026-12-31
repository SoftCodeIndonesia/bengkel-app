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
use App\Models\CustomerVehicle;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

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
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('estimation.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('estimation.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-jo',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->unique_id,
                            ],
                        ],
                    ]);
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
        return view('estimation.create', compact('packages'));
    }

    public function toJobOrder(string $id)
    {
        $jobOrder = JobOrder::find($id);

        return view('estimation.to-job-order', compact('jobOrder'));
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
        $jobOrder = Estimation::find($id);
        return view('estimation.show', compact('jobOrder'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {

        $jobOrder = JobOrder::with('orderItems', 'orderItems.product')->find($id);

        // $jobOrder->load(['orderItems.product', 'breakdowns', 'customerVehicle', 'customerVehicle.customer', 'customerVehicle.vehicle']);
        $customerVehicles = CustomerVehicle::with(['customer', 'vehicle'])->get();
        $products = Product::all();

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

        return view('estimation.edit', compact('jobOrder', 'customerVehicles', 'products', 'total_sparepart', 'total_service', 'total_diskon'));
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
                    $jobOrder->orderItems()->create($data_input);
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
