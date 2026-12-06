<?php

namespace App\Http\Controllers;

use App\Support\AdminTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AppFeedbackController extends Controller
{
    public function edit(Request $request)
    {
        $feedback = DB::table('app_feedback')
            ->where('user_id', $request->user()->id)
            ->first(['rating', 'body']);

        return Inertia::render('Account/AppFeedback', ['feedback' => $feedback])
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'nullable|string|max:2000',
        ]);

        DB::table('app_feedback')->upsert([[
            'user_id' => $request->user()->id,
            'rating' => $data['rating'],
            'body' => $data['body'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['user_id'], ['rating', 'body', 'updated_at']);

        return redirect('/app-feedback')->with('success', 'Thank you for sharing your feedback.');
    }

    public function index(Request $request)
    {
        $feedback = DB::table('app_feedback')
            ->join('users', 'users.id', '=', 'app_feedback.user_id')
            ->select('app_feedback.id', 'app_feedback.rating', 'app_feedback.body', 'app_feedback.updated_at', 'users.name')
            ->orderByDesc('app_feedback.updated_at')
            ->orderByDesc('app_feedback.id')
            ->paginate(AdminTable::perPage($request))
            ->withQueryString();

        return Inertia::render('Admin/AppFeedback/Index', ['feedback' => $feedback])
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }
}
