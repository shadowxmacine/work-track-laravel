<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actionFilter = $request->string('action')->toString() ?: null;
        $search = $request->string('q')->toString() ?: null;

        $logs = AuditLog::with('actor')
            ->when($actionFilter, fn ($q) => $q->where('action', $actionFilter))
            ->when($search, fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('audit-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'selectedAction' => $actionFilter,
            'search' => $search,
        ]);
    }
}
