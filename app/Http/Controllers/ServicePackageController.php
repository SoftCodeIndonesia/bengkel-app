<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\ServicePackage;
use Yajra\DataTables\DataTables;
use App\Models\ServicePackageItem;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

class ServicePackageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $packages = ServicePackage::withCount('items')->orderByDesc('id')->get();

            return DataTables::of($packages)
                ->addIndexColumn()
                ->addColumn('subtotal', function ($package) {
                    return 'Rp ' . number_format($package->subtotal, 0, ',', '.');
                })
                ->addColumn('total_discount_formatted', function ($package) {
                    return 'Rp ' . number_format($package->total_discount, 0, ',', '.');
                })
                ->addColumn('total', function ($package) {
                    return 'Rp ' . number_format($package->total, 0, ',', '.');
                })
                ->addColumn('action', function ($package) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('service-packages.show', $package->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('service-packages.edit', $package->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-package',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $package->id,
                                'data-name' => $package->name,
                            ],
                        ],
                    ]);
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('package.index');
    }

    public function create()
    {
        $products = Product::all();
        return view('package.create', compact('products'));
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'items' => 'required|array',
            'items.*.product_id' => 'required',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.diskon_value' => 'required|numeric|min:0',
        ]);


        $package = ServicePackage::create([
            'name' => $request->name,
            'description' => $request->description,
            'total_discount' => $request->total_diskon_item,
            'discount_unit' => 'nominal',
            'subtotal' => $request->total_sparepart + $request->total_jasa,
            'total' => $request->total,
        ]);

        foreach ($request->items as $item) {
            $data_item = json_decode($item['product_id']);
            $product = Product::find($data_item->id);

            if ($product->tipe == 'jasa') {
                $subtotaljasa = 100000 * $item['quantity'];
                $potongan = ($item['diskon_value'] / 100) * $subtotaljasa;
                $data_input = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'discount' => $item['diskon_value'],
                    'discount_unit' => 'percentage',
                    'subtotal' => $subtotaljasa,
                    'total' => $subtotaljasa - $potongan,
                ];
            } else {
                $subtotal = $product->unit_price * $item['quantity'];
                $potongan = ($item['diskon_value'] / 100) * $subtotal;
                $data_input = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'discount' => $item['diskon_value'],
                    'discount_unit' => 'percentage',
                    'subtotal' => $subtotal,
                    'total' => $subtotal - $potongan,
                ];
            }


            $package->items()->create($data_input);
        }

        return redirect()->route('service-packages.index')
            ->with('success', 'Paket service berhasil dibuat');
    }

    public function show(ServicePackage $servicePackage)
    {
        return view('package.show', compact('servicePackage'));
    }

    public function edit(ServicePackage $servicePackage)
    {
        $products = Product::all();
        $servicePackage->load(['items', 'items.product']);
        return view('package.edit', compact('servicePackage', 'products'));
    }

    public function update(Request $request, ServicePackage $servicePackage)
    {

        // dd($request->all());

        // dd($request->all());
        DB::transaction(function () use ($request, $servicePackage) {
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'items' => 'required|array',
                'items.*.product_id' => 'required',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.diskon_value' => 'required|numeric|min:0',
            ]);



            $servicePackage->update([
                'name' => $request->name,
                'description' => $request->description,
                'total_discount' => $request->total_diskon_item,
                'discount_unit' => 'nominal',
                'subtotal' => $request->total_sparepart + $request->total_jasa,
                'total' => $request->total,
            ]);

            foreach ($request->items as $item) {
                if (str_starts_with($item['id'] ?? '', 'delete_')) {
                    // Delete marked items
                    $id = str_replace('delete_', '', $item['id']);
                    ServicePackageItem::find($id)->delete();
                } elseif (empty($item['id'])) {
                    $data_item = json_decode($item['product_id']);
                    $product = Product::find($data_item->id);

                    $subtotal = $product->unit_price * $item['quantity'];
                    $potongan = ($item['diskon_value'] / 100) * $subtotal;


                    if ($product->tipe == 'jasa') {
                        $subtotaljasa = 100000 * $item['quantity'];
                        $data_input = [
                            'product_id' => $product->id,
                            'quantity' => $item['quantity'],
                            'discount' => $item['diskon_value'],
                            'discount_unit' => 'percentage',
                            'subtotal' => $subtotaljasa,
                            'total' => $subtotaljasa - $potongan,
                        ];
                    } else {
                        $data_input = [
                            'product_id' => $product->id,
                            'quantity' => $item['quantity'],
                            'discount' => $item['diskon_value'],
                            'discount_unit' => 'percentage',
                            'subtotal' => $subtotal,
                            'total' => $subtotal - $potongan,
                        ];
                    }

                    // dd($data_input);
                    $servicePackage->items()->create($data_input);
                } else {


                    $data_item = json_decode($item['product_id']);
                    $product = Product::find($data_item->id);


                    $orderItem = ServicePackageItem::find($item['id']);

                    if ($orderItem->product->tipe == 'jasa') {
                        $subtotal = 100000 * $item['quantity'];
                    } else {
                        $subtotal = $orderItem->product->unit_price * $item['quantity'];
                    }

                    $potongan = ($item['diskon_value'] / 100) * $subtotal;

                    $orderItem->product_id = $product->id;
                    $orderItem->quantity = $item['quantity'];
                    $orderItem->subtotal = $subtotal;
                    $orderItem->discount = $item['diskon_value'];
                    $orderItem->total = $subtotal - $potongan;

                    $orderItem->save();
                }
            }
        });


        return redirect()->route('service-packages.index')
            ->with('success', 'Paket service berhasil diperbarui');
    }

    public function destroy(ServicePackage $servicePackage)
    {
        $servicePackage->delete();
        return redirect()->route('service-packages.index')
            ->with('success', 'Paket service berhasil dihapus');
    }
}
