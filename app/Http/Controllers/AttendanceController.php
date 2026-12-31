<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {



            $data = Attendance::with(['employee'])
                ->select('*')
                ->orderByDesc('id');


            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('employee_name', function ($row) {
                    return $row->employee->name;
                })
                ->addColumn('format_date', function ($row) {
                    return $row->date->format('d-M-Y');
                })
                ->addColumn('status_badge', function ($row) {
                    return '<span class="px-2 py-1 text-xs font-semibold rounded-full ' . $row->statusColor() . '">' . ucfirst($row->statusText()) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $items = [
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('attendances.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('attendances.edit', $row->id),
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

        return view('attendances.index');
    }

    public function create()
    {
        $employees = Employee::orderBy('name')->get();
        $attendance = null;
        return view('attendances.create', compact('employees', 'attendance'));
    }

    public function store(Request $request)
    {


        try {
            $validated = $request->validate([
                'date' => ['required', 'date'],

                // validasi untuk setiap baris karyawan
                'employee_id.*' => ['required', 'exists:employees,id'],
                'status.*' => ['required', 'in:present,late,absent,permit,leave'],
                'check_in.*' => ['nullable', 'date_format:H:i'],
                'check_out.*' => ['nullable', 'date_format:H:i', 'after:check_in.*'],
                'notes.*' => ['nullable', 'string', 'max:255'],
            ]);

            // kalau validasi lolos, lanjut proses simpan
            DB::transaction(function () use ($validated) {
                foreach ($validated['employee_id'] as $index => $employeeId) {
                    Attendance::updateOrCreate(
                        [
                            'employee_id' => $employeeId,
                            'date' => $validated['date'],
                        ],
                        [
                            'status'    => $validated['status'][$index],
                            'check_in'  => $validated['check_in'][$index] ?? null,
                            'check_out' => $validated['check_out'][$index] ?? null,
                            'notes'     => $validated['notes'][$index] ?? null,
                        ]
                    );
                }
            });
            return redirect()->route('attendances.index')->with('success', 'Data absensi berhasil ditambahkan');
        } catch (\Exception $e) {
            return redirect()->route('attendances.index')->with('error', 'Gagal menyimpan data absensi: ' . $e->getMessage());
        }
    }

    public function show(Attendance $attendance)
    {
        return view('attendances.show', compact('attendance'));
    }

    public function edit(Attendance $attendance)
    {
        $employees = Employee::orderBy('name')->get();
        return view('attendances.edit', compact('attendance', 'employees'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i|after:check_in',
            'status' => 'required|in:present,late,absent,leave',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $attendance->update($request->all());

            DB::commit();
            return redirect()->route('attendances.index')->with('success', 'Data absensi berhasil diperbarui');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui data absensi: ' . $e->getMessage());
        }
    }

    public function destroy(Attendance $attendance)
    {
        try {
            DB::beginTransaction();

            $attendance->delete();

            DB::commit();
            return redirect()->route('attendances.index')->with('success', 'Data absensi berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus data absensi: ' . $e->getMessage());
        }
    }

    public function report()
    {


        $employees = Employee::with(['attendances' => function ($query) {
            $query->whereMonth('date', now()->month)
                ->whereYear('date', now()->year);
        }])->get();

        return view('attendances.report', compact('employees'));
    }
}
