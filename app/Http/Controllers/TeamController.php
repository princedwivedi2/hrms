<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('team.view');

        return view('employees.team', ['members' => User::where('manager_id', $request->user()->id)->whereNull('removed_at')->with('department:id,name')->orderBy('name')->paginate(20, ['id', 'name', 'employee_code', 'department_id', 'employment_status'])]);
    }
}
