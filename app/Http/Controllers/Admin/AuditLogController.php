<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $logs = AuditLog::with('admin')->latest()->paginate(20);

        return view('admin.audit.index', compact('logs'));
    }
}