<?php

namespace App\Http\Controllers\Api;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use App\Http\Controllers\Controller;

class SupplierController extends Controller
{
    public function table(Request $request)
    {
        if ($request->ajax()) {
            $data = Supplier::select('*');

            if ($request->filled('type')) {
                match ($request->input('type')) {
                    Supplier::TYPE_SPAREPART => $data->sparepart(),
                    Supplier::TYPE_SUBLET => $data->sublet(),
                    Supplier::TYPE_BOTH => $data->where('type', Supplier::TYPE_BOTH),
                    default => null,
                };
            }

            $data->orderByDesc('id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $btn = '<div class="flex justify-end gap-2">';
                    $btn .= '<button type="button" data-id="' . $row->id . '" data-name="' . $row->name . '"class="select-supplier bg-green-800 rounded-lg text-white px-5 py-1">Pilih';
                    $btn .= '</button>';

                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
    }
}
