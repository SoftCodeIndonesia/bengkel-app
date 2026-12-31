<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $appointments = Appointment::with(['customer', 'vehicle'])
                ->select('appointments.*')
                ->orderByDesc('appointments.id');

            return DataTables::of($appointments)
                ->addIndexColumn()
                ->addColumn('date_time', function ($row) {
                    return $row->date;
                })
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('appointments.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('appointments.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-appointments',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->customer->name ?? '',
                            ],
                        ],
                    ]);
                })
                ->rawColumns(['action', 'status'])
                ->make(true);
        }
        return view('appointments.index');
    }

    public function create()
    {
        $customers = Customer::all();
        return view('appointments.create', compact('customers'));
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'date' => 'required|date',
            'time' => 'required',
            'service_request' => 'nullable|string',
            'notes' => 'nullable|string',
        ], [
            'customer_id.required' => 'Customer wajib diisi',
            'vehicle_id.exists' => 'Kendaraan belum terdaftar',
            'vehicle_id.required' => 'Kendaraan wajib diisi',
            'date.required' => 'Tanggal wajib diisi',
        ]);

        $validated['created_by'] = auth()->id();

        Appointment::create($validated);

        return redirect()->route('appointments.index')->with('success', 'Appointment created successfully.');
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['customer', 'vehicle', 'createdBy']);
        return view('appointments.show', compact('appointment'));
    }

    public function getCustomerVehicles($customerId)
    {
        $customer = Customer::with('vehicles')->findOrFail($customerId);
        return response()->json($customer->vehicles);
    }

    public function edit(Appointment $appointment)
    {

        $appointment->load([
            'customer',
            'vehicle',
        ]);

        return view('appointments.edit', compact('appointment'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'date' => 'required|date',
            'time' => 'required',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'service_request' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $appointment->update($validated);

        return redirect()->route('appointments.show', $appointment->id)
            ->with('success', 'Appointment updated successfully.');
    }
    public function destroy(Appointment $appointment)
    {
        try {
            $appointment->delete();
            return redirect()->route('appointments.index')->with('success', 'Appointment Berhasil Di Hapus');
        } catch (\Throwable $th) {
            return back()->with('error', 'Appointment Gagal Di Hapus');
        }
    }
}
