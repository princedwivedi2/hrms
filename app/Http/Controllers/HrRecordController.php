<?php

namespace App\Http\Controllers;

use App\Models\HrRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrRecordController extends Controller
{
    public function index(Request $request): View
    {
        $module = $request->string('module')->toString();
        $query = HrRecord::with(['user:id,name,employee_code', 'creator:id,name'])->latest();
        if (in_array($module, HrRecord::MODULES, true)) {
            $query->where('module', $module);
        } if (! $request->user()->can('manage-hr')) {
            $query->whereBelongsTo($request->user());
        }

return view('records.index', ['records' => $query->paginate(20)->withQueryString(), 'modules' => HrRecord::MODULES, 'module' => $module]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('manage-hr'), 403);

        return view('records.form', ['record' => new HrRecord, 'users' => User::where('status', 'active')->orderBy('name')->get(), 'modules' => HrRecord::MODULES]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        HrRecord::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('records.index')->with('success', 'Operations record created.');
    }

    public function edit(Request $request, HrRecord $record): View
    {
        abort_unless($request->user()->can('manage-hr'), 403);

        return view('records.form', ['record' => $record, 'users' => User::where('status', 'active')->orderBy('name')->get(), 'modules' => HrRecord::MODULES]);
    }

    public function update(Request $request, HrRecord $record): RedirectResponse
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        $record->update($this->validated($request));

        return redirect()->route('records.index')->with('success', 'Operations record updated.');
    }

    public function destroy(Request $request, HrRecord $record): RedirectResponse
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        $record->delete();

        return back()->with('success', 'Record deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate(['module' => ['required', Rule::in(HrRecord::MODULES)], 'user_id' => ['nullable', 'integer', 'exists:users,id'], 'title' => ['required', 'string', 'max:255'], 'details' => ['nullable', 'string', 'max:3000'], 'amount' => ['nullable', 'numeric', 'min:0'], 'effective_on' => ['nullable', 'date'], 'due_on' => ['nullable', 'date'], 'status' => ['required', Rule::in(['open', 'in_progress', 'approved', 'completed', 'cancelled'])]]);
    }
}
