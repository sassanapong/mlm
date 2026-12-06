<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\SalePageMock;
use Illuminate\Http\Request;

/**
 * หน้า SalePage สำหรับผู้ซื้อ (ไม่ต้องล็อกอิน) — MOCKUP ยังไม่ต่อฐานข้อมูล
 */
class SalePagePublicController extends Controller
{
    public function show(Request $rs, $slug)
    {
        return view('frontend/salepage/show', ['page' => SalePageMock::page($slug), 'ref' => $rs->query('ref')]);
    }

    public function checkout(Request $rs, $slug)
    {
        return view('frontend/salepage/checkout', [
            'page' => SalePageMock::page($slug),
            'offer' => SalePageMock::offer($rs->query('offer', 1)),
            'ref' => $rs->query('ref'),
        ]);
    }

    public function done(Request $rs, $slug)
    {
        return view('frontend/salepage/done', [
            'page' => SalePageMock::page($slug),
            'offer' => SalePageMock::offer($rs->query('offer', 1)),
            'method' => $rs->query('method', 'payso'),
        ]);
    }
}
