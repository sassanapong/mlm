<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\SalePage;
use App\Support\SalePageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Services\SalePageOrderService;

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
        if ($ref !== '' && preg_match('/^[A-Za-z0-9_-]{1,50}$/', $ref)
            && DB::table('customers')->where('user_name', $ref)->exists()) {
            session([$key => $ref]);
        }
        // ซื้อได้เฉพาะลิงก์ที่มีรหัสสมาชิกจริง (ต้องตามได้ว่าบิลมาจากสมาชิกคนไหน)
        $saved = session($key);
        if ($saved && !DB::table('customers')->where('user_name', $saved)->exists()) {
            session()->forget($key);
            return null;
        }
        return $saved;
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

        // ประวัติการเข้าชมลิงก์ของสมาชิก + ช่องทาง (ไม่นับ preview / บอต); จำช่องทางไว้ใส่ในออเดอร์
        if (!$preview && $ref) {
            try {
                $ch = \App\Support\LinkVisit::record($rs, $page, $ref);
                if ($ch) {
                    session(['sp_src_' . $page->id => $ch]);
                }
            } catch (\Throwable $e) {
                \Log::warning('SalePage link visit failed', ['message' => $e->getMessage()]);
            }
        }

        $contact = \App\SalePageAffiliate::contactFor($ref);

        return view('frontend/salepage/show', ['page' => SalePageService::publicData($page), 'ref' => $ref, 'preview' => $preview, 'contact' => $contact]);
    }

    public function checkout(Request $rs, $slug)
    {
        $page = $this->findPage($rs, $slug, $preview);
        $ref = $this->ref($rs, $page);
        $data = SalePageService::publicData($page);
        $offer = collect($data['offers'])->firstWhere('id', (int) $rs->query('offer'));
        if (!$offer || (!$ref && !$preview)) {
            return redirect()->route('salepage.show', $slug);
        }
        return view('frontend/salepage/checkout', ['page' => $data, 'offer' => $offer, 'ref' => $ref, 'preview' => $preview]);
    }

    // สร้างออเดอร์จริง: ราคา/ค่าส่งคำนวณฝั่งเซิร์ฟเวอร์จากเซต, ผู้ซื้อไม่ต้องล็อกอิน
    public function order(Request $rs, $slug)
    {
        $page = $this->findPage($rs, $slug, $preview);
        if ($preview) {
            return response()->json(['status' => 'fail', 'message' => 'โหมด preview สั่งซื้อไม่ได้'], 422);
        }
        $ref = $this->ref($rs, $page);
        if (!$ref) {
            return response()->json(['status' => 'fail', 'message' => 'สั่งซื้อได้เฉพาะลิงก์ที่แชร์โดยสมาชิก กรุณาขอลิงก์จากผู้แนะนำของคุณ'], 422);
        }
        $method = $rs->input('method') === 'slip' ? 'slip' : 'payso';

        $rules = [
            'offer' => 'required|integer',
            'name' => 'required|string|min:2|max:100',
            'tel' => ['required', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'email' => 'nullable|email|max:100',
            'house_no' => 'required|string|max:100',
            'moo' => 'nullable|string|max:50',
            'road' => 'nullable|string|max:150',
            'province_id' => 'required|integer',
            'district_id' => 'required|integer',
            'tambon_id' => 'required|integer',
        ];
        if ($method === 'slip') {
            $rules['file_slip'] = 'required|image|mimes:jpeg,jpg,png|max:5120';
            $rules['transfer_at'] = 'required|date|before_or_equal:' . now()->addDay()->format('Y-m-d H:i');
        }
        $v = \Validator::make($rs->all(), $rules, [
            'required' => 'กรุณากรอก/เลือกข้อมูลให้ครบ',
            'tel.regex' => 'เบอร์โทรไม่ถูกต้อง',
            'email' => 'อีเมลไม่ถูกต้อง',
            'file_slip.image' => 'แนบสลิปเป็นไฟล์รูปภาพ jpeg, jpg, png เท่านั้น',
            'file_slip.mimes' => 'แนบสลิปเป็นไฟล์รูปภาพ jpeg, jpg, png เท่านั้น',
            'file_slip.max' => 'ไฟล์สลิปต้องไม่เกิน 5 MB',
        ]);
        if ($v->fails()) {
            return response()->json(['status' => 'fail', 'message' => $v->errors()->first(), 'errors' => $v->errors()], 422);
        }

        // ที่อยู่: ตรวจว่าตำบลอยู่ในอำเภอ/จังหวัดที่เลือก แล้วใช้รหัสไปรษณีย์จากฐานข้อมูล
        $tambon = \App\AddressTambon::where('tambon_id', (int) $rs->tambon_id)->where('district_id', (int) $rs->district_id)->first();
        $okProv = $tambon && \App\AddressDistrict::where('district_id', (int) $rs->district_id)->where('province_id', (int) $rs->province_id)->exists();
        if (!$okProv) {
            return response()->json(['status' => 'fail', 'message' => 'ที่อยู่จัดส่งไม่ถูกต้อง กรุณาเลือกจังหวัด อำเภอ ตำบลใหม่'], 422);
        }

        // กันสร้างออเดอร์ค้างรัวๆ ด้วยเบอร์เดียว (ออเดอร์ที่ยังไม่ชำระ/รอตรวจสลิป เกิน 3 รายการ ใน 1 ชั่วโมง)
        $digits = preg_replace('/\D/', '', (string) $rs->tel);
        $recentOpen = DB::table('db_orders')->where('order_source', 'salepage')
            ->whereRaw("REPLACE(REPLACE(REPLACE(tel,'-',''),' ',''),'+','') = ?", [$digits])
            ->where('order_status_id_fk', 1)->where('created_at', '>=', now()->subHour())->count();
        if ($recentOpen >= 3) {
            return response()->json(['status' => 'fail', 'message' => 'มีคำสั่งซื้อที่รอชำระของเบอร์นี้หลายรายการ กรุณาชำระรายการเดิมหรือรอสักครู่แล้วลองใหม่'], 429);
        }

        $buyer = [
            'name' => trim(strip_tags($rs->name)),
            'tel' => trim($rs->tel),
            'email' => $rs->email,
            'house_no' => trim(strip_tags($rs->house_no)),
            'moo' => trim(strip_tags((string) $rs->moo)),
            'road' => trim(strip_tags((string) $rs->road)),
            'province_id' => (int) $rs->province_id,
            'district_id' => (int) $rs->district_id,
            'tambon_id' => (int) $rs->tambon_id,
            'zipcode' => $tambon->zipcode,
        ];

        $slip = [];
        if ($method === 'slip') {
            $dir = 'images/salepage_slips/' . date('Ym');
            $file = $rs->file('file_slip');
            $name = date('YmdHis') . '_' . \Illuminate\Support\Str::random(12) . '.' . $file->extension();
            $file->move(public_path($dir), $name);
            $slip = ['file_slip' => $dir . '/' . $name, 'transfer_at' => date('Y-m-d H:i:s', strtotime($rs->transfer_at))];
        }

        $res = SalePageOrderService::create($page, (int) $rs->offer, $buyer, $method, $ref, $slip, ['src' => session('sp_src_' . $page->id)]);
        if ($res['status'] !== 'success') {
            if (!empty($slip['file_slip'])) {
                @unlink(public_path($slip['file_slip']));
            }
            return response()->json(['status' => 'fail', 'message' => $res['message']], 422);
        }

        $done = URL::signedRoute('salepage.done', ['slug' => $page->slug, 'code' => $res['code_order']]);
        if ($method === 'slip') {
            // ตรวจสลิปด้วย SlipOK: ผ่านอนุมัติเลย ไม่ผ่านให้แอดมินอนุมัติ — พลาดอย่างไรก็ไม่กระทบการสั่งซื้อ
            try {
                $chk = \App\Services\SalePageSlipService::verifyAndApprove($res['code_order']);
                if (($chk['status'] ?? '') === 'duplicate') {
                    // ใช้สลิปซ้ำ: ข้อเดียวที่ไม่ส่งให้แอดมิน — ลบออเดอร์ที่เพิ่งสร้างและแจ้งลูกค้า
                    $dup = DB::table('db_orders')->where('code_order', $res['code_order'])->first();
                    if ($dup) {
                        SalePageOrderService::deleteOrder($dup);
                    }
                    @unlink(public_path($slip['file_slip']));
                    return response()->json(['status' => 'fail', 'message' => 'สลิปนี้เคยถูกใช้แล้ว ไม่สามารถใช้ซ้ำได้ กรุณาแนบสลิปการโอนครั้งใหม่'], 422);
                }
            } catch (\Throwable $e) {
                \Log::channel('payment')->error('SalePage slip verify failed', ['code_order' => $res['code_order'], 'message' => $e->getMessage()]);
            }
            return response()->json(['status' => 'success', 'method' => 'slip', 'redirect' => $done]);
        }

        $paymentUrl = config('payso.payment_url');
        if (empty($paymentUrl)) {
            return response()->json(['status' => 'fail', 'message' => 'ระบบชำระเงินออนไลน์ยังไม่พร้อมใช้งาน'], 500);
        }
        $rs->session()->put('payso_order_refno', $res['payso_refno']);

        return response()->json([
            'status' => 'success',
            'method' => 'payso',
            'payment_url' => $paymentUrl,
            'payload' => [
                'customeremail' => filter_var($buyer['email'], FILTER_VALIDATE_EMAIL) ?: config('payso.default_customer_email', 'no-reply@maruay.co.th'),
                'productdetail' => 'SalePage ' . $res['code_order'],
                'refno' => $res['payso_refno'],
                'merchantid' => config('payso.merchant_id'),
                'cc' => config('payso.currency_code', '00'),
                'total' => self::formatTotal($res['total']),
                'lang' => config('payso.lang', 'TH'),
            ],
        ]);
    }

    // หน้าผลการสั่งซื้อ (ลิงก์เซ็นชื่อ signed: รู้ลิงก์ถึงเปิดดูได้ ไม่ต้องล็อกอิน)
    public function done(Request $rs, $slug, $code)
    {
        $order = DB::table('db_orders')->where('code_order', $code)->where('order_source', 'salepage')->first();
        abort_unless($order, 404);
        $snap = json_decode($order->offer_snapshot, true) ?: [];
        $addr = DB::table('address_tambons as t')
            ->join('address_districts as d', 'd.district_id', '=', 't.district_id')
            ->join('address_provinces as p', 'p.province_id', '=', 'd.province_id')
            ->where('t.tambon_id', $order->tambon_id)
            ->first(['t.tambon_name', 'd.district_name', 'p.province_name']);

        return view('frontend/salepage/done', [
            'order' => $order, 'snap' => $snap, 'addr' => $addr, 'slug' => $slug,
            'contact' => \App\SalePageAffiliate::contactFor($order->ref_user_name),
        ]);
    }

    private static function formatTotal($amount)
    {
        $amount = round((float) $amount, 2);
        if (floor($amount) == $amount) {
            return (string) (int) $amount;
        }

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    // ---------- เช็คพัสดุสาธารณะ ----------
    public function trackPage()
    {
        return response()->view('frontend/salepage/track')->withHeaders($this->trackHeaders());
    }

    public function trackCheck(Request $rs)
    {
        $h = $this->trackHeaders();
        $ip = $rs->ip();
        $failKey = 'sp_track_fail:' . $ip;
        $limit = 5; // ผิดได้ 5 ครั้ง แล้วล็อก 15 นาที
        if ((int) \Cache::get($failKey, 0) >= $limit) {
            return response()->json(['message' => 'กรอกข้อมูลผิดหลายครั้ง กรุณารอสักครู่ (ประมาณ 15 นาที) แล้วลองใหม่'], 429)->withHeaders($h);
        }
        $notFound = function () use ($failKey) {
            \Cache::add($failKey, 0, now()->addMinutes(15));
            \Cache::increment($failKey);
            return response()->json(['message' => 'ไม่พบคำสั่งซื้อ กรุณาตรวจสอบเลขออเดอร์และเบอร์โทรอีกครั้ง'], 404);
        };

        // honeypot: บอทมักกรอกช่องที่คนมองไม่เห็น
        if ($rs->filled('website')) {
            return $notFound()->withHeaders($h);
        }
        // ค้นด้วย "เลขออเดอร์" หรือ "เบอร์โทร" อย่างใดอย่างหนึ่ง
        $q = strtoupper(trim((string) $rs->input('q')));
        $digits = preg_replace('/\D/', '', $q);
        $base = DB::table('db_orders')->where('order_source', 'salepage');
        if (preg_match('/^SP\d{10}$/', $q)) {
            $base->where('code_order', $q);
        } elseif (!preg_match('/[A-Z]/', $q) && preg_match('/^\d{9,10}$/', $digits)) {
            $base->whereRaw("REPLACE(REPLACE(REPLACE(tel,'-',''),' ',''),'+','') = ?", [$digits]);
        } else {
            return response()->json(['message' => 'กรุณากรอกเลขออเดอร์ (เช่น SP2612060001) หรือเบอร์โทร 9-10 หลักให้ถูกต้อง'], 422)->withHeaders($h);
        }
        $rows = $base->orderByDesc('id')->limit(20)->get();
        if ($rows->isEmpty()) {
            return $notFound()->withHeaders($h);
        }

        $map = [5 => ['ชำระเงินแล้ว รอจัดส่ง', 'paid', 0], 6 => ['กำลังจัดส่ง', 'ship', 1], 7 => ['จัดส่งเรียบร้อย', 'ok', 2], 8 => ['ยกเลิก', 'bad', null], 3 => ['สลิปไม่ผ่านการตรวจสอบ', 'bad', null]];
        $orders = $rows->map(function ($o) use ($map) {
            $s = (int) $o->order_status_id_fk;
            $st = $map[$s] ?? ($s === 1 ? [$o->pay_type === 'transfer' ? 'รอตรวจสอบสลิป' : 'รอชำระเงิน', 'wait', null] : ['ชำระเงินไม่สำเร็จ', 'bad', null]);
            $snap = json_decode($o->offer_snapshot, true) ?: [];
            // ข้อมูลที่ตอบกลับมีเท่าที่จำเป็น: ไม่ส่งชื่อ/เบอร์/ที่อยู่เต็ม/ผู้แชร์
            return [
                'code' => $o->code_order, 'date' => date('d/m/Y H:i', strtotime($o->created_at)),
                'status' => $st[0], 'cls' => $st[1], 'step' => $st[2],
                'offer' => $snap['offer']['name'] ?? '-',
                'lines' => array_map(function ($l) { return ['name' => $l['name'] ?? '', 'qty' => $l['qty'] ?? 0]; }, $snap['lines'] ?? []),
                'sum' => (float) $o->sum_price, 'ship' => (float) $o->shipping_price, 'total' => (float) $o->total_price,
                'tracking' => in_array($s, [6, 7]) ? $o->tracking_no : null,
                'carrier' => in_array($s, [6, 7]) ? \App\Support\Carrier::name($o->tracking_type) : null,
                'tracking_list' => in_array($s, [6, 7]) ? \App\Support\Carrier::numbers($o->tracking_type, $o->tracking_no) : [],
            ];
        })->values();

        return response()->json(['orders' => $orders])->withHeaders($h);
    }

    private function trackHeaders(): array
    {
        return ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer'];
    }
}
