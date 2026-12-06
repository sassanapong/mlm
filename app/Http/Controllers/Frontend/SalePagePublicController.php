<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\SalePage;
use App\Support\SalePageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * หน้า SalePage สำหรับผู้ซื้อ (ไม่ต้องล็อกอิน)
 * หน้าแสดงสินค้า + checkout อ่านจากฐานข้อมูลจริง
 * ขั้นสร้างออเดอร์/ชำระเงิน (PaySo / สลิป) ยังเป็น MOCKUP — ดู done()
 */
class SalePagePublicController extends Controller
{
    // หน้าที่เปิดให้ผู้ซื้อเห็น (หรือแอดมินที่ล็อกอินและขอ ?preview=1)
    private function findPage(Request $rs, $slug, &$preview)
    {
        $page = SalePage::where('slug', $slug)->first();
        abort_unless($page, 404);
        $preview = $rs->query('preview') && Auth::guard('admin')->check();
        abort_unless($page->isLive() || $preview, 404);
        return $page;
    }

    // รหัสผู้แชร์: รับจาก ?ref= แล้วจำไว้ใน session ตลอดการเข้าชม (ตัวอักษร/ตัวเลข/ขีดเท่านั้น)
    private function ref(Request $rs, SalePage $page)
    {
        $key = 'sp_ref_' . $page->id;
        $ref = (string) $rs->query('ref', '');
        if ($ref !== '' && preg_match('/^[A-Za-z0-9_-]{1,50}$/', $ref)) {
            session([$key => $ref]);
        }
        return session($key);
    }

    public function show(Request $rs, $slug)
    {
        $page = $this->findPage($rs, $slug, $preview);
        $ref = $this->ref($rs, $page);

        // นับเข้าชมครั้งเดียวต่อ session (ไม่นับตอนแอดมิน preview)
        if (!$preview && !session('sp_seen_' . $page->id)) {
            DB::table('salepages')->where('id', $page->id)->increment('visit_count');
            session(['sp_seen_' . $page->id => 1]);
        }

        $contact = $ref ? \App\SalePageAffiliate::where('user_name', $ref)->where('is_active', 1)->first() : null;

        return view('frontend/salepage/show', ['page' => SalePageService::publicData($page), 'ref' => $ref, 'preview' => $preview, 'contact' => $contact]);
    }

    public function checkout(Request $rs, $slug)
    {
        $page = $this->findPage($rs, $slug, $preview);
        $ref = $this->ref($rs, $page);
        $data = SalePageService::publicData($page);
        $offer = collect($data['offers'])->firstWhere('id', (int) $rs->query('offer'));
        if (!$offer) {
            return redirect()->route('salepage.show', $slug);
        }
        return view('frontend/salepage/checkout', ['page' => $data, 'offer' => $offer, 'ref' => $ref, 'preview' => $preview]);
    }

    // MOCKUP: ยังไม่สร้างออเดอร์/ตัดเงินจริง
    public function done(Request $rs, $slug)
    {
        $page = $this->findPage($rs, $slug, $preview);
        $data = SalePageService::publicData($page);
        $offer = collect($data['offers'])->firstWhere('id', (int) $rs->query('offer'));
        if (!$offer) {
            return redirect()->route('salepage.show', $slug);
        }
        return view('frontend/salepage/done', ['page' => $data, 'offer' => $offer, 'method' => $rs->query('method') === 'slip' ? 'slip' : 'payso']);
    }
}
