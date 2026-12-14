<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,archived']]);
        $query = User::with('department')->orderBy('name')->orderBy('id');
        if (! empty($data['q'])) {
            $term = $data['q'];
            $query->where(function ($query) use ($term): void {
                $query->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')->orWhere('employee_code', 'like', '%'.$term.'%');
            });
        }
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        return view('employees.index', ['employees' => $query->paginate(15)->withQueryString()]);
    }

    public function create(): View
    {
        return view('employees.form', ['employee' => new User, 'departments' => Department::orderBy('name')->get()]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        User::create(collect($request->validated())->except('password_confirmation')->all());

        return redirect()->route('employees.index')->with('success', 'Employee created. Share the initial password privately.');
    }

    public function edit(User $employee): View
    {
        return view('employees.form', ['employee' => $employee, 'departments' => Department::orderBy('name')->get()]);
    }

    public function update(EmployeeRequest $request, User $employee): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $employee->update($data);

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function archive(User $employee): RedirectResponse
    {
        abort_if($employee->role === 'admin', 422, 'Administrator accounts cannot be archived here.');
        $employee->status = 'archived';
        $employee->save();

        return back()->with('success', 'Employee archived. Account access is disabled.');
    }

    public function restore(User $employee): RedirectResponse
    {
        $employee->status = 'active';
        $employee->save();

        return back()->with('success', 'Employee restored.');
    }
}
