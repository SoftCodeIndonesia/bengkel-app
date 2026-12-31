<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use App\Http\Controllers\Controller;
use App\Support\ActionDropdown;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {

            $data = Employee::query()->orderByDesc('id');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('photo', function ($row) {
                    return $row->photo
                        ? '<img src="' . asset('storage/' . $row->photo) . '" class="w-10 h-10 rounded-full object-cover">'
                        : '<div class="w-10 h-10 rounded-full bg-gray-600 flex items-center justify-center text-white">' . strtoupper(substr($row->name, 0, 1)) . '</div>';
                })
                ->addColumn('action', function ($row) {
                    return ActionDropdown::render([
                        [
                            'type' => 'link',
                            'label' => 'Detail',
                            'href' => route('employees.show', $row->id),
                            'color' => 'blue',
                            'icon' => 'eye',
                        ],
                        [
                            'type' => 'link',
                            'label' => 'Edit',
                            'href' => route('employees.edit', $row->id),
                            'color' => 'yellow',
                            'icon' => 'edit',
                        ],
                        [
                            'type' => 'button',
                            'label' => 'Hapus',
                            'class' => 'delete-karyawan',
                            'color' => 'red',
                            'icon' => 'trash',
                            'attrs' => [
                                'data-id' => $row->id,
                                'data-name' => $row->name,
                            ],
                        ],
                    ]);
                })

                ->rawColumns(['photo', 'action'])
                ->make(true);
        }
        return view('employees.index');
    }

    public function create()
    {
        return view('employees.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'position' => 'required|string|max:255',
            'hire_date' => 'required|date',
            'salary' => 'nullable|numeric',
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('employee-photos', 'public');
        }

        Employee::create($validated);

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil ditambahkan');
    }

    public function show(Employee $employee)
    {
        return view('employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email,' . $employee->id,
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'position' => 'required|string|max:255',
            'hire_date' => 'required|date',
            'salary' => 'nullable|numeric',
        ]);

        if ($request->hasFile('photo')) {
            // Hapus foto lama jika ada
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $validated['photo'] = $request->file('photo')->store('employee-photos', 'public');
        }

        $employee->update($validated);

        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil diperbarui');
    }

    public function destroy(Employee $employee)
    {
        if ($employee->photo) {
            Storage::disk('public')->delete($employee->photo);
        }

        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil dihapus');
    }

    public function datatable()
    {
        $employees = Employee::query()->orderByDesc('id');

        return datatables()->eloquent($employees)
            ->addIndexColumn()
            ->addColumn('photo', function ($row) {
                return $row->photo
                    ? '<img src="' . asset('storage/' . $row->photo) . '" class="w-10 h-10 rounded-full object-cover">'
                    : '<div class="w-10 h-10 rounded-full bg-gray-600 flex items-center justify-center text-white">' . strtoupper(substr($row->name, 0, 1)) . '</div>';
            })
            ->addColumn('action', function ($row) {
                return ActionDropdown::render([
                    [
                        'type' => 'link',
                        'label' => 'Detail',
                        'href' => route('employees.show', $row->id),
                        'color' => 'blue',
                        'icon' => 'eye',
                    ],
                    [
                        'type' => 'link',
                        'label' => 'Edit',
                        'href' => route('employees.edit', $row->id),
                        'color' => 'yellow',
                        'icon' => 'edit',
                    ],
                    [
                        'type' => 'button',
                        'label' => 'Hapus',
                        'color' => 'red',
                        'icon' => 'trash',
                        'attrs' => [
                            'onclick' => 'confirmDelete(' . (int) $row->id . ')',
                        ],
                    ],
                ]);
            })
            ->rawColumns(['photo', 'action'])
            ->toJson();
    }
}
