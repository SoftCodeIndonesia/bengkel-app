<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SubletServiceVendor;
use App\Models\Supplier;
use App\Support\ActionDropdown;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $category = $request->input('category');

            $data = Product::query()
                ->leftJoin('sublet_service_vendors', 'sublet_service_vendors.product_id', '=', 'products.id')
                ->leftJoin('suppliers', 'suppliers.id', '=', 'sublet_service_vendors.supplier_id')
                ->whereIn('products.tipe', ['jasa', 'sublet'])
                ->when(in_array($category, ['jasa', 'sublet'], true), function ($q) use ($category) {
                    $q->where('products.tipe', $category);
                })
                ->select([
                    'products.id',
                    'products.name',
                    'products.tipe',
                    'products.unit_price',
                    'products.stok',
                    'products.created_at',
                    'sublet_service_vendors.id as sublet_vendor_row_id',
                    'sublet_service_vendors.vendor_cost as sublet_vendor_cost',
                    'sublet_service_vendors.selling_price as sublet_selling_price',
                    'sublet_service_vendors.frt as sublet_frt',
                    'suppliers.name as vendor_name',
                ])
                ->orderByDesc('products.created_at')
                ->orderByDesc('products.id')
                ->orderByDesc('sublet_service_vendors.id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('category_badge', function ($row) {
                    if ($row->tipe === 'sublet') {
                        return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-600/30 text-purple-300 border border-purple-500/40">Sublet</span>';
                    }

                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-600/30 text-blue-300 border border-blue-500/40">Jasa Reguler</span>';
                })
                ->addColumn('vendor_name', function ($row) {
                    if ($row->tipe === 'sublet') {
                        return e($row->vendor_name ?: '-');
                    }

                    return '-';
                })
                ->filterColumn('vendor_name', function ($query, $keyword) {
                    $query->where('suppliers.name', 'like', "%{$keyword}%");
                })
                ->addColumn('formatted_price', function ($row) {
                    if ($row->tipe === 'sublet') {
                        if ($row->sublet_vendor_row_id === null) {
                            return '<span class="text-gray-400">-</span>';
                        }

                        $sell = (float) ($row->sublet_selling_price ?? 0);
                        $cost = (float) ($row->sublet_vendor_cost ?? 0);

                        return '<div class="text-white">Jual: Rp ' . number_format($sell, 0, ',', '.') . '</div>'
                            . '<div class="text-xs text-gray-400">Vendor: Rp ' . number_format($cost, 0, ',', '.') . '</div>';
                    }

                    return 'Rp ' . number_format((float) $row->unit_price, 0, ',', '.');
                })
                ->addColumn('formatted_frt', function ($row) {
                    $val = $row->tipe === 'sublet'
                        ? (float) ($row->sublet_frt ?? 1)
                        : (float) $row->stok;

                    return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') ?: '0';
                })
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('services.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'form',
                            'label' => 'Hapus',
                            'action' => route('services.destroy', $row->id),
                            'method' => 'DELETE',
                            'confirm' => 'Apakah Anda yakin ingin menghapus jasa ini?',
                            'color' => 'red',
                            'icon' => 'trash',
                        ],
                    ]);
                })
                ->rawColumns(['category_badge', 'formatted_price', 'action'])
                ->make(true);
        }

        return view('services.index');
    }

    public function create()
    {
        $subletVendors = Supplier::sublet()->orderBy('name')->get();

        return view('services.create', compact('subletVendors'));
    }

    public function store(Request $request)
    {
        $tipe = $request->input('tipe', 'jasa');

        if ($tipe === 'sublet') {
            $validated = $this->validateSubletService($request);

            DB::transaction(function () use ($validated) {
                $vendors = collect($validated['vendors'])->map(function ($vendor) {
                    $frt = (float) $vendor['frt'];
                    return [
                        'supplier_id' => $vendor['supplier_id'],
                        'vendor_cost' => (float) $vendor['vendor_cost'],
                        'frt' => $frt,
                        'selling_price' => (float) $vendor['selling_price'],
                        'notes' => $vendor['notes'] ?? null,
                    ];
                });

                $minCost = (float) $vendors->min('vendor_cost');
                $minSell = (float) $vendors->min('selling_price');

                $product = Product::create([
                    'name' => $validated['name'],
                    'tipe' => 'sublet',
                    'buying_price' => $minCost,
                    'unit_price' => $minSell,
                    'stok' => 0,
                    'description' => $validated['description'] ?? '',
                ]);

                foreach ($vendors as $vendor) {
                    $product->subletVendors()->create($vendor);
                }
            });

            return redirect()->route('services.index')->with('success', 'Jasa sublet berhasil ditambahkan');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'tipe' => 'nullable|in:jasa,sublet',
            'unit_price' => 'required|numeric|min:0',
            'stok' => 'required|numeric|min:0',
        ], [
            'name.required' => 'Nama jasa wajib diisi',
            'unit_price.required' => 'Harga wajib diisi',
            'unit_price.numeric' => 'Harga harus berupa angka',
            'stok.numeric' => 'FRT harus berupa angka',
        ]);

        Product::create([
            'name' => $request->name,
            'tipe' => 'jasa',
            'unit_price' => $request->unit_price,
            'stok' => $request->stok,
            'description' => $request->description ?? '',
        ]);

        return redirect()->route('services.index')->with('success', 'Jasa berhasil ditambahkan');
    }

    public function edit(Product $service)
    {
        $service->load('subletVendors.supplier');
        $subletVendors = Supplier::sublet()->orderBy('name')->get();

        return view('services.edit', compact('service', 'subletVendors'));
    }

    public function update(Request $request, Product $service)
    {
        $tipe = $request->input('tipe', $service->tipe);

        if ($tipe === 'sublet') {
            $validated = $this->validateSubletService($request);

            DB::transaction(function () use ($service, $validated) {
                $vendors = collect($validated['vendors'])->map(function ($vendor) {
                    $frt = (float) $vendor['frt'];
                    return [
                        'supplier_id' => $vendor['supplier_id'],
                        'vendor_cost' => (float) $vendor['vendor_cost'],
                        'frt' => $frt,
                        'selling_price' => (float) $vendor['selling_price'],
                        'notes' => $vendor['notes'] ?? null,
                    ];
                });

                $minCost = (float) $vendors->min('vendor_cost');
                $minSell = (float) $vendors->min('selling_price');

                $service->update([
                    'name' => $validated['name'],
                    'tipe' => 'sublet',
                    'buying_price' => $minCost,
                    'unit_price' => $minSell,
                    'stok' => 0,
                    'description' => $validated['description'] ?? '',
                ]);

                $keepSupplierIds = $vendors->pluck('supplier_id')->map(fn ($id) => (int) $id)->all();
                $service->subletVendors()->whereNotIn('supplier_id', $keepSupplierIds)->delete();

                foreach ($vendors as $vendor) {
                    $service->subletVendors()->updateOrCreate(
                        ['supplier_id' => $vendor['supplier_id']],
                        [
                            'vendor_cost' => $vendor['vendor_cost'],
                            'frt' => $vendor['frt'],
                            'selling_price' => $vendor['selling_price'],
                            'notes' => $vendor['notes'],
                        ]
                    );
                }
            });

            return redirect()->route('services.index')->with('success', 'Jasa sublet berhasil diperbarui');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'tipe' => 'nullable|in:jasa,sublet',
            'unit_price' => 'required|numeric|min:0',
            'stok' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $service) {
            $service->update([
                'name' => $request->name,
                'tipe' => 'jasa',
                'unit_price' => $request->unit_price,
                'stok' => $request->stok,
                'description' => $request->description ?? $service->description,
            ]);

            $service->subletVendors()->delete();
        });

        return redirect()->route('services.index')->with('success', 'Jasa berhasil diperbarui');
    }

    public function destroy(Product $service)
    {
        $service->delete();

        return redirect()->route('services.index')->with('success', 'Jasa berhasil dihapus');
    }

    private function validateSubletService(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'tipe' => 'required|in:sublet',
            'description' => 'nullable|string',
            'vendors' => 'required|array|min:1',
            'vendors.*.supplier_id' => [
                'required',
                'distinct',
                Rule::exists('suppliers', 'id')->whereIn('type', ['sublet', 'both']),
            ],
            'vendors.*.vendor_cost' => 'required|numeric|min:0',
            'vendors.*.frt' => 'required|numeric|gt:0',
            'vendors.*.selling_price' => 'required|numeric|min:0',
            'vendors.*.notes' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Nama jasa sublet wajib diisi',
            'vendors.required' => 'Minimal pilih 1 vendor sublet.',
            'vendors.min' => 'Minimal pilih 1 vendor sublet.',
            'vendors.*.supplier_id.required' => 'Vendor sublet wajib dipilih.',
            'vendors.*.supplier_id.distinct' => 'Vendor sublet tidak boleh duplikat dalam satu jasa.',
            'vendors.*.supplier_id.exists' => 'Vendor harus bertipe Vendor Sublet atau Keduanya.',
            'vendors.*.vendor_cost.required' => 'Harga vendor wajib diisi.',
            'vendors.*.frt.required' => 'FRT wajib diisi.',
            'vendors.*.frt.gt' => 'FRT harus lebih besar dari 0.',
            'vendors.*.selling_price.required' => 'Harga jual wajib diisi.',
        ]);
    }
}
