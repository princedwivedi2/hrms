<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('announcements.index', ['announcements' => Announcement::with('creator:id,name')->latest('published_at')->paginate(15)]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:3000']]);
        Announcement::create($data + ['created_by' => $request->user()->id, 'published_at' => now()]);

        return back()->with('success', 'Announcement published.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($request->user()->can('manage-hr'), 403);
        $announcement->delete();

        return back()->with('success', 'Announcement removed.');
    }
}
