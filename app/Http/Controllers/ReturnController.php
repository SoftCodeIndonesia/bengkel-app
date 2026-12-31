<?php

namespace App\Http\Controllers;

use App\Models\Supply;
use App\Models\Product;
use App\Models\ReturnItem;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

class ReturnController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $returns = ReturnItem::with(['supply', 'product'])
                ->select('return_items.*')
                ->orderByDesc('return_items.id');

            return DataTables::of($returns)
                ->addIndexColumn()
                ->addColumn('supply_id', function ($return) {
                    return $return->supply_id;
                })
                ->addColumn('product_name', function ($return) {
                    return $return->product->name;
                })
                ->addColumn('status', function ($return) {
                    return $return->status;
                })
                ->addColumn('action', function ($return) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('returns.show', $return->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('returns.edit', $return->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-retur',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $return->id,
                            ],
                        ],
                    ]);
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('retur.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('retur.create', [
            'supplies' => Supply::with(['jobOrder.customerVehicle.customer', 'jobOrder.customerVehicle.vehicle'])
                ->whereIn('status', ['processed', 'completed'])
                ->get(),
            'products' => Product::all()
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supply_id' => 'required|exists:supplies,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.order_item_id' => 'nullable|exists:order_items,id',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.reason' => 'required|string|max:255'
        ]);

        // dd($request->all());

        DB::transaction(function () use ($validated) {
            foreach ($validated['items'] as $item) {
                ReturnItem::create([
                    'supply_id' => $validated['supply_id'],
                    'product_id' => $item['product_id'],
                    'order_item_id' => $item['order_item_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'reason' => $item['reason'],
                    'status' => 'approved'
                ]);

                // Update stok produk
                $product = Product::find($item['product_id']);
                $product->stok += $item['quantity'];
                $product->save();
            }
        });

        return redirect()->route('returns.index')->with('success', 'Retur berhasil diajukan');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $returnItem = ReturnItem::with('supply', 'product', 'orderItem', 'processor')->find($id);
        return view('retur.show', compact('returnItem'));
    }

    public function updateStatus(Request $request, ReturnItem $returnItem)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'notes' => 'nullable|string'
        ]);

        $returnItem->update([
            'status' => $request->status,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
            'reason' => $request->notes ? $returnItem->reason . "\nCatatan: " . $request->notes : $returnItem->reason
        ]);

        return back()->with('success', 'Status retur berhasil diperbarui');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $retur = ReturnItem::with('supply', 'product')->find($id);
        $supplies = Supply::with(['jobOrder.customerVehicle.customer', 'jobOrder.customerVehicle.vehicle'])
            ->whereIn('status', ['processed', 'completed'])
            ->get();
        return view('retur.edit', compact('retur', 'supplies'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {

        // dd($request->all());
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:1',
            'reason' => 'nullable|string|max:255'
        ]);

        DB::transaction(function () use ($validated, $id) {
            $retur = ReturnItem::find($id);
            $retur->reason = $validated['reason'];

            $quantityDiff = $validated['quantity'] - $retur->quantity;

            $retur->quantity = $validated['quantity'];


            if ($retur->status == 'approved') {
                // Update stok produk
                $product = Product::find($validated['product_id']);
                $product->stok += $quantityDiff;

                $product->save();
            }

            $retur->save();
        });

        return redirect()->route('returns.index')->with('success', 'Retur berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $retur = ReturnItem::find($id);

        if ($retur) {
            $retur->delete();
            return redirect()->route('returns.index')->with('success', 'Retur berhasil dihapus!');
        } else {
            return redirect()->route('returns.index')->with('error', 'Data Retur Tidak Di Temukan!');
        }
    }
}
