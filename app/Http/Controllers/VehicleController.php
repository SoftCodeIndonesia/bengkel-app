<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\FollowUp;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\Vehicle;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\CustomerVehicle;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;
use Yajra\DataTables\Facades\DataTables;

class VehicleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = CustomerVehicle::select('*');

            if ($request->search) {
                $data = $data->whereHas('customer', function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->search['value'] . '%');
                })->orWhereHas('vehicle', function ($query) use ($request) {
                    $query->where('merk', 'like', '%' . $request->search['value'] . '%');
                })->orWhereHas('vehicle', function ($query) use ($request) {
                    $query->where('no_pol', 'like', '%' . $request->search['value'] . '%');
                })->orWhereHas('vehicle', function ($query) use ($request) {
                    $query->where('tipe', 'like', '%' . $request->search['value'] . '%');
                });
            }

            $data->orderByDesc('id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('customer', function ($row) {
                    return $row->customer->name;
                })
                ->addColumn('id', function ($row) {
                    return $row->id;
                })
                ->addColumn('merk', function ($row) {
                    return $row->vehicle->merk;
                })
                ->addColumn('tipe', function ($row) {
                    return $row->vehicle->tipe;
                })
                ->addColumn('no_pol', function ($row) {
                    return $row->vehicle->no_pol;
                })
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('vehicles.show', $row->vehicle_id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('vehicles.edit', $row->vehicle_id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-vehicle',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->customer->name ?? '',
                                'data-vehicle' => trim(($row->vehicle->merk ?? '') . ' ' . ($row->vehicle->tipe ?? '')),
                            ],
                        ],
                    ]);
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('vehicles.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $customers = Customer::all();
        return view('vehicles.create', compact('customers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'merk' => 'required|string|max:255',
            'tipe' => 'required|string|max:255',
            'no_pol' => 'required|string|max:20|unique:vehicles',
            'customer_id' => 'required|exists:customers,id'
        ]);

        $vehicle = Vehicle::create($request->only(['merk', 'tipe', 'no_pol']));

        // Create relationship in customer_vehicle table
        CustomerVehicle::create([
            'customer_id' => $request->customer_id,
            'vehicle_id' => $vehicle->id
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Data kendaraan berhasil ditambahkan');
    }

    /**
     * Quick search vehicles by plate number, brand/model, or owner name.
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $vehicles = Vehicle::with(['customers' => function ($query) {
            $query->orderByDesc('customer_vehicle.created_at');
        }])
            ->where(function ($query) use ($q) {
                $query->where('no_pol', 'like', "%{$q}%")
                    ->orWhere('merk', 'like', "%{$q}%")
                    ->orWhere('tipe', 'like', "%{$q}%")
                    ->orWhereHas('customers', function ($customerQuery) use ($q) {
                        $customerQuery->where('name', 'like', "%{$q}%");
                    });
            })
            ->orderBy('no_pol')
            ->limit(15)
            ->get();

        return response()->json($vehicles->map(function (Vehicle $v) {
            return [
                'id' => $v->id,
                'no_pol' => $v->no_pol,
                'merk' => $v->merk,
                'tipe' => $v->tipe,
                'customer_name' => $v->customers->first()?->name ?? '-',
                'url' => route('vehicles.show', $v->id),
            ];
        })->values());
    }

    /**
     * Display the specified resource as a comprehensive Vehicle Dashboard.
     */
    public function show(Vehicle $vehicle)
    {
        $ownershipHistory = CustomerVehicle::withTrashed()
            ->with('customer')
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $customer = $ownershipHistory->firstWhere('deleted_at', null)?->customer
            ?? $ownershipHistory->first()?->customer;

        $customerVehicleIds = $ownershipHistory->pluck('id')->all();

        $workOrders = empty($customerVehicleIds)
            ? collect()
            : JobOrder::with([
                'customerVehicle.customer',
                'orderItems.product',
                'sublets.supplier',
                'breakdowns',
                'invoice.cashTransactions.paymentTerm',
            ])
                ->whereIn('customer_vehicle_id', $customerVehicleIds)
                ->where('status', '!=', 'estimation')
                ->orderByDesc('service_at')
                ->orderByDesc('id')
                ->get();

        $estimations = empty($customerVehicleIds)
            ? collect()
            : JobOrder::with(['customerVehicle.customer', 'orderItems.product', 'sublets'])
                ->whereIn('customer_vehicle_id', $customerVehicleIds)
                ->where('status', 'estimation')
                ->orderByDesc('service_at')
                ->orderByDesc('id')
                ->get();

        $workOrderIds = $workOrders->pluck('id')->all();

        $invoices = empty($workOrderIds)
            ? collect()
            : Invoice::with(['cashTransactions.paymentTerm', 'paymentTerms', 'jobOrder'])
                ->where('tipe', 'services')
                ->whereIn('reference_id', $workOrderIds)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

        $appointments = Appointment::with(['customer', 'createdBy'])
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $followUps = empty($customerVehicleIds)
            ? collect()
            : FollowUp::with(['customerVehicle.customer', 'jobOrder'])
                ->whereIn('customer_vehicle_id', $customerVehicleIds)
                ->orderByDesc('contact_date')
                ->orderByDesc('created_at')
                ->get();

        // Flatten Sparepart & Jasa history (non-cancelled WOs only)
        $partServiceHistory = collect();
        $totalSparepartCost = 0.0;
        $totalServiceCost = 0.0;

        foreach ($workOrders->where('status', '!=', 'cancelled') as $wo) {
            foreach ($wo->orderItems as $item) {
                $isService = ($item->product?->tipe === 'jasa');
                $lineTotal = (float) ($item->price_after_diskon ?? $item->total_price ?? 0);

                if ($isService) {
                    $totalServiceCost += $lineTotal;
                } else {
                    $totalSparepartCost += $lineTotal;
                }

                $partServiceHistory->push([
                    'date' => $wo->service_at,
                    'km' => $wo->km,
                    'category' => $isService ? 'Jasa' : 'Sparepart',
                    'name' => $item->product?->name ?? 'Item terhapus',
                    'grade' => $item->product?->grade ?? '-',
                    'quantity' => $item->quantity,
                    'total' => $lineTotal,
                    'wo_id' => $wo->id,
                    'wo_unique_id' => $wo->unique_id,
                ]);
            }

            foreach ($wo->sublets->where('status', '!=', 'cancelled') as $sublet) {
                $subletTotal = (float) ($sublet->selling_price ?? 0);
                $totalServiceCost += $subletTotal;

                $partServiceHistory->push([
                    'date' => $wo->service_at,
                    'km' => $wo->km,
                    'category' => 'Jasa',
                    'name' => $sublet->service_name,
                    'grade' => '-',
                    'quantity' => $sublet->quantity,
                    'total' => $subletTotal,
                    'wo_id' => $wo->id,
                    'wo_unique_id' => $wo->unique_id,
                ]);
            }
        }

        $complaintsHistory = $workOrders
            ->filter(fn ($wo) => $wo->breakdowns->isNotEmpty() || filled($wo->notes))
            ->values();

        // KPI metrics
        $kmWorkOrders = $workOrders->filter(fn ($wo) => (float) $wo->km > 0)->values();
        $latestKmWo = $kmWorkOrders->first();
        $prevKmWo = $kmWorkOrders->skip(1)->first();
        $latestKm = $latestKmWo ? (float) $latestKmWo->km : null;
        $latestKmDate = $latestKmWo?->service_at;
        $kmDelta = ($latestKmWo && $prevKmWo) ? max(0.0, (float) $latestKmWo->km - (float) $prevKmWo->km) : null;

        $completedVisits = $workOrders->where('status', 'completed')->count();
        $activeVisits = $workOrders->whereIn('status', ['draft', 'new', 'progress'])->count();
        $totalSpending = (float) $invoices->sum('total');
        $outstandingAmount = (float) $invoices->where('status', '!=', 'paid')->sum(fn ($inv) => $inv->remaining_amount);
        $unpaidInvoiceCount = $invoices->where('status', '!=', 'paid')->count();

        $lastServiceWo = $workOrders->firstWhere('status', 'completed') ?? $workOrders->first();
        $daysSinceLastService = $lastServiceWo && $lastServiceWo->service_at
            ? (int) Carbon::parse($lastServiceWo->service_at)->diffInDays(now())
            : null;

        return view('vehicles.show', compact(
            'vehicle',
            'customer',
            'ownershipHistory',
            'workOrders',
            'estimations',
            'invoices',
            'appointments',
            'followUps',
            'partServiceHistory',
            'complaintsHistory',
            'latestKm',
            'latestKmDate',
            'kmDelta',
            'completedVisits',
            'activeVisits',
            'totalSpending',
            'outstandingAmount',
            'unpaidInvoiceCount',
            'lastServiceWo',
            'daysSinceLastService',
            'totalSparepartCost',
            'totalServiceCost'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Vehicle $vehicle)
    {
        $currentCustomer = $vehicle->customers()->first();



        // dd($currentCustomer);

        return view('vehicles.edit', compact('vehicle', 'currentCustomer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $request->validate([
            'merk' => 'required|string|max:255',
            'tipe' => 'required|string|max:255',
            'no_pol' => 'required|string|max:20|unique:vehicles,no_pol,' . $vehicle->id,
            'customer_id' => 'required|exists:customers,id'
        ]);

        $vehicle->update($request->only(['merk', 'tipe', 'no_pol']));

        // Update relationship
        $customerVehicle = CustomerVehicle::where('vehicle_id', $vehicle->id)->first();
        if ($customerVehicle) {
            $customerVehicle->update(['customer_id' => $request->customer_id]);
        }

        return redirect()->route('vehicles.index')->with('success', 'Data kendaraan berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();
        return redirect()->route('vehicles.index')->with('success', 'Data kendaraan berhasil dihapus');
    }
}
