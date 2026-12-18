<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $userId = $request->query('user_id');
        $action = $request->query('action');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::with('user')
            ->when($search, fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($action, fn ($q) => $q->where('action', $action))
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', Carbon::parse($fromDate)))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', Carbon::parse($toDate)))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name']);
        $actions = ActivityLog::distinct()->pluck('action');

        return view('activity_logs.index', compact('logs', 'users', 'actions', 'search', 'userId', 'action', 'fromDate', 'toDate'));
    }
}
