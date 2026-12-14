<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $query = LeaveRequest::with(['user:id,name,employee_code', 'reviewer:id,name'])->latest();
        if (! $request->user()->can('manage-hr')) {
            $query->whereBelongsTo($request->user());
        }

return view('leave.index', ['requests' => $query->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(['annual', 'sick', 'casual', 'unpaid'])], 'starts_on' => ['required', 'date', 'after_or_equal:today'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'], 'reason' => ['required', 'string', 'max:1000']]);
        $request->user()->leaveRequests()->create($data);

        return back()->with('success', 'Leave request submitted.');
    }

    public function review(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        abort_if($leaveRequest->status !== 'pending', 422);
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'declined'])]]);
        $leaveRequest->update($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return back()->with('success', 'Leave request updated.');
    }
}
