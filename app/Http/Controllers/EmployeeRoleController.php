<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\EmployeeRecords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EmployeeRoleController extends Controller
{
    public function update(Request $request, User $employee, EmployeeRecords $records): RedirectResponse
    {
        Gate::authorize('manage-hr');
        $data = $request->validate(['role' => ['required', 'in:employee,manager,hr,finance,recruiter'], 'reason' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($request, $employee, $records, $data): void {
            $employee = User::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            abort_if($employee->is($request->user()) || $employee->role === 'admin' || $employee->removed_at, 403);
            $before = $employee->roleLabel();
            $employee->role = $data['role'];
            $employee->save();
            $records->activity($employee, $request->user(), 'role_changed', 'Access role changed from '.$before.' to '.$employee->roleLabel().'. Reason: '.$data['reason']);
        });

        return back()->with('success', 'Access role updated. The assigned workspace applies on the next request.');
    }
}
