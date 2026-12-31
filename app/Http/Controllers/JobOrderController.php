<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Product;
use App\Models\Vehicle;
use App\Models\Customer;
use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use App\Models\OrderItem;
use App\Models\ReturnItem;
use App\Models\Supplier;
use App\Models\SupplyItem;
use Illuminate\Http\Request;
use App\Models\CustomerVehicle;
use Illuminate\Support\Facades\DB;
use App\Support\ActionDropdown;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\ServicePackage;
use App\Models\SubletServiceVendor;
use App\Models\Supply;
use Yajra\DataTables\Facades\DataTables;

class JobOrderController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = fn () => JobOrder::where('status', '!=', 'estimation');
        $activeCount = $baseQuery()
            ->where(function ($query) {
                $query->where('status', '!=', 'completed')
                    ->orWhereDoesntHave('invoice');
            })
            ->count();
        $historyCount = $baseQuery()
            ->where('status', 'completed')
            ->whereHas('invoice')
            ->count();

        if ($request->ajax()) {
            $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->input('end_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
            $status = $request->status;
            $tab = $request->input('tab', 'active') === 'history' ? 'history' : 'active';

            $data = JobOrder::with(['customerVehicle.customer', 'customerVehicle.vehicle', 'invoice'])
                ->select('*')
                ->where('status', '!=', 'estimation');

            if ($tab === 'history') {
                $data->where('status', 'completed')->whereHas('invoice');
            } else {
                $data->where(function ($query) {
                    $query->where('status', '!=', 'completed')
                        ->orWhereDoesntHave('invoice');
                });
            }

            if ($startDate) {
                $data->when($startDate, function ($query) use ($startDate) {
                    $query->whereDate('service_at', '>=', $startDate);
                });
            }
            if ($endDate) {
                $data->when($endDate, function ($query) use ($endDate) {
                    $query->whereDate('service_at', '<=', $endDate);
                });
            }
            if ($tab !== 'history' && $status) {
                $data->when($status, function ($query) use ($status) {
                    $query->where('status', $status);
                });
            }

            if (!empty($request->order)) {
                foreach ($request->order as $key => $value) {
                    if ($value['column'] == 0 || $value['column'] == 4) {
                        $data->orderBy('service_at', $value['dir']);
                    } else {
                        $data->orderBy('total', $value['dir']);
                    }
                }
            } else {
                $data->orderByDesc('service_at')->orderByDesc('id');
            }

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
                        'new' => 'bg-yellow-100 text-yellow-800',
                        'draft' => 'bg-gray-100 text-gray-800',
                        'progress' => 'bg-blue-100 text-blue-800',
                        'completed' => 'bg-green-100 text-green-800',
                        'cancelled' => 'bg-red-100 text-red-800'
                    ];
                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full ' . ($statusClass[$row->status] ?? 'bg-gray-100 text-gray-800') . '">' . ucfirst($row->status) . '</span>';
                })
                ->addColumn('invoice_status_badge', function ($row) {
                    if ($row->invoice) {
                        $invStatus = $row->invoice->status;
                        $invClass = match ($invStatus) {
                            'paid' => 'bg-green-600 text-white',
                            'partial' => 'bg-blue-600 text-white',
                            default => 'bg-yellow-500 text-gray-900',
                        };
                        return '<span class="px-2 py-1 text-xs font-semibold rounded-full ' . $invClass . '">' . ucfirst($invStatus) . '</span>';
                    }

                    if ($row->status === 'completed') {
                        return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-600 text-gray-200">Belum Invoice</span>';
                    }

                    return '<span class="text-gray-400">-</span>';
                })
                ->addColumn('action', function ($row) {
                    $items = [
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('job-orders.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                    ];
                    if (!in_array($row->status, ['completed', 'cancelled', 'estimation'], true)) {
                        $items[] = [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('job-orders.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ];
                    }
                    if ($row->status != 'completed' && $row->status != 'progress') {
                        $items[] = [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-jo',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->unique_id,
                            ],
                        ];
                    }

                    return ActionDropdown::render($items);
                })
                ->with([
                    'active_count' => $activeCount,
                    'history_count' => $historyCount,
                ])
                ->orderColumn('service_at', 'service_at $1')
                ->orderColumn('formatted_total', 'total $1')
                ->rawColumns(['status_badge', 'invoice_status_badge', 'action'])
                ->make(true);
        }

        return view('job-orders.index', compact('activeCount', 'historyCount'));
    }

    public function create()
    {
        $packages = ServicePackage::all();
        $subletVendors = Supplier::sublet()->orderBy('name')->get();
        $subletCatalog = $this->getSubletCatalog();

        return view('job-orders.create', compact('packages', 'subletVendors', 'subletCatalog'));
    }

    protected function validateRequest(Request $request)
    {
        $rules = [
            'service_at' => 'required|date',
            'package' => 'nullable',
            'items' => 'required_without:sublets|array',
            'items.*.product_id' => 'required',
            'items.*.quantity' => 'required|numeric',
            'items.*.diskon_value' => 'nullable|numeric|min:0',
            'sublets' => 'nullable|array',
            'breakdowns' => 'nullable|array',
            'breakdowns.*.name' => 'required|string|max:255',
            'diskon_unit' => 'nullable|in:percentage,nominal',
            'diskon_value' => 'nullable|numeric|min:0',
            'total' => 'required|numeric',
            'notes' => 'nullable',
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

        return $request->validate($rules, [
            'breakdowns.*.name.required' => 'Kolom nama breakdown tidak boleh kosong.',
        ]);
    }

    public function store(Request $request)
    {



        // dd($request->all());
        $validated = $this->validateRequest($request);




        $jobOrder = DB::transaction(function () use ($request) {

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

            // dd()


            $jobOrder = JobOrder::create([
                'customer_vehicle_id' => $customerVehicle->id,
                'km' => $request->km,
                'service_at' => $request->service_at,
                'status' => 'draft',
                'subtotal' => $request->total_sparepart + $request->total_jasa,
                'diskon_unit' => $diskonUnit,
                'diskon_value' => $diskonValue,
                'total' => $total,
                'notes' => $request->notes,
            ]);

            // Simpan items
            foreach ($request->items ?? [] as $item) {
                $data_item = json_decode($item['product_id']);


                if (is_object($data_item)) {
                    $product = Product::withTrashed()->find($data_item->id);
                } else {
                    $product = Product::withTrashed()->find($item['product_id']);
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

            $this->syncSublets($jobOrder, $request->input('sublets', []));
            $jobOrder->recalculateTotals();

            return $jobOrder;
        });
        return redirect()->route('job-orders.show', $jobOrder->id)->with('success', 'Job Order berhasil dibuat');
    }

    public function show(JobOrder $jobOrder)
    {
        $jobOrder->load([
            'customerVehicle.customer',
            'customerVehicle.vehicle',
            'orderItems.product',
            'sublets.supplier',
            'sublets.activeBillItem.bill',
            'breakdowns',
            'invoice',
        ]);

        $totalJasa = (float) $jobOrder->orderItems
            ->filter(fn ($item) => ($item->product->tipe ?? '') === 'jasa')
            ->sum('price_after_diskon');

        $totalSparepart = (float) $jobOrder->orderItems
            ->filter(fn ($item) => ($item->product->tipe ?? '') !== 'jasa')
            ->sum('price_after_diskon');

        $totalSublet = (float) $jobOrder->sublets
            ->where('status', '!=', 'cancelled')
            ->sum('selling_price');

        return view('job-orders.show', compact('jobOrder', 'totalJasa', 'totalSparepart', 'totalSublet'));
    }
    public function print(string $id)
    {


        $jobOrder = JobOrder::with('orderItems', 'orderItems.product', 'sublets', 'invoice', 'breakdowns', 'customerVehicle', 'customerVehicle.customer', 'customerVehicle.vehicle')->find($id);

        $data['unique_id'] = $jobOrder->unique_id;
        $data['type'] = 'WORK ORDER';
        $data['tanggal'] = $jobOrder->service_at->format('d M Y H:i');
        $data['customer_name'] = $jobOrder->customerVehicle->customer->name;
        return view('job-orders.print', compact('jobOrder', 'data'));
    }

    public function edit(JobOrder $jobOrder)
    {
        if ($this->isLocked($jobOrder)) {
            return redirect()->route('job-orders.show', $jobOrder->id)
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diedit.');
        }

        $jobOrder->load(['orderItems.product', 'sublets.supplier', 'sublets.activeBillItem.bill', 'breakdowns', 'customerVehicle', 'customerVehicle.customer', 'customerVehicle.vehicle']);
        $customerVehicles = CustomerVehicle::with(['customer', 'vehicle'])->get();
        $products = Product::all();
        $subletVendors = Supplier::sublet()->orderBy('name')->get();
        $subletCatalog = $this->getSubletCatalog();

        // dd($jobOrder);

        $total_sparepart = 0;
        $total_service = 0;

        $total_diskon = 0;

        foreach ($jobOrder->orderItems as $key => $value) {
            if ($value->product->tipe != 'jasa') {
                $total_sparepart += $value->total_price;
            } else {
                $total_service += $value->total_price;
            }

            $diskon_nominal = $value->total_price * ($value->diskon_value / 100);
            $total_diskon += $diskon_nominal;
        }

        $total_sublet = $jobOrder->sublets->where('status', '!=', 'cancelled')->sum('selling_price');

        return view('job-orders.edit', compact('jobOrder', 'customerVehicles', 'products', 'subletVendors', 'subletCatalog', 'total_sparepart', 'total_service', 'total_sublet', 'total_diskon'));
    }

    public function update(Request $request, JobOrder $jobOrder)
    {
        if ($this->isLocked($jobOrder)) {
            return redirect()->route('job-orders.show', $jobOrder->id)
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diedit.');
        }

        $validated = $this->validateRequest($request);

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
                'status' => $jobOrder->status,
                'subtotal' => $request->total_sparepart + $request->total_jasa,
                'diskon_unit' => $diskonUnit,
                'diskon_value' => $diskonValue,
                'total' => $total,
                'notes' => $request->notes,
            ];

            // dd($jo_data);
            $jobOrder->update($jo_data);

            // $jobOrder = JobOrder::find($jobOrder->id);


            foreach ($request->items ?? [] as $item) {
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
                    $jobOrderItem = $jobOrder->orderItems()->create($data_input);

                    $findSupply = Supply::where('job_order_id', $jobOrder->id)->first();

                    if ($findSupply) {
                        // 3. Jika ada supply slip, tambahkan supply item juga
                        $findSupply->items()->create([
                            'product_id' => $jobOrderItem->product_id,
                            'item_id' => $jobOrderItem->id,
                            'quantity_requested' => $jobOrderItem->quantity,
                            'quantity_fulfilled' => 0,
                            'unit_price' => $jobOrderItem->unit_price,
                            'total_price' => $jobOrderItem->total_price,
                            'status' => 'pending',
                        ]);
                    }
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

                    // $supplyItem = SupplyItem::where('item_id', $orderItem->id)->get()->first();
                    // // dd($item['id']);
                    // if ($supplyItem) {
                    //     // dd($supplyItem);
                    //     $supplyItem->quantity_requested = $item['quantity'] - $supplyItem->quantity_fulfilled;
                    //     $supplyItem->status = 'partial';
                    //     $supplyItem->save();

                    //     $supply = Supply::find($supplyItem->supply_id);

                    //     $supply->status = 'pending';

                    //     $supply->save();
                    // }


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

            if ($request->has('sublets')) {
                $this->syncSublets($jobOrder, $request->input('sublets', []));
            }

            $jobOrder->recalculateTotals();
        });
        return redirect()->route('job-orders.show', $jobOrder->id)->with('success', 'Job Order berhasil dibuat');
    }

    public function destroy(JobOrder $jobOrder)
    {


        // Kembalikan stok jika ada (untuk sparepart)
        foreach ($jobOrder->orderItems as $item) {
            if ($item->product->tipe === 'barang') {
                $item->product->increment('stok', $item->quantity);
            }
        }

        $jobOrder->orderItems()->delete();
        $jobOrder->breakdowns()->delete();
        $jobOrder->delete();

        return redirect()->route('job-orders.index')
            ->with('success', 'Job Order berhasil dihapus');
    }

    public function deleteProduct($id, $joID)
    {
        $jobOrder = JobOrder::findOrFail($joID);
        if ($this->isLocked($jobOrder)) {
            return redirect()->route('job-orders.show', $jobOrder->id)
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diedit.');
        }

        OrderItem::destroy($id);
        return redirect()->route('job-orders.edit', $joID);
    }

    public function complete($id)
    {
        $jobOrder = JobOrder::findOrFail($id);

        if ($jobOrder->status === 'completed') {
            return redirect()->back()->with('error', 'Job Order sudah diselesaikan sebelumnya.');
        }

        $jobOrder->status = 'completed';
        $jobOrder->save();

        return redirect()->route('job-orders.show', $jobOrder->id)->with('success', 'Job Order berhasil diselesaikan.');
    }

    public function updateStatus($id, $status)
    {

        $jobOrder = JobOrder::findOrFail($id);
        $jobOrder->status = $status;
        $jobOrder->save();

        return redirect()->back()->with('success', 'Status berhasil diperbarui.');
    }




    private function syncSublets(JobOrder $jobOrder, array $sublets): void
    {
        foreach ($sublets as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $rawId = (string) ($row['id'] ?? '');

            if (str_starts_with($rawId, 'delete_')) {
                $id = str_replace('delete_', '', $rawId);
                $sublet = $jobOrder->sublets()->where('id', $id)->first();
                if ($sublet) {
                    if ($sublet->isBilled()) {
                        throw ValidationException::withMessages([
                            "sublets.{$index}" => "Jasa sublet \"{$sublet->service_name}\" sudah ditagihkan ke vendor dan tidak dapat dihapus.",
                        ]);
                    }
                    $sublet->delete();
                }
                continue;
            }

            $pricingMode = $row['pricing_mode'] ?? null;
            $hasDirectSellingPrice = $pricingMode !== 'frt'
                && array_key_exists('unit_selling_price', $row)
                && $row['unit_selling_price'] !== null
                && $row['unit_selling_price'] !== '';

            $rules = [
                'supplier_id' => [
                    'required',
                    Rule::exists('suppliers', 'id')->whereIn('type', ['sublet', 'both']),
                ],
                'product_id' => 'nullable|exists:products,id',
                'service_name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'quantity' => 'required|numeric|gt:0',
                'vendor_cost' => 'required|numeric|min:0',
                'diskon_value' => 'nullable|numeric|min:0|max:100',
                'status' => 'nullable|in:pending,in_progress,completed,cancelled',
            ];

            if ($pricingMode === 'frt') {
                $rules['unit_selling_price'] = 'nullable|numeric|min:0';
                $rules['markup_type'] = 'nullable|in:nominal,percentage';
                $rules['markup_value'] = 'nullable|numeric|min:0';
            } elseif ($hasDirectSellingPrice) {
                $rules['unit_selling_price'] = 'required|numeric|min:0';
                $rules['markup_type'] = 'nullable|in:nominal,percentage';
                $rules['markup_value'] = 'nullable|numeric|min:0';
            } else {
                $rules['markup_type'] = 'required|in:nominal,percentage';
                $rules['markup_value'] = 'required|numeric|min:0';
            }

            $validator = Validator::make($row, $rules, [
                'supplier_id.exists' => 'Vendor sublet harus bertipe Vendor Sublet atau Keduanya.',
            ]);

            if ($validator->fails()) {
                $errors = [];
                foreach ($validator->errors()->messages() as $field => $messages) {
                    $errors["sublets.{$index}.{$field}"] = $messages;
                }
                throw ValidationException::withMessages($errors);
            }

            $validated = $validator->validated();
            $qty = (float) $validated['quantity'];
            $vendorCost = (float) $validated['vendor_cost'];
            $diskon = (float) ($validated['diskon_value'] ?? 0);

            if ($pricingMode === 'frt') {
                $vendorTotal = round($vendorCost, 2);
                $ratePerFrt = (isset($validated['unit_selling_price']) && $validated['unit_selling_price'] !== null && $validated['unit_selling_price'] !== '')
                    ? (float) $validated['unit_selling_price']
                    : SubletServiceVendor::FRT_RATE;
                $baseSelling = round($qty * $ratePerFrt, 2);
                $sellingPrice = round($baseSelling * (1 - ($diskon / 100)), 2);
                $profit = round($sellingPrice - $vendorTotal, 2);
                $markupType = 'nominal';
                $markupValue = $profit;
                $pricing = [
                    'vendor_total' => $vendorTotal,
                    'selling_price' => $sellingPrice,
                    'profit' => $profit,
                ];
            } elseif ($hasDirectSellingPrice) {
                $unitSellingPrice = (float) $validated['unit_selling_price'];
                $vendorTotal = round($qty * $vendorCost, 2);
                $baseSelling = round($qty * $unitSellingPrice, 2);
                $sellingPrice = round($baseSelling * (1 - ($diskon / 100)), 2);
                $profit = round($sellingPrice - $vendorTotal, 2);
                $markupType = 'nominal';
                $markupValue = $profit;
                $pricing = [
                    'vendor_total' => $vendorTotal,
                    'selling_price' => $sellingPrice,
                    'profit' => $profit,
                ];
            } else {
                $markupType = $validated['markup_type'];
                $markupValue = (float) $validated['markup_value'];
                $pricing = JobOrderSublet::calculatePricing($qty, $vendorCost, $markupType, $markupValue);
            }

            $payload = [
                'supplier_id' => $validated['supplier_id'],
                'product_id' => $validated['product_id'] ?? null,
                'service_name' => $validated['service_name'],
                'description' => $validated['description'] ?? null,
                'quantity' => $qty,
                'vendor_cost' => $vendorCost,
                'vendor_total' => $pricing['vendor_total'],
                'markup_type' => $markupType,
                'markup_value' => $markupValue,
                'selling_price' => $pricing['selling_price'],
                'profit' => $pricing['profit'],
                'status' => $validated['status'] ?? 'pending',
            ];

            if ($rawId === '') {
                $jobOrder->sublets()->create($payload);
                continue;
            }

            $sublet = $jobOrder->sublets()->where('id', $rawId)->first();
            if (!$sublet) {
                continue;
            }

            if ($sublet->isBilled()) {
                if ($pricingMode === 'frt') {
                    $financialChanged = (int) $validated['supplier_id'] !== (int) $sublet->supplier_id
                        || abs($pricing['vendor_total'] - (float) $sublet->vendor_total) > 0.001
                        || ($payload['status'] === 'cancelled' && $sublet->status !== 'cancelled');
                } else {
                    $financialChanged = (int) $validated['supplier_id'] !== (int) $sublet->supplier_id
                        || abs((float) $validated['quantity'] - (float) $sublet->quantity) > 0.001
                        || abs((float) $validated['vendor_cost'] - (float) $sublet->vendor_cost) > 0.001
                        || ($payload['status'] === 'cancelled' && $sublet->status !== 'cancelled');
                }

                if ($financialChanged) {
                    throw ValidationException::withMessages([
                        "sublets.{$index}" => "Jasa sublet \"{$sublet->service_name}\" sudah ditagihkan ke vendor; vendor, qty, harga modal, dan pembatalan tidak dapat diubah.",
                    ]);
                }
            }

            $sublet->update($payload);
        }
    }

    private function getSubletCatalog()
    {
        return SubletServiceVendor::with(['product', 'supplier'])
            ->whereHas('product', fn ($q) => $q->where('tipe', 'sublet'))
            ->whereHas('supplier', fn ($q) => $q->whereIn('type', ['sublet', 'both']))
            ->get()
            ->sortBy(fn ($row) => strtolower(($row->product->name ?? '') . '|' . ($row->supplier->name ?? '')))
            ->values();
    }

    private function isLocked(JobOrder $jobOrder): bool
    {
        return in_array($jobOrder->status, ['completed', 'cancelled'], true);
    }

    private function calculateTotal($subtotal, $diskonUnit, $diskonValue)
    {
        if (!$diskonUnit || !$diskonValue) {
            return $subtotal;
        }

        if ($diskonUnit === 'percentage') {
            return $subtotal - ($subtotal * $diskonValue / 100);
        }

        return $subtotal - $diskonValue;
    }

    public function deleteItems(Request $request, JobOrder $jobOrder)
    {
        if ($this->isLocked($jobOrder)) {
            return redirect()->back()
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diedit.');
        }

        $request->validate([
            'items' => 'required|array',
            'items.*' => 'exists:order_items,id,order_id,' . $jobOrder->id
        ]);

        DB::beginTransaction();
        try {
            $deletedItems = OrderItem::whereIn('id', $request->items)->get();

            // Check if any completed supplies exist for these items
            foreach ($deletedItems as $item) {
                $supplyItems = SupplyItem::where('product_id', $item->product_id)
                    ->whereHas('supply', function ($q) use ($jobOrder) {
                        $q->where('job_order_id', $jobOrder->id)
                            ->where('status', 'completed');
                    })->get();

                foreach ($supplyItems as $supplyItem) {
                    // Create return item
                    ReturnItem::create([
                        'supply_id' => $supplyItem->supply_id,
                        'product_id' => $item->product_id,
                        'order_item_id' => $item->id,
                        'quantity' => $supplyItem->quantity_fulfilled,
                        'unit_price' => $supplyItem->unit_price,
                        'reason' => 'Item dihapus dari job order',
                        'status' => 'approved'
                    ]);

                    // Update product stock (optional)
                    $product = $item->product;
                    $product->stok += $supplyItem->quantity_fulfilled;
                    $product->save();
                }
            }

            // Delete selected items
            OrderItem::whereIn('id', $request->items)->delete();

            // Recalculate all totals
            $jobOrder->recalculateTotals();

            DB::commit();
            return redirect()->back()->with('success', 'Item terpilih berhasil dihapus. Retur telah dibuat untuk supply yang completed.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menghapus item: ' . $e->getMessage());
        }
    }

    public function deleteBreakdowns(Request $request, $id)
    {
        $jobOrder = JobOrder::findOrFail($id);
        if ($this->isLocked($jobOrder)) {
            return redirect()->back()
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diedit.');
        }

        // Validate request
        $request->validate([
            'breakdowns' => 'required|array',
            'breakdowns.*' => 'exists:breakdowns,id'
        ]);

        // Delete selected breakdowns
        $jobOrder->breakdowns()->whereIn('id', $request->breakdowns)->delete();

        return redirect()->back()
            ->with('success', 'Breakdown terpilih berhasil dihapus');
    }
}
