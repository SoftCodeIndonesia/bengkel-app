<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {



            $data = StockOpname::with(['creator'])
                ->select('*')
                ->orderByDesc('id');


            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('creator', function ($row) {
                    return $row->creator->name;
                })
                ->addColumn('format_date', function ($row) {
                    return $row->opname_date->format('d-M-Y');
                })
                ->addColumn('status_badge', function ($row) {
                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full ' . $row->statusColor() . '">' . ucfirst($row->statusText()) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $items = [
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('stock-opname.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('stock-opname.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                    ];

                    if ($row->status != 'completed' && $row->status != 'progress') {
                        $items[] = [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-jo',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->unique_id ?? '',
                            ],
                        ];
                    }

                    return ActionDropdown::render($items);
                })
                // ->orderColumn('service_at', 'service_at $1')
                // ->orderColumn('formatted_total', 'total $1')
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }
        return view('opnames.index');
    }

    public function create()
    {
        $totalProducts = Product::where('tipe', '!=', 'jasa')->count();
        return view('opnames.create', compact('totalProducts'));
    }

    public function edit(string $id)
    {
        $opname = StockOpname::with('items', 'items.product')->find($id);
        // dd($opname);
        return view('opnames.edit', compact('opname'));
    }

    public function createForm(Request $request)
    {
        return view('opnames.form');
    }
    public function printForm(Request $request)
    {

        $product_ids = collect($request->items)->pluck('product_id');
        $products = Product::whereIn('id', $product_ids)->get();
        $data['notes'] = $request->notes;
        $data['tanggal'] = $request->opname_date;
        $data['type'] = 'STOK OPNAME';
        $data['customer_name'] = '';
        return view('opnames.print', compact('products', 'data'));
    }


    public function store(Request $request)
    {


        $request->validate([
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.physical_stock' => 'required|integer|min:0',
            'items.*.notes' => 'nullable|string'
        ]);

        DB::transaction(function () use ($request) {
            $opname = StockOpname::create([
                'opname_number' => $request->opname_number,
                'opname_date' => $request->opname_date,
                'created_by' => auth()->id(),
                'notes' => $request->notes,
                'status' => 'completed'
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);

                $opname->items()->create([
                    'product_id' => $item['product_id'],
                    'system_stock' => $product->stok,
                    'physical_stock' => $item['physical_stock'],
                    'difference' => $item['physical_stock'] - $product->stok,
                    'unit_price' => $product->unit_price,
                    'total_difference' => ($item['physical_stock'] - $product->stok) * $product->unit_price,
                    'notes' => $item['notes'] ?? null
                ]);

                // Update stock
                $product->update(['stok' => $item['physical_stock']]);
            }
        });

        return redirect()->route('stock-opname.index')->with('success', 'Stok opname berhasil disimpan');
    }

    public function update(Request $request, StockOpname $stockOpname)
    {
        $request->validate([
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.physical_stock' => 'required|integer|min:0',
            'items.*.notes' => 'nullable|string'
        ]);

        DB::transaction(function () use ($request, $stockOpname) {
            // Update header
            $stockOpname->update([
                'opname_date' => $request->opname_date,
                'notes' => $request->notes
            ]);

            // Update items
            foreach ($request->items as $itemData) {
                $item = $stockOpname->items()->where('product_id', $itemData['product_id'])->first();

                if ($item) {
                    $item->update([
                        'physical_stock' => $itemData['physical_stock'],
                        'difference' => $itemData['difference'],
                        'total_difference' => $item->unit_price * $itemData['difference'],
                        'notes' => $itemData['notes'] ?? null
                    ]);

                    // Update stock produk jika status completed
                    if ($stockOpname->status === 'completed') {
                        Product::where('id', $itemData['product_id'])
                            ->update(['stok' => $itemData['physical_stock']]);
                    }
                }
            }
        });

        return redirect()->route('stock-opname.show', $stockOpname->id)
            ->with('success', 'Stok opname berhasil diperbarui');
    }

    public function show(StockOpname $stockOpname)
    {
        return view('opnames.show', compact('stockOpname'));
    }

    public function print(string $id)
    {


        $opename = StockOpname::with('items', 'creator')->find($id);

        $data['unique_id'] = $opename->unique_id;
        $data['type'] = 'STOK OPNAME';
        $data['customer_name'] = '';
        $data['tanggal'] = $opename->opename_date->format('d M Y H:i');
        return view('opnames.print', compact('opename', 'data'));
    }

    public function getProducts(Request $request)
    {
        $page = $request->input('page', 1);
        $perPage = 50; // Load 50 produk per request

        $products = Product::orderBy('name')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return response()->json([
            'products' => $products,
            'has_more' => ($page * $perPage) < Product::count()
        ]);
    }
}
