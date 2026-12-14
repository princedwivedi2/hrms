<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('department');

        return view('dashboard', ['user' => $user, 'activeCount' => $user->role === 'admin' ? User::where('status', 'active')->count() : null, 'archivedCount' => $user->role === 'admin' ? User::where('status', 'archived')->count() : null, 'departmentCount' => $user->role === 'admin' ? Department::count() : null]);
    }
}
