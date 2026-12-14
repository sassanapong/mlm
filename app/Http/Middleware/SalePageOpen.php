<?php

namespace App\Http\Middleware;

use App\Support\SalePageSystem;
use Closure;

class SalePageOpen
{
    public function handle($request, Closure $next)
    {
        if (SalePageSystem::enabled()) {
            return $next($request);
        }
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'fail', 'message' => 'ระบบ SalePage ปิดให้บริการชั่วคราว'], 503);
        }

        return response()->view('frontend/salepage/closed', [], 503);
    }
}
