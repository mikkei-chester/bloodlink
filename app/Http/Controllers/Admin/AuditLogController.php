<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\AuditCategories;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $category = AuditCategories::valid($request->input('category'));

        $matching = AuditLog::query()
            ->when($request->q, fn ($q, $v) =>
                $q->where(fn ($qq) =>
                    $qq->where('action', 'like', "%{$v}%")
                       ->orWhere('description', 'like', "%{$v}%")
                ))
            ->when($request->action, fn ($q, $v) => $q->where('action', $v));

        $logs = AuditCategories::scope((clone $matching)->with('admin'), $category)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $actions = AuditLog::distinct()->orderBy('action')->pluck('action');
        $categoryCounts = AuditCategories::counts($matching);

        return view('admin.audit.index', compact('logs', 'actions', 'category', 'categoryCounts'));
    }
}
