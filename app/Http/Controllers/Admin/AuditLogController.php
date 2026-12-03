<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('model'), fn ($q) => $q->where('model_type', $request->string('model')))
            ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', $request->string('aksi')))
            ->when($request->filled('q'), fn ($q) => $q->where('label', 'like', '%'.$request->string('q').'%'))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'models' => AuditLog::whereNotNull('model_type')->distinct()->orderBy('model_type')->pluck('model_type'),
            'aksiList' => AuditLog::distinct()->orderBy('aksi')->pluck('aksi'),
        ]);
    }
}
