<?php

namespace App\Http\Middleware;

use App\Support\AdminMenu;
use Closure;

// บล็อกการเข้าหน้าเมนูที่ตำแหน่งของผู้ดูแลไม่มีสิทธิ์ (ต่อจาก middleware admin)
class AdminMenuPermission
{
    public function handle($request, Closure $next)
    {
        if (AdminMenu::allowsPath($request->path())) {
            return $next($request);
        }
        $msg = 'ตำแหน่งของคุณไม่มีสิทธิ์ใช้เมนูนี้';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'forbidden', 'message' => $msg], 403);
        }

        return redirect(route('admin.Dashboard'))->with('error', $msg);
    }
}
