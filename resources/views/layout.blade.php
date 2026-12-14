<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title','HRMS') · PulseHR</title><link rel="stylesheet" href="{{ asset('hrms.css') }}"></head><body>
@auth<div class="shell"><aside><a class="brand" href="{{ route('dashboard') }}"><span>P</span> PulseHR</a><div class="workspace">People command center</div><nav>
<a class="{{ request()->routeIs('dashboard')?'active':'' }}" href="{{ route('dashboard') }}">Overview</a>
<a class="{{ request()->routeIs('attendance.*')?'active':'' }}" href="{{ route('attendance.index') }}">Attendance</a>
<a class="{{ request()->routeIs('leave.*')?'active':'' }}" href="{{ route('leave.index') }}">Leave</a>
<a class="{{ request()->routeIs('announcements.*')?'active':'' }}" href="{{ route('announcements.index') }}">Announcements</a>
<a class="{{ request()->routeIs('records.*')?'active':'' }}" href="{{ route('records.index') }}">People operations</a>
@can('manage-hr')<div class="nav-label">Administration</div><a href="{{ route('employees.index') }}">Employees</a><a href="{{ route('departments.index') }}">Departments</a>@endcan
</nav><div class="aside-foot"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div></aside>
<main class="main"><header class="top"><div><span class="eyebrow">PulseHR / @yield('title','Overview')</span></div><div class="row"><a class="text-link" href="{{ route('password.edit') }}">Settings</a><form method="post" action="{{ route('logout') }}">@csrf<button class="ghost">Sign out</button></form></div></header>
@else<main class="login"><div class="login-brand"><span>P</span> PulseHR</div>@endauth
@if(session('success'))<div class="alert" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert"><strong>Please check the form.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</main>@auth</div>@endauth</body></html>
