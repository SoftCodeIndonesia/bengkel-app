<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Imports\SparepartImport;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;
use App\Imports\SparepartAndServiceImport;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Product::where('tipe', '!=', 'jasa')->select('*')->orderByDesc('id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('checkbox', function ($row) {
                    return '<input type="checkbox" class="row-checkbox" value="' . $row->id . '">';
                })
                ->addColumn('buying_price', function ($row) {
                    return 'Rp ' . number_format($row->buying_price, 0, ',', '.');
                })
                ->addColumn('formatted_price', function ($row) {
                    return 'Rp ' . number_format($row->unit_price, 0, ',', '.');
                })
                ->addColumn('margin', function ($row) {
                    return $row->margin . '%';
                })
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('products.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('products.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'remove-produk',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->name,
                            ],
                        ],
                    ]);
                })
                ->rawColumns(['checkbox', 'action'])
                ->make(true);
        }

        return view('products.index');
    }
    public function info(Request $request)
    {
        if ($request->ajax()) {
            $data = Product::where('tipe', '!=', 'jasa')->select('*')->orderByDesc('id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('checkbox', function ($row) {
                    return '<input type="checkbox" class="row-checkbox" value="' . $row->id . '">';
                })
                ->addColumn('buying_price', function ($row) {
                    return 'Rp ' . number_format($row->buying_price, 0, ',', '.');
                })
                ->addColumn('formatted_price', function ($row) {
                    return 'Rp ' . number_format($row->unit_price, 0, ',', '.');
                })
                ->addColumn('margin', function ($row) {
                    return $row->margin . '%';
                })
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('products.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('products.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'form',
                            'label' => 'Hapus',
                            'action' => route('products.destroy', $row->id),
                            'method' => 'DELETE',
                            'confirm' => 'Apakah Anda yakin ingin menghapus sparepart ini?',
                            'color' => 'red',
                            'icon' => 'trash',
                        ],
                    ]);
                })
                ->rawColumns(['checkbox', 'action'])
                ->make(true);
        }

        return view('sparepart.info.index');
    }

    public function create()
    {
        return view('products.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($request) {
                    $slug = Str::slug($value . ' ' . $request->grade);

                    if (\App\Models\Product::where('slug', $slug)->exists()) {
                        $fail('Sparepart dengan nama ' . $value . ' sudah ada!');
                    }
                },
            ],
            'part_number' => 'nullable|string|unique:products,part_number',
            'description' => 'nullable|string',
            'margin' => 'nullable|numeric|min:0',
            'buying_price' => 'nullable|numeric|min:0',
            'tipe' => 'required|in:part,oli,material',
            'unit_price' => 'required|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'grade' => 'nullable',
        ], [
            'name.required' => 'Nama sparepart wajib diisi',
            'unit_price.required' => 'Harga satuan wajib diisi',
            'unit_price.numeric' => 'Harga harus berupa angka',
            'buying_price.required' => 'Harga beli wajib diisi',
            'buying_price.numeric' => 'Harga beli berupa angka',
        ]);


        Product::create([
            'name' => $request->name,
            'tipe' => $request->tipe,
            'buying_price' => $request->buying_price,
            'part_number' => $request->part_number,
            'description' => $request->description ?? '-',
            'margin' => $request->margin,
            'unit_price' => $request->unit_price,
            'stok' => 0,
            'grade' => $request->grade,
        ]);

        return redirect()->route('products.index')->with('success', 'Sparepart berhasil ditambahkan');
    }

    public function show(Product $product)
    {
        // $product = Product::find($id);
        return view('sparepart.info.show', compact('product'));
    }

    public function edit(Product $product)
    {
        return view('products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($product) {
                    $slug = Str::slug($value . ' ' . $product->grade);
                    $query = Product::where('slug', $slug)
                        ->where('id', '!=', $product->id);

                    if ($query->exists()) {
                        $fail("Sparepart dengan nama " . $value . " sudah ada!");
                    }
                },
            ],
            'unit_price' => 'required|numeric|min:0',
            'buying_price' => 'required|numeric|min:0',
            'margin' => 'required|numeric|min:0',
            'grade' => 'nullable',
        ]);

        $productData = [
            'name' => $request->name,
            'tipe' => $request->tipe,
            'buying_price' => $request->buying_price,
            'part_number' => $request->part_number,
            'description' => $request->description ?? '-',
            'margin' => $request->margin,
            'unit_price' => $request->unit_price,
            'grade' => $request->grade,
        ];



        $product->update($productData);

        return redirect()->route('products.index')->with('success', 'Sparepart berhasil diperbarui');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Sparepart berhasil dihapus');
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->ids;
        Product::whereIn('id', $ids)->delete();

        return response()->json(['success' => true]);
    }

    public function quickCreate(Request $request)
    {
        // var_dump($request->all());
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'buying_price' => 'required|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'margin' => 'required|numeric|min:0',
            'code' => 'nullable',
            'tipe' => 'required',
            'grade' => 'required'
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'buying_price' => $validated['buying_price'],
            'unit_price' => $validated['unit_price'],
            'margin' => $validated['margin'],
            'tipe' => $validated['tipe'],
            'grade' => $validated['grade'],
            'stok' => 0,
            'min_stock' => 1,
            'part_number' => $validated['code'],
            'created_by' => auth()->id(),
            'description' => '',
        ]);

        return response()->json([
            'success' => true,
            'product' => $product
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);

        Excel::import(new SparepartAndServiceImport, $request->file('file'));

        return redirect()->route('products.index')->with('success', 'Data sparepart berhasil diimport!');
    }
}
