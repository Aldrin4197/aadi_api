<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WantedPost;
use App\Models\WantedPostReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class WantedPostModerationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'removed', 'dismissed', 'all'])]])['status'] ?? 'pending';
        $reports = WantedPostReport::with(['post.user:id,name', 'reporter:id,name'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()->latest('id')->paginate(15)->withQueryString()
            ->through(fn (WantedPostReport $report) => [
                'id' => $report->id, 'status' => $report->status, 'reason' => $report->reason,
                'reporter' => $report->reporter->name, 'createdAt' => $report->created_at->toIso8601String(),
                'post' => [
                    'id' => $report->post->id, 'title' => $report->post->title, 'details' => $report->post->details,
                    'city' => $report->post->city, 'status' => $report->post->status, 'author' => $report->post->user->name,
                ],
            ]);

        return Inertia::render('Admin/Wanted/Index', ['reports' => $reports, 'status' => $status]);
    }

    public function update(Request $request, WantedPostReport $report)
    {
        $action = $request->validate(['action' => ['required', Rule::in(['remove', 'dismiss'])]])['action'];

        DB::transaction(function () use ($request, $report, $action) {
            $report->update([
                'status' => $action === 'remove' ? 'removed' : 'dismissed',
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            ]);
            if ($action === 'remove') {
                $report->post->update(['status' => 'removed']);
                WantedPostReport::where('wanted_post_id', $report->wanted_post_id)->where('status', 'pending')
                    ->update(['status' => 'removed', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            }
        });

        return back()->with('success', $action === 'remove' ? 'Post removed.' : 'Report dismissed.');
    }
}
