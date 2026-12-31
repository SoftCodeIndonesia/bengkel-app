<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;
use Yajra\DataTables\Facades\DataTables;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        if ($request->ajax()) {
            $data = Customer::select('*')->orderByDesc('id');
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('customers.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('customers.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'form',
                            'label' => 'Hapus',
                            'action' => route('customers.destroy', $row->id),
                            'method' => 'DELETE',
                            'confirm' => 'Apakah Anda yakin ingin menghapus pelanggan ini?',
                            'color' => 'red',
                            'icon' => 'trash',
                        ],
                    ]);
                })
                ->rawColumns(['action'])
                ->make(true);
        }



        return view('customers.index');
    }
    public function optionSelect(Request $request)
    {

        $data = Customer::select('*')->orderByDesc('id');
        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('action', function ($row) {

                $btn = '<button type="button" data-id="' . $row->id . '" data-name="' . $row->name . '" class="select-customer text-white bg-green-800 px-5 py-1 rounded-lg">Pilih';
                $btn .= '</button>';

                return $btn;
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('customers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'vehicles' => 'sometimes|array',
            'vehicles.*.merk' => 'required_with:vehicles|string|max:255',
            'vehicles.*.tipe' => 'required_with:vehicles|string|max:255',
            'vehicles.*.no_pol' => 'required_with:vehicles|string|max:20',
        ]);

        DB::transaction(function () use ($validated) {
            // Buat customer
            $vehiclesToAttach = [];
            $customer = Customer::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
            ]);

            // Jika ada kendaraan yang ditambahkan
            if (isset($validated['vehicles'])) {
                foreach ($validated['vehicles'] as $vehicleData) {
                    // Cari atau buat kendaraan
                    $vehicle = Vehicle::firstOrCreate(
                        ['no_pol' => $vehicleData['no_pol']],
                        [
                            'merk' => $vehicleData['merk'],
                            'tipe' => $vehicleData['tipe'],
                            'no_pol' => $vehicleData['no_pol'],
                        ]
                    );

                    $vehiclesToAttach[] = $vehicle->id;
                    // Hubungkan dengan customer

                }
            }

            $customer->vehicles()->attach($vehiclesToAttach);
        });

        return redirect()->route('customers.index')
            ->with('success', 'Pelanggan baru berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Customer $customer)
    {

        return view('customers.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email,' . $customer->id,
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
        ]);

        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Data pelanggan berhasil diperbarui');
    }

    public function destroy(Customer $customer)
    {
        DB::transaction(function () use ($customer) {
            $customer->vehicles()->detach();
            $customer->delete();
        });

        return redirect()->route('customers.index')
            ->with('success', 'Pelanggan berhasil dihapus');
    }

    public function search(Request $request)
    {
        $search = $request->get('q');

        $customers = Customer::when($search, function ($query) use ($search) {
            return $query->where('name', 'like', "%$search%")
                ->orWhere('phone', 'like', "%$search%");
        })
            ->limit(10)
            ->get()
            ->map(function ($customer) {
                return [
                    'value' => $customer->id,
                    'text' => $customer->name,
                    'phone' => $customer->phone
                ];
            });

        return response()->json($customers);
    }

    public function getDetails(string $id)
    {
        $customer = Customer::find($id);
        return response()->json([
            'success' => true,
            'customer' => $customer,
        ]);
    }
}
