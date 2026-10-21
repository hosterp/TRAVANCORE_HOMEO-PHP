<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $department = trim((string) $request->input('department', ''));

        $departments = Employee::query()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->selectRaw('department, count(*) as total')
            ->groupBy('department')
            ->orderBy('department')
            ->get();

        $employees = Employee::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->when($department !== '', fn ($query) => $query->where('department', $department))
            ->where('active', true)
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('pharmacy.employees.index', [
            'employees' => $employees,
            'departments' => $departments,
            'q' => $q,
            'department' => $department,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.employees.form', [
            'employee' => new Employee(['active' => true, 'department' => 'Administration']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Employee::query()->create($this->validated($request));

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee '.$employee->name.' created.');
    }

    public function edit(Employee $employee): View
    {
        return view('pharmacy.employees.form', [
            'employee' => $employee,
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validated($request));

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee updated.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'department' => ['nullable', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'active' => ['nullable', 'boolean'],
            'color' => ['nullable', 'string', 'max:16'],
        ]) + [
            'active' => $request->boolean('active', true),
        ];
    }
}
