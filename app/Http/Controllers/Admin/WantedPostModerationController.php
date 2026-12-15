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
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'removed', 'dismissed', 'all'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $data['status'] ?? 'pending';
        $search = trim($data['q'] ?? '');
        $like = '%'.addcslashes($search, '\\%_').'%';
        $reports = WantedPostReport::with(['post.user:id,name', 'reporter:id,name'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('reason', 'like', $like)
                ->orWhereHas('reporter', fn ($r) => $r->where('name', 'like', $like))
                ->orWhereHas('post', fn ($p) => $p->where('title', 'like', $like)->orWhere('details', 'like', $like)->orWhere('city', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)))))
            ->latest()->latest('id')->paginate(15)->withQueryString()
            ->through(fn (WantedPostReport $report) => [
                'id' => $report->id, 'status' => $report->status, 'reason' => $report->reason,
                'reporter' => $report->reporter->name, 'createdAt' => $report->created_at->toIso8601String(),
                'post' => [
                    'id' => $report->post->id, 'title' => $report->post->title, 'details' => $report->post->details,
                    'city' => $report->post->city, 'status' => $report->post->status, 'author' => $report->post->user->name,
                ],
            ]);

        $counts = WantedPostReport::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts['all'] = $counts->sum();

        return Inertia::render('Admin/Wanted/Index', ['reports' => $reports, 'status' => $status, 'filters' => ['q' => $search], 'counts' => $counts]);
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
