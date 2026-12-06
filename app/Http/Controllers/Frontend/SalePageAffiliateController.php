<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\SalePage;
use App\SalePageAffiliate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * สมาชิกตั้งค่าข้อมูลติดต่อของตัวเอง เพื่อแสดงที่ footer ของ SalePage ที่ตัวเองแชร์
 */
class SalePageAffiliateController extends Controller
{
    public function __construct()
    {
        $this->middleware('customer');
    }

    public function index()
    {
        $me = Auth::guard('c_user')->user();
        $aff = SalePageAffiliate::where('user_name', $me->user_name)->first();
        // ยังไม่เคยตั้งค่า → เติมค่าเริ่มต้นจากข้อมูลสมาชิก
        $form = $aff ?: new SalePageAffiliate([
            'display_name' => trim(($me->name ?? '') . ' ' . ($me->last_name ?? '')),
            'phone' => $me->phone,
            'line_id' => $me->line_id,
            'note' => 'ติดต่อสอบถาม / รับราคาพิเศษ',
            'is_active' => 1,
        ]);
        $pages = SalePage::where('status', 'active')->orderBy('id', 'desc')->get()->filter->isLive()->values();

        return view('frontend/salepage_affiliate', ['form' => $form, 'saved' => (bool) $aff, 'pages' => $pages, 'ref' => $me->user_name]);
    }

    public function save(Request $rs)
    {
        $me = Auth::guard('c_user')->user();
        $d = $rs->validate([
            'display_name' => 'nullable|string|max:100',
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'line_id' => ['nullable', 'regex:/^@?[A-Za-z0-9._-]{1,59}$/'],
            'note' => 'nullable|string|max:150',
        ], [
            'phone.regex' => 'เบอร์โทรไม่ถูกต้อง (ตัวเลข 9–20 หลัก)',
            'line_id.regex' => 'LINE ID ใช้ได้เฉพาะตัวอักษรอังกฤษ ตัวเลข . _ - (ขึ้นต้นด้วย @ ได้)',
        ]);

        SalePageAffiliate::updateOrCreate(
            ['user_name' => $me->user_name],
            [
                'display_name' => trim(strip_tags((string) ($d['display_name'] ?? ''))) ?: null,
                'phone' => trim((string) ($d['phone'] ?? '')) ?: null,
                'line_id' => trim((string) ($d['line_id'] ?? '')) ?: null,
                'note' => trim(strip_tags((string) ($d['note'] ?? ''))) ?: null,
                'is_active' => $rs->boolean('is_active') ? 1 : 0,
            ]
        );

        return redirect()->route('salepage_affiliate')->with('ok', 'บันทึกข้อมูลติดต่อแล้ว');
    }
}
