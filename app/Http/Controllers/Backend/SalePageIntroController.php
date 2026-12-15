<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Support\SalePageIntro;
use App\Support\SalePageService;
use Illuminate\Http\Request;

// ตั้งค่าส่วนแรกของหน้า Affiliate สมาชิก: ข้อความต้อนรับ + วิดีโออธิบาย
class SalePageIntroController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    public function index()
    {
        return view('backend/salepage_setting/intro', ['v' => SalePageIntro::get(), 'defaults' => SalePageIntro::defaults()]);
    }

    public function save(Request $rs)
    {
        $old = SalePageIntro::get();
        $new = ['on' => $rs->boolean('on') ? '1' : '0'];
        foreach (SalePageIntro::MAX as $f => $max) {
            $t = trim(strip_tags((string) $rs->input($f)));
            $t = $f === 'title' ? preg_replace("/\r\n?/", "\n", $t) : preg_replace('/\s+/u', ' ', $t);
            $new[$f] = mb_substr($t, 0, $max);
        }
        if ($new['title'] === '') {
            return back()->withInput()->withError('กรุณากรอกหัวข้อใหญ่');
        }
        $url = SalePageService::cleanUrl($rs->input('video'));
        $vid = $url === '' ? null : SalePageService::video($url);
        if ($url !== '' && (!$vid || $vid['type'] === 'link')) {
            return back()->withInput()->withError('วิดีโอต้องเป็นลิงก์ YouTube หรือไฟล์ .mp4 / .webm เท่านั้น');
        }
        $new['video'] = $url;
        SalePageIntro::save($new);

        // วิดีโอเดิมที่อัปโหลดเองและถูกเปลี่ยน/ลบออก -> ลบไฟล์จริง (ถ้าไม่มีที่อื่นใช้อยู่)
        if ($old['video'] !== '' && $old['video'] !== $new['video']) {
            SalePageService::purgeVideoFile($old['video']);
        }

        return back()->withSuccess('บันทึกส่วนแรกหน้า Affiliate แล้ว');
    }
}
