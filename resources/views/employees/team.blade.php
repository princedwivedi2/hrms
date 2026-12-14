@extends('layout')
@section('title','My team')
@section('content')
<div class="hr-page-header"><div><h1>My team</h1><p>Employees assigned to you as their reporting manager.</p></div></div>
<div class="d-flex flex-wrap gap-2 mb-3"><x-ui.button :href="route('attendance.index')" variant="light">Team attendance</x-ui.button><x-ui.button :href="route('leave.index')" variant="light">Leave requests & approvals</x-ui.button><x-ui.button :href="route('performance.index')" variant="light">Team performance</x-ui.button></div>
<x-ui.card><div class="table-responsive"><table class="table"><thead><tr><th>Employee</th><th>Employee ID</th><th>Department</th><th>Employment status</th></tr></thead><tbody>@forelse($members as $member)<tr><td>{{ $member->name }}</td><td>{{ $member->employee_code??'Not assigned' }}</td><td>{{ $member->department?->name??'Not assigned' }}</td><td><x-ui.status :status="$member->employment_status" /></td></tr>@empty<tr><td colspan="4">No employees are assigned to you yet. Ask HR to check the reporting-manager assignments.</td></tr>@endforelse</tbody></table></div>{{ $members->links() }}</x-ui.card>
@endsection
