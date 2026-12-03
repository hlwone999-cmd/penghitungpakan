<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $log = AuditLog::with('user')
            ->when($request->aksi, fn ($q, $a) => $q->where('aksi', $a))
            ->when($request->model, fn ($q, $m) => $q->where('model_type', $m))
            ->when($request->user_id, fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->q, fn ($q, $s) => $q->where('deskripsi', 'like', "%{$s}%"))
            ->latest('created_at')->latest('id')->paginate(40)->withQueryString();

        return view('admin.audit', [
            'log' => $log,
            'aksi' => AuditLog::distinct()->orderBy('aksi')->pluck('aksi'),
            'model' => AuditLog::distinct()->whereNotNull('model_type')->orderBy('model_type')->pluck('model_type'),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
