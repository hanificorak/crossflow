<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Month;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $month = Month::fromRequest($request);
        $userId = $request->integer('user') ?: null;
        $action = $request->string('action')->value();

        return view('logs.index', [
            'month' => $month,
            'userId' => $userId,
            'action' => $action,
            'users' => User::withTrashed()->orderBy('name')->get(),
            'logs' => ActivityLog::visibleTo($request->user())
                ->where('created_at', '>=', $month->start)
                ->where('created_at', '<', $month->end())
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->when($action !== '', fn ($q) => $q->where('action', $action))
                ->orderByDesc('id')->paginate(50)->withQueryString(),
        ]);
    }
}
