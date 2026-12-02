<?php

namespace App\Http\Controllers\Backend;

use App\Models\AdminLoginLog;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminLoginLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AdminLoginLog::query()
            ->when($request->filled('username'), function ($q) use ($request) {
                $q->where('username', 'like', '%' . $request->username . '%');
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('success', $request->status === 'success');
            })
            ->when($request->filled('date_start'), function ($q) use ($request) {
                $q->where('created_at', '>=', $request->date_start . ' 00:00:00');
            })
            ->when($request->filled('date_end'), function ($q) use ($request) {
                $q->where('created_at', '<=', $request->date_end . ' 23:59:59');
            })
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('backend.admin_login_log.index', compact('logs'));
    }
}
