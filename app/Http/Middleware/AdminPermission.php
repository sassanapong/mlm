<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\AdminPermission as Permission;

class AdminPermission
{
    public function handle($request, Closure $next)
    {
        $routeName = optional($request->route())->getName();

        if (Permission::canRoute($routeName)) {
            return $next($request);
        }

        $message = 'คุณไม่มีสิทธิ์เข้าถึงเมนูนี้ กรุณาติดต่อผู้บริหาร';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => 'forbidden', 'message' => $message], 403);
        }

        abort(403, $message);
    }
}
