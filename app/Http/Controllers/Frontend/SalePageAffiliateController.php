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
            'show_phone' => 1,
            'note' => 'ติดต่อสอบถาม / รับราคาพิเศษ',
            'is_active' => 1,
        ]);
        $pages = SalePage::where('status', 'active')->orderBy('id', 'desc')->get()->filter->isLive()->values();

        return view('frontend/salepage_affiliate', ['form' => $form, 'saved' => (bool) $aff, 'pages' => $pages, 'ref' => $me->user_name] + $this->stats($me->user_name, request('range')));
    }

    // ข้อมูลออเดอร์ที่เข้ามาจากลิงก์ของสมาชิก + อันดับผู้แชร์ (นับเฉพาะออเดอร์ SalePage)
    private function stats($ref, $range)
    {
        $ranges = ['7' => '7 วัน', '30' => '30 วัน', 'month' => 'เดือนนี้', 'all' => 'ทั้งหมด'];
        $range = isset($ranges[$range]) ? (string) $range : '7';
        $from = null;
        if ($range === '7' || $range === '30') {
            $from = now()->subDays((int) $range)->startOfDay();
        } elseif ($range === 'month') {
            $from = now()->startOfMonth();
        }
        $base = function () use ($from) {
            $q = \DB::table('db_orders')->where('order_source', 'salepage');
            return $from ? $q->where('created_at', '>=', $from) : $q;
        };
        $paidIds = [5, 6, 7];

        $mine = $base()->where('ref_user_name', $ref);
        $sum = (clone $mine)->selectRaw('count(*) as orders,
            sum(case when order_status_id_fk in (5,6,7) then 1 else 0 end) as paid_orders,
            sum(case when order_status_id_fk in (5,6,7) then total_price else 0 end) as paid_total,
            sum(case when order_status_id_fk in (5,6,7) then pv_total else 0 end) as pv_paid,
            sum(case when order_status_id_fk = 1 then 1 else 0 end) as waiting')->first();

        $orders = (clone $mine)->orderByDesc('id')->limit(500)
            ->get(['code_order', 'created_at', 'name', 'total_price', 'shipping_price', 'sum_price', 'pv_total', 'order_status_id_fk', 'pay_type', 'offer_snapshot', 'province_id', 'district_id', 'tambon_id', 'tracking_no', 'tel', 'house_no', 'moo', 'road', 'zipcode', 'salepage_offer_id', 'tracking_type']);
        // โบนัส Fast Start ที่ฉันได้จากแต่ละออเดอร์ (จ่ายทันทีตอนอนุมัติ) — ดึงจากรายงานที่จ่ายจริง
        $fsRows = \DB::table('report_bonus_register')->where('user_name', $ref)->where('type', 'jangpv')
            ->whereIn('code_order', $orders->pluck('code_order'))
            ->get(['code_order', 'g', 'percen', 'bonus_full', 'bonus', 'remark_transfer'])->keyBy('code_order');
        // โบนัส Fast Start ที่ฉันได้จากออเดอร์ SalePage ทุกใบ (รวมที่ได้ในฐานะอัปไลน์ของคนแชร์)
        //  - fsRange (การ์ด "โบนัส"): เฉพาะที่ได้รับในช่วงเวลาที่เลือก (นับจากวันที่จ่ายโบนัส)
        //  - fsAll (การ์ด "รายได้สะสม"): ทั้งหมด ไม่ขึ้นกับช่วงเวลา
        $fsQ = function () use ($ref) {
            return \DB::table('report_bonus_register')->where('user_name', $ref)->where('type', 'jangpv')
                ->whereIn('code_order', \DB::table('db_orders')->where('order_source', 'salepage')->select('code_order'))
                ->selectRaw('coalesce(sum(bonus),0) as net, coalesce(sum(bonus_full),0) as gross, count(*) as n');
        };
        $fsAll = $fsQ()->first();
        $fsRange = $from ? $fsQ()->where('created_at', '>=', $from)->first() : $fsAll;
        $orders->each(function ($o) use ($fsRows) {
            $f = $fsRows[$o->code_order] ?? null;
            $o->fs_paid = (bool) $f;
            $o->fs_net = $f ? (float) $f->bonus : 0;
            $o->fs_gross = $f ? (float) $f->bonus_full : 0;
            $o->fs_rate = $f ? (float) $f->percen : 0;
            $o->fs_level = $f ? (int) $f->g : 0;
            $o->fs_note = $f ? (string) $f->remark_transfer : '';
        });

        // การเข้าชมลิงก์ของฉัน: จำนวนคน/ครั้ง แยกช่องทาง + ออเดอร์ที่มาจากแต่ละช่องทาง + รายการล่าสุด
        $vq = function () use ($ref, $from) {
            $q = \DB::table('salepage_link_visits')->where('salepage_link_visits.ref_user_name', $ref);
            return $from ? $q->where('salepage_link_visits.created_at', '>=', $from) : $q;
        };
        $visitSum = $vq()->selectRaw('count(*) as views, count(distinct visitor_id) as people')->first();
        $byChannel = $vq()->groupBy('channel')->selectRaw('channel, count(*) as views, count(distinct visitor_id) as people')
            ->orderByDesc('people')->orderByDesc('views')->get();
        $ordersByChannel = [];
        foreach ((clone $mine)->get(['offer_snapshot', 'order_status_id_fk']) as $r) {
            $c = (json_decode($r->offer_snapshot, true)['src'] ?? null) ?: 'unknown';
            $ordersByChannel[$c]['orders'] = ($ordersByChannel[$c]['orders'] ?? 0) + 1;
            if (in_array((int) $r->order_status_id_fk, [5, 6, 7], true)) {
                $ordersByChannel[$c]['paid'] = ($ordersByChannel[$c]['paid'] ?? 0) + 1;
            }
        }
        $recentVisits = $vq()->leftJoin('salepages', 'salepages.id', '=', 'salepage_link_visits.salepage_id')
            ->orderByDesc('salepage_link_visits.id')->limit(50)
            ->get(['salepage_link_visits.created_at', 'salepage_link_visits.channel', 'salepage_link_visits.referrer_host', 'salepage_link_visits.device', 'salepages.name as page_name']);

        $offerImg = \DB::table('salepage_offers')->whereIn('id', $orders->pluck('salepage_offer_id')->unique())->pluck('image', 'id');
        $prov = \DB::table('address_provinces')->whereIn('province_id', $orders->pluck('province_id')->unique())->pluck('province_name', 'province_id');
        $dist = \DB::table('address_districts')->whereIn('district_id', $orders->pluck('district_id')->unique())->pluck('district_name', 'district_id');
        $tamb = \DB::table('address_tambons')->whereIn('tambon_id', $orders->pluck('tambon_id')->unique())->pluck('tambon_name', 'tambon_id');
        $orders->each(function ($o) use ($prov, $dist, $tamb, $offerImg) {
            $o->offer_image = !empty($offerImg[$o->salepage_offer_id]) ? url($offerImg[$o->salepage_offer_id]) : null;
            $o->province_name = $prov[$o->province_id] ?? '-';
            $parts = array_filter([
                $o->house_no ? 'เลขที่ ' . $o->house_no : null,
                $o->moo ? 'หมู่ ' . $o->moo : null,
                $o->road ? 'ถนน ' . $o->road : null,
                isset($tamb[$o->tambon_id]) ? 'ต.' . $tamb[$o->tambon_id] : null,
                isset($dist[$o->district_id]) ? 'อ.' . $dist[$o->district_id] : null,
                isset($prov[$o->province_id]) ? 'จ.' . $prov[$o->province_id] : null,
                $o->zipcode,
            ]);
            $o->full_address = implode(' ', $parts);
        });

        $rank = $base()->whereIn('order_status_id_fk', $paidIds)->whereNotNull('ref_user_name')
            ->groupBy('ref_user_name')
            ->selectRaw('ref_user_name, count(*) as orders, sum(total_price) as total')
            ->orderByDesc('total')->limit(20)->get();
        $names = \DB::table('customers')->whereIn('user_name', $rank->pluck('ref_user_name'))->get(['user_name', 'name', 'last_name', 'profile_img', 'qualification_id'])->keyBy('user_name');

        return ['visitSum' => $visitSum, 'byChannel' => $byChannel, 'ordersByChannel' => $ordersByChannel, 'recentVisits' => $recentVisits, 'fsAll' => $fsAll, 'fsRange' => $fsRange, 'stat' => $sum, 'myOrders' => $orders, 'rank' => $rank, 'rankNames' => $names, 'ranges' => $ranges, 'range' => $range];
    }

    // หน้าตรวจสอบสถานะ/เช็คพัสดุ (แยกจากหน้า Affiliate) — แสดงออเดอร์ที่ยังอยู่ระหว่างจัดส่งของสมาชิก
    public function track(Request $rs)
    {
        $me = Auth::guard('c_user')->user();
        $open = \DB::table('db_orders')->where('order_source', 'salepage')->where('ref_user_name', $me->user_name)
            ->whereIn('order_status_id_fk', [5, 6])->orderByDesc('id')->limit(20)
            ->get(['code_order', 'created_at', 'name', 'order_status_id_fk', 'tracking_no', 'offer_snapshot']);

        return view('frontend/salepage_track', ['open' => $open, 'code' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $rs->query('code')))]);
    }

    // ตรวจสถานะออเดอร์ด้วยเลขออเดอร์ — เห็นได้เฉพาะออเดอร์ที่ผู้แชร์คนนี้เป็นเจ้าของ
    public function check(Request $rs)
    {
        $me = Auth::guard('c_user')->user();
        $code = strtoupper(trim((string) $rs->query('code')));
        if (!preg_match('/^[A-Z0-9]{6,20}$/', $code)) {
            return response()->json(['message' => 'รูปแบบเลขออเดอร์ไม่ถูกต้อง'], 422);
        }
        $o = \DB::table('db_orders')->where('order_source', 'salepage')->where('ref_user_name', $me->user_name)->where('code_order', $code)->first();
        if (!$o) {
            return response()->json(['message' => 'ไม่พบเลขออเดอร์นี้'], 404);
        }
        $addr = \DB::table('address_tambons as t')
            ->join('address_districts as d', 'd.district_id', '=', 't.district_id')
            ->join('address_provinces as p', 'p.province_id', '=', 'd.province_id')
            ->where('t.tambon_id', $o->tambon_id)->first(['t.tambon_name', 'd.district_name', 'p.province_name']);
        $address = trim(implode(' ', array_filter([
            $o->house_no ? 'เลขที่ ' . $o->house_no : null, $o->moo ? 'หมู่ ' . $o->moo : null, $o->road ? 'ถนน ' . $o->road : null,
            $addr ? 'ต.' . $addr->tambon_name . ' อ.' . $addr->district_name . ' จ.' . $addr->province_name : null, $o->zipcode,
        ])));
        $s = (int) $o->order_status_id_fk;
        $map = [5 => ['ชำระแล้ว รอจัดส่ง', 'paid'], 6 => ['กำลังจัดส่ง', 'ship'], 7 => ['จัดส่งเรียบร้อย', 'ok'], 8 => ['ยกเลิก', 'bad']];
        $st = $map[$s] ?? ($s === 1 ? [$o->pay_type === 'transfer' ? 'รอตรวจสลิป' : 'รอชำระ', 'wait'] : ['ไม่สำเร็จ', 'bad']);
        $snap = json_decode($o->offer_snapshot, true) ?: [];
        $img = $o->salepage_offer_id ? \DB::table('salepage_offers')->where('id', $o->salepage_offer_id)->value('image') : null;

        return response()->json(['order' => [
            'code' => $o->code_order, 'date' => date('d/m/Y H:i', strtotime($o->created_at)), 'status' => $st[0], 'cls' => $st[1],
            'offer' => $snap['offer']['name'] ?? '-', 'img' => $img ? url($img) : null,
            'buyer' => trim((string) $o->name) ?: '-', 'tel' => $o->tel, 'address' => $address,
            'pay' => $o->pay_type === 'transfer' ? 'โอนเงิน (แนบสลิป)' : 'PaySo', 'lines' => $snap['lines'] ?? [],
            'sum' => (float) $o->sum_price, 'ship' => (float) $o->shipping_price, 'total' => (float) $o->total_price,
            'pv' => (int) $o->pv_total, 'tracking' => $o->tracking_no,
            'carrier' => \App\Support\Carrier::name($o->tracking_type), 'tracking_list' => \App\Support\Carrier::numbers($o->tracking_type, $o->tracking_no),
        ]]);
    }

    // QR Code (SVG) ของลิงก์ตัวเอง — ทำจากรหัสสมาชิกที่ล็อกอินเท่านั้น
    public function qr($id)
    {
        $me = Auth::guard('c_user')->user();
        $page = SalePage::where('status', 'active')->find((int) $id);
        if (!$page || !$page->isLive()) {
            abort(404);
        }
        $url = url('/sp/' . $page->slug) . '?ref=' . rawurlencode($me->user_name) . '&src=qr';
        $writer = new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle(512, 2),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
        ));
        $svg = $writer->writeString($url, 'UTF-8', \BaconQrCode\Common\ErrorCorrectionLevel::M());

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=300']);
    }

    public function save(Request $rs)
    {
        $me = Auth::guard('c_user')->user();
        $d = $rs->validate([
            'display_name' => 'nullable|string|max:100',
            'phone' => ['nullable', 'regex:/^[0-9]{9,10}$/'],
            'line_id' => ['nullable', 'regex:/^@?[A-Za-z0-9._-]{1,59}$/'],
            'line_url' => ['nullable', 'max:255', 'regex:~^https://(?:line\.me|lin\.ee|page\.line\.me|liff\.line\.me)/[^\s<>"\']*$~i'],
            'note' => 'nullable|string|max:150',
        ], [
            'phone.regex' => 'เบอร์โทรไม่ถูกต้อง (ตัวเลขเท่านั้น 9–10 หลัก)',
            'line_url.regex' => 'ลิงก์ LINE ต้องขึ้นต้นด้วย https://line.me/ หรือ https://lin.ee/',
            'line_id.regex' => 'LINE ID ใช้ได้เฉพาะตัวอักษรอังกฤษ ตัวเลข . _ - (ขึ้นต้นด้วย @ ได้)',
        ]);

        SalePageAffiliate::updateOrCreate(
            ['user_name' => $me->user_name],
            [
                'display_name' => trim(strip_tags((string) ($d['display_name'] ?? ''))) ?: null,
                'phone' => trim((string) ($d['phone'] ?? '')) ?: null,
                'show_phone' => $rs->boolean('show_phone') ? 1 : 0,
                'line_id' => trim((string) ($d['line_id'] ?? '')) ?: null,
                'line_url' => trim((string) ($d['line_url'] ?? '')) ?: null,
                'note' => trim(strip_tags((string) ($d['note'] ?? ''))) ?: null,
                'is_active' => $rs->boolean('is_active') ? 1 : 0,
            ]
        );

        return redirect()->route('salepage_affiliate')->with('ok', 'บันทึกข้อมูลติดต่อแล้ว');
    }
}
