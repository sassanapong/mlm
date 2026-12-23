<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use Closure;
use User;
use Illuminate\Support\Facades\Cache;

class Admin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // ตรวจสอบการล็อกอิน
        if (Auth::guard('admin')->check()) {
            // บัญชีที่ถูกระงับระหว่างที่ล็อกอินอยู่ ให้ออกจากระบบทันที
            if ((int) Auth::guard('admin')->user()->status === 2) {
                Auth::guard('admin')->logout();

                return redirect('/admin')->withError('บัญชีนี้ถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
            }

            return $next($request);
        } else {
            return redirect('/admin');
        }
    }
}
