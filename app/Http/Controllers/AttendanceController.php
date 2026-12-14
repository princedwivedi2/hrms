<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $query = AttendanceRecord::with('user:id,name,employee_code')->latest('work_date');
        if (! $request->user()->can('manage-hr')) {
            $query->whereBelongsTo($request->user());
        }

return view('attendance.index', ['records' => $query->paginate(20), 'today' => AttendanceRecord::whereBelongsTo($request->user())->whereDate('work_date', today())->first()]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        AttendanceRecord::firstOrCreate(['user_id' => $request->user()->id, 'work_date' => today()], ['clocked_in_at' => now()]);

        return back()->with('success', 'You are clocked in.');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $record = AttendanceRecord::whereBelongsTo($request->user())->whereDate('work_date', today())->firstOrFail();
        $record->update(['clocked_out_at' => $record->clocked_out_at ?? now()]);

        return back()->with('success', 'You are clocked out.');
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        $records = AttendanceRecord::with('user')->latest('work_date')->get();

        return response()->streamDownload(function () use ($records): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Employee', 'Code', 'Date', 'Clock in', 'Clock out']);
            foreach ($records as $record) {
                fputcsv($stream, [$record->user->name, $record->user->employee_code, $record->work_date->toDateString(), $record->clocked_in_at->format('H:i'), $record->clocked_out_at?->format('H:i')]);
            } fclose($stream);
        }, 'attendance.csv');
    }
}
