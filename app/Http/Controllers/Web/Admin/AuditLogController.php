<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::with('user')
            ->when($request->query('entity'), fn ($q, $v) => $q->where('entity_type', $v))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.audit-logs', [
            'logs' => $logs,
            'entities' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
