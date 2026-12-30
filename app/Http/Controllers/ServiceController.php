<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SubletServiceVendor;
use App\Models\Supplier;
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

            $data = Product::with(['subletVendors.supplier'])
                ->whereIn('tipe', ['jasa', 'sublet'])
                ->when(in_array($category, ['jasa', 'sublet'], true), function ($q) use ($category) {
                    $q->where('tipe', $category);
                })
                ->select('products.*');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('category_badge', function ($row) {
                    if ($row->tipe === 'sublet') {
                        return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-600/30 text-purple-300 border border-purple-500/40">Sublet</span>';
                    }

                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-600/30 text-blue-300 border border-blue-500/40">Jasa Reguler</span>';
                })
                ->addColumn('formatted_price', function ($row) {
                    if ($row->tipe === 'sublet') {
                        $vendors = $row->subletVendors;
                        if ($vendors->isEmpty()) {
                            return '<span class="text-gray-400">-</span>';
                        }

                        $minSell = (float) $vendors->min('selling_price');
                        $maxSell = (float) $vendors->max('selling_price');
                        $minCost = (float) $vendors->min('vendor_cost');
                        $maxCost = (float) $vendors->max('vendor_cost');

                        $sellLabel = $minSell === $maxSell
                            ? 'Rp ' . number_format($minSell, 0, ',', '.')
                            : 'Rp ' . number_format($minSell, 0, ',', '.') . ' – Rp ' . number_format($maxSell, 0, ',', '.');

                        $costLabel = $minCost === $maxCost
                            ? 'Rp ' . number_format($minCost, 0, ',', '.')
                            : 'Rp ' . number_format($minCost, 0, ',', '.') . ' – Rp ' . number_format($maxCost, 0, ',', '.');

                        return '<div class="text-white">Jual: ' . $sellLabel . '</div>'
                            . '<div class="text-xs text-gray-400">Vendor: ' . $costLabel . '</div>';
                    }

                    return 'Rp ' . number_format($row->unit_price, 0, ',', '.');
                })
                ->addColumn('formatted_frt', function ($row) {
                    if ($row->tipe === 'sublet') {
                        $vendors = $row->subletVendors;
                        if ($vendors->isEmpty()) {
                            return '<span class="text-gray-400">Belum ada vendor</span>';
                        }

                        $names = $vendors
                            ->map(function ($v) {
                                $name = e($v->supplier->name ?? 'Vendor #' . $v->supplier_id);
                                $frt = rtrim(rtrim(number_format((float) ($v->frt ?? 1), 2, '.', ''), '0'), '.');
                                return "{$name} (FRT {$frt})";
                            })
                            ->implode(', ');

                        return '<div class="text-gray-200">' . $names . '</div>'
                            . '<div class="text-xs text-purple-300">' . $vendors->count() . ' vendor</div>';
                    }

                    return e((string) $row->stok);
                })
                ->addColumn('action', function ($row) {
                    $btn = '<div class="flex justify-end gap-2">';
                    $btn .= '<a href="' . route('services.edit', $row->id) . '" class="p-2 text-green-600 hover:bg-green-50 rounded-lg">';
                    $btn .= '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>';
                    $btn .= '</a>';

                    $btn .= '<form class="inline" action="' . route('services.destroy', $row->id) . '" method="POST">';
                    $btn .= csrf_field();
                    $btn .= method_field('DELETE');
                    $btn .= '<button type="submit" onclick="return confirm(\'Apakah Anda yakin ingin menghapus jasa ini?\')" class="p-2 text-red-600 hover:bg-red-50 rounded-lg">';
                    $btn .= '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
                    $btn .= '</button>';
                    $btn .= '</form>';
                    $btn .= '</div>';

                    return $btn;
                })
                ->rawColumns(['category_badge', 'formatted_price', 'formatted_frt', 'action'])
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
