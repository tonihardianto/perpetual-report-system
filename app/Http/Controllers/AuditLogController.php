<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::query()
            ->when($request->dari, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->user, fn ($q, $v) => $q->where('user_name', $v))
            ->when($request->kategori, fn ($q, $v) => $q->where('aksi', 'like', "$v.%"))
            ->when($request->cari, fn ($q, $v) => $q->where('deskripsi', 'like', "%$v%"))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $users = AuditLog::whereNotNull('user_name')->distinct()->orderBy('user_name')->pluck('user_name');

        return view('admin.audit-log.index', compact('logs', 'users'));
    }
}
