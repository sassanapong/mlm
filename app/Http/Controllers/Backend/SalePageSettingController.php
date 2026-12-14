<?php

namespace App\Http\Controllers\Backend;

use App\Services\SalePageOrderService;

use App\Http\Controllers\Controller;
use App\SalePage;
use App\SalePageBlock;
use App\SalePageOffer;
use App\Support\SalePageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * SalePage Setting — จัดการหน้าขาย + เซตโปรโมชัน (ต่อฐานข้อมูลจริง)
 */
class SalePageSettingController extends Controller
{
    private function fmt($d)
    {
        return $d ? $d->format('d/m/') . ($d->year + 543) : '-';
    }

    public function index()
    {
        $orders = DB::table('db_orders')->where('order_source', 'salepage')->whereNull('deleted_at')
            ->select('salepage_id', DB::raw('COUNT(*) as c'))->groupBy('salepage_id')->pluck('c', 'salepage_id');

        $catNames = collect(SalePageService::categories())->pluck('name', 'id')->all();
        $grpNames = \App\SalePageGroup::pluck('name', 'id')->all();

        $pages = SalePage::withCount(['offers' => function ($q) { $q->where('is_active', 1); }])
            ->orderBy('id', 'desc')->get()->map(function ($p) use ($orders, $catNames, $grpNames) {
                return [
                    'id' => $p->id, 'og_image' => SalePageService::cleanImage((string) $p->og_image), 'name' => $p->name, 'slug' => $p->slug, 'status' => $p->displayStatus(),
                    'offers' => $p->offers_count, 'start' => $this->fmt($p->start_at), 'end' => $this->fmt($p->end_at),
                    'cat' => $p->category_id ? ($catNames[$p->category_id] ?? null) : null, 'grp' => $p->group_id ? ($grpNames[$p->group_id] ?? null) : null,
                    'visits' => (int) $p->visit_count, 'orders' => (int) ($orders[$p->id] ?? 0),
                    'updated' => $p->updated_at ? $p->updated_at->format('d/m/') . ($p->updated_at->year + 543) . ' ' . $p->updated_at->format('H:i') : '-',
                ];
            })->all();

        return view('backend/salepage_setting/index', ['pages' => $pages, 'systemOn' => \App\Support\SalePageSystem::enabled()]);
    }

    private function groupOptions(): array
    {
        return \App\SalePageGroup::where('is_active', 1)->orderBy('sort')->orderBy('id')->get(['id', 'category_id', 'name'])->toArray();
    }

    // เปิด/ปิดทั้งระบบ SalePage (ปิด = หน้าบ้านไม่แสดงทั้งระบบ)
    public function systemToggle(Request $rs)
    {
        $on = $rs->input('state') === 'on';
        \App\Support\SalePageSystem::set($on);
        \Log::info('SalePage system ' . ($on ? 'ON' : 'OFF'), ['admin' => optional(Auth::guard('admin')->user())->id]);

        return back()->withSuccess($on ? 'เปิดระบบ SalePage แล้ว หน้าบ้านแสดงผลตามปกติ' : 'ปิดระบบ SalePage แล้ว หน้าบ้านไม่แสดงผลทั้งระบบ');
    }

    public function create()
    {
        return view('backend/salepage_setting/form', [
            'mode' => 'create', 'page' => null, 'products' => SalePageService::products(), 'initial' => null,
            'categories' => SalePageService::categories(), 'groups' => $this->groupOptions(),
        ]);
    }

    public function edit($id)
    {
        $page = SalePage::with(['blocks', 'offers.items'])->findOrFail($id);

        $initial = [
            'id' => $page->id,
            'name' => $page->name, 'slug' => $page->slug, 'status' => $page->status, 'cta' => $page->cta_text,
            'og_title' => $page->og_title, 'og_image' => $page->og_image,
            'category_id' => $page->category_id, 'group_id' => $page->group_id,
            'start_at' => optional($page->start_at)->format('Y-m-d'), 'end_at' => optional($page->end_at)->format('Y-m-d'),
            'published' => (bool) $page->published_at,
            'blocks' => $page->blocks->map(function ($b) { return ['type' => $b->type] + $b->data_array; })->values(),
            'offers' => $page->offers->map(function ($o) {
                $it = $o->items->first();
                return ['id' => $o->id, 'name' => $o->name, 'badge' => (string) $o->badge, 'image' => $o->image, 'pid' => $it ? $it->product_id : null,
                    'qty' => $it ? $it->qty : 1, 'price' => (float) $o->price, 'ship' => $o->ship_mode, 'flat' => (float) $o->ship_fee,
                    'on' => (bool) $o->is_active];
            })->values(),
        ];

        return view('backend/salepage_setting/form', [
            'mode' => 'edit',
            'page' => ['id' => $page->id, 'name' => $page->name, 'slug' => $page->slug, 'status' => $page->status],
            'products' => SalePageService::products(), 'initial' => $initial,
            'categories' => SalePageService::categories(), 'groups' => $this->groupOptions(),
        ]);
    }

    public function store(Request $rs)
    {
        return $this->save($rs, null);
    }

    public function update(Request $rs, $id)
    {
        return $this->save($rs, SalePage::findOrFail($id));
    }

    // เปิด/ปิดการใช้งาน
    public function toggle($id)
    {
        $page = SalePage::findOrFail($id);
        if ($page->status === 'active') {
            $page->status = 'inactive';
        } else {
            if (!$page->offers()->where('is_active', 1)->exists()) {
                return response()->json(['ok' => false, 'message' => 'ต้องมีเซตโปรโมชันที่เปิดแสดงอย่างน้อย 1 เซตก่อนเปิดใช้งาน'], 422);
            }
            $page->status = 'active';
            $page->published_at = $page->published_at ?: now();
        }
        $page->save();
        return response()->json(['ok' => true, 'status' => $page->status]);
    }

    // อัปโหลดรูป (og:image / สไลด์)
    public function upload(Request $rs)
    {
        $v = Validator::make($rs->all(), ['file' => 'required|file|mimes:jpg,jpeg,png,webp|max:2048']);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $file = $rs->file('file');
        if (!@getimagesize($file->getRealPath())) {
            return response()->json(['ok' => false, 'message' => 'ไฟล์ไม่ใช่รูปภาพ'], 422);
        }
        $dir = public_path('salepage');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ext = strtolower($file->guessExtension() === 'jpeg' ? 'jpg' : $file->guessExtension());
        $name = date('ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $file->move($dir, $name);
        return response()->json(['ok' => true, 'url' => '/salepage/' . $name]);
    }

    // อัปโหลดวิดีโอ .mp4 / .webm ไม่เกิน 50 MB (ใช้กับบล็อกวิดีโอ)
    public function uploadVideo(Request $rs)
    {
        $v = Validator::make($rs->all(), ['file' => 'required|file|mimes:mp4,webm|mimetypes:video/mp4,video/webm|max:51200'], [
            'file.required' => 'กรุณาเลือกไฟล์วิดีโอ',
            'file.mimes' => 'รองรับเฉพาะไฟล์ .mp4 หรือ .webm',
            'file.mimetypes' => 'รองรับเฉพาะไฟล์ .mp4 หรือ .webm',
            'file.max' => 'ไฟล์วิดีโอต้องไม่เกิน 50 MB',
            'file.uploaded' => 'อัปโหลดไม่สำเร็จ ไฟล์อาจใหญ่เกินที่เซิร์ฟเวอร์รับได้ (ต้องไม่เกิน 50 MB)',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $file = $rs->file('file');
        $dir = public_path('salepage/videos');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ext = strtolower($file->getClientOriginalExtension()) === 'webm' ? 'webm' : 'mp4';
        $name = date('ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $file->move($dir, $name);
        return response()->json(['ok' => true, 'url' => '/salepage/videos/' . $name]);
    }

    // ลบไฟล์วิดีโอที่อัปโหลดแล้วแต่ยังไม่ได้บันทึกลง DB (กดลบ/เปลี่ยนไฟล์ก่อนบันทึก) — ถ้ามีบล็อกใช้อยู่จะไม่ลบ
    public function deleteVideo(Request $rs)
    {
        $path = (string) $rs->input('url');
        if (!$this->isUploadedVideo($path)) {
            return response()->json(['ok' => false, 'message' => 'ไม่ใช่ไฟล์วิดีโอที่อัปโหลดในระบบ'], 422);
        }
        $deleted = $this->purgeVideo($path);

        return response()->json(['ok' => true, 'deleted' => $deleted]);
    }

    private function isUploadedVideo($path): bool
    {
        return (bool) preg_match('~^/salepage/videos/[A-Za-z0-9._-]+\.(mp4|webm)$~i', (string) $path);
    }

    // วิดีโอที่อัปโหลดเองซึ่งบล็อกของหน้านี้ใช้อยู่
    private function pageVideos($pageId): array
    {
        $out = [];
        foreach (DB::table('salepage_blocks')->where('salepage_id', $pageId)->where('type', 'video')->pluck('data') as $json) {
            $u = (json_decode((string) $json, true) ?: [])['url'] ?? '';
            if ($this->isUploadedVideo($u)) {
                $out[] = $u;
            }
        }

        return array_values(array_unique($out));
    }

    // ลบไฟล์จริง เมื่อไม่มีบล็อกหน้าใดอ้างถึงแล้วเท่านั้น
    private function purgeVideo($path): bool
    {
        if (!$this->isUploadedVideo($path)) {
            return false;
        }
        foreach (DB::table('salepage_blocks')->where('type', 'video')->pluck('data') as $json) {
            if (((json_decode((string) $json, true) ?: [])['url'] ?? null) === $path) {
                return false;
            }
        }
        $file = public_path(ltrim($path, '/'));
        if (is_file($file)) {
            return @unlink($file);
        }

        return false;
    }

    private function save(Request $rs, $page)
    {
        $d = $rs->json()->all();
        $errors = [];

        $name = trim((string) ($d['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'กรุณากรอกชื่อ SalePage (ไม่เกิน 150 ตัวอักษร)';
        }

        // slug: ตั้งแล้วแก้ไม่ได้หลังเผยแพร่ (ลิงก์ถูกแชร์ไปแล้ว)
        $slug = $page && $page->published_at ? $page->slug : strtolower(trim((string) ($d['slug'] ?? '')));
        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || strlen($slug) > 100) {
            $errors[] = 'Slug ใช้ได้เฉพาะ a-z 0-9 และขีดกลาง เช่น peem-coffee-plus';
        } else {
            $dup = SalePage::withTrashed()->where('slug', $slug)->when($page, function ($q) use ($page) { $q->where('id', '!=', $page->id); })->exists();
            if ($dup) {
                $errors[] = 'Slug นี้ถูกใช้แล้ว';
            }
        }

        $status = (string) ($d['status'] ?? 'draft');
        if (!in_array($status, SalePage::STATUSES, true)) {
            $status = 'draft';
        }

        $start = $this->dateOrNull($d['start_at'] ?? null);
        $end = $this->dateOrNull($d['end_at'] ?? null);
        if (!empty($d['start_at']) && !$start || !empty($d['end_at']) && !$end) {
            $errors[] = 'รูปแบบวันที่ไม่ถูกต้อง';
        } elseif ($start && $end && $end->lt($start)) {
            $errors[] = 'วันสิ้นสุดต้องไม่ก่อนวันเริ่มเผยแพร่';
        }

        // ---- บล็อก ----
        $blocks = [];
        foreach (array_slice((array) ($d['blocks'] ?? []), 0, 50) as $b) {
            $type = $b['type'] ?? '';
            if (!in_array($type, SalePageBlock::TYPES, true)) {
                continue;
            }
            if ($type === 'video') {
                $data = ['url' => SalePageService::cleanUrl($b['url'] ?? '')];
            } elseif ($type === 'carousel') {
                $imgs = [];
                foreach (array_slice((array) ($b['images'] ?? []), 0, 20) as $img) {
                    if ($c = SalePageService::cleanImage($img)) {
                        $imgs[] = $c;
                    }
                }
                $data = ['images' => $imgs];
            } else {
                $data = ['title' => mb_substr(trim(strip_tags((string) ($b['title'] ?? ''))), 0, 150), 'body' => SalePageService::cleanHtml($b['body'] ?? '')];
            }
            // ข้ามบล็อกที่ยังว่าง (ไม่ได้กรอกอะไร) — SalePage ที่มีแต่เซตสินค้าก็บันทึกได้
            if ($type === 'video' && $data['url'] === '') {
                continue;
            }
            if ($type === 'carousel' && !$data['images']) {
                continue;
            }
            if (!in_array($type, ['video', 'carousel'], true) && $data['title'] === '' && trim(strip_tags($data['body'], '<img>')) === '') {
                continue;
            }
            $blocks[] = ['type' => $type, 'data' => $data];
        }

        // ---- เซต ----
        $products = collect(SalePageService::products())->keyBy('id');
        $offers = [];
        foreach (array_slice((array) ($d['offers'] ?? []), 0, 20) as $i => $o) {
            $label = 'เซตที่ ' . ($i + 1);
            $oname = trim((string) ($o['name'] ?? ''));
            $pid = (int) ($o['pid'] ?? 0);
            $qty = (int) ($o['qty'] ?? 0);
            $price = $o['price'] ?? null;
            $ship = (string) ($o['ship'] ?? 'flat');
            $flat = (float) ($o['flat'] ?? 0);
            if ($oname === '' || mb_strlen($oname) > 100) {
                $errors[] = "$label: กรุณากรอกชื่อเซต";
            }
            if (!$products->has($pid)) {
                $errors[] = "$label: ไม่พบสินค้าหรือสินค้าปิดขาย";
            }
            if ($qty < 1 || $qty > 99) {
                $errors[] = "$label: จำนวนต้องอยู่ระหว่าง 1-99";
            }
            if (!is_numeric($price) || $price < 0 || $price > 1000000) {
                $errors[] = "$label: ราคาเซตไม่ถูกต้อง";
            }
            if (!in_array($ship, SalePageOffer::SHIP_MODES, true)) {
                $ship = 'flat';
            }
            if ($flat < 0 || $flat > 10000) {
                $errors[] = "$label: ค่าส่งต้องอยู่ระหว่าง 0-10,000";
            }
            $offers[] = [
                'id' => isset($o['id']) ? (int) $o['id'] : null, 'image' => SalePageService::cleanImage($o['image'] ?? ''), 'name' => $oname, 'badge' => mb_substr(trim((string) ($o['badge'] ?? '')), 0, 30),
                'pid' => $pid, 'qty' => $qty, 'price' => (float) $price, 'ship' => $ship, 'flat' => $ship === 'free' ? 0 : $flat,
                'on' => !empty($o['on']),
            ];
        }
        if ($status === 'active' && !collect($offers)->where('on', true)->count()) {
            $errors[] = 'ต้องมีเซตโปรโมชันที่เปิดแสดงอย่างน้อย 1 เซตก่อนเปิดใช้งาน';
        }

        // หมวดสินค้า (Dataset) และกลุ่มย่อย (sub lv 2) — ไม่เลือกก็ได้; กลุ่มต้องอยู่ในหมวดที่เลือก
        $categoryId = (int) ($d['category_id'] ?? 0) ?: null;
        $groupId = (int) ($d['group_id'] ?? 0) ?: null;
        if ($categoryId && !collect(SalePageService::categories())->pluck('id')->contains($categoryId)) {
            $errors[] = 'ไม่พบหมวดสินค้าที่เลือก';
        }
        if ($groupId) {
            $grp = \App\SalePageGroup::find($groupId);
            if (!$grp || (int) $grp->category_id !== (int) $categoryId) {
                $errors[] = 'กลุ่มย่อยที่เลือกไม่ได้อยู่ในหมวดนี้';
            }
        }

        if ($errors) {
            return response()->json(['ok' => false, 'message' => implode("\n", array_unique($errors))], 422);
        }

        $ogImage = SalePageService::cleanImage($d['og_image'] ?? '');


        // วิดีโอที่อัปโหลดไว้ในหน้านี้ก่อนบันทึก (ไว้ลบไฟล์ที่ถูกเอาออก)
        $oldVideos = $page ? $this->pageVideos($page->id) : [];

        $saved = DB::transaction(function () use ($page, $name, $slug, $status, $d, $start, $end, $ogImage, $blocks, $offers, $categoryId, $groupId) {
            $isNew = !$page;
            $page = $page ?: new SalePage();
            $page->name = $name;
            $page->slug = $slug;
            $page->status = $status;
            $page->cta_text = mb_substr(trim((string) ($d['cta'] ?? '')) ?: 'ดูโปรโมชัน', 0, 50);
            $page->og_title = mb_substr(trim((string) ($d['og_title'] ?? '')), 0, 150) ?: null;
            $page->og_image = $ogImage;
            $page->category_id = $categoryId;
            $page->group_id = $groupId;
            $page->start_at = $start ? $start->startOfDay() : null;
            $page->end_at = $end ? $end->endOfDay() : null;
            if ($status === 'active' && !$page->published_at) {
                $page->published_at = now();
            }
            if ($isNew) {
                $admin = Auth::guard('admin')->user();
                $page->created_by = $admin ? ($admin->user_name ?? $admin->name ?? null) : null;
            }
            $page->save();

            // บล็อก: ลบแล้วสร้างใหม่ตามลำดับ
            $page->blocks()->delete();
            foreach ($blocks as $i => $b) {
                $page->blocks()->create(['type' => $b['type'], 'sort' => $i + 1, 'data' => json_encode($b['data'], JSON_UNESCAPED_UNICODE)]);
            }

            // เซต: อัปเดตตาม id เดิม (ออเดอร์เก่ายังอ้างอิงได้) / สร้างใหม่ / ลบที่ถูกเอาออก
            $existing = $page->offers()->get()->keyBy('id');
            $keep = [];
            foreach ($offers as $i => $o) {
                $row = ($o['id'] && $existing->has($o['id'])) ? $existing[$o['id']] : new SalePageOffer(['salepage_id' => $page->id]);
                $row->salepage_id = $page->id;
                $row->name = $o['name'];
                $row->badge = $o['badge'] ?: null;
                $row->image = $o['image'];
                $row->price = $o['price'];
                $row->ship_mode = $o['ship'];
                $row->ship_fee = $o['flat'];
                $row->sort = $i + 1;
                $row->is_active = $o['on'];
                $row->save();
                $row->items()->delete();
                $row->items()->create(['product_id' => $o['pid'], 'qty' => $o['qty']]);
                $keep[] = $row->id;
            }
            foreach ($existing as $id => $row) {
                if (!in_array($id, $keep, true)) {
                    $row->delete(); // soft delete
                }
            }
            return $page;
        });

        // ลบไฟล์วิดีโอที่ถูกเอาออกจากหน้านี้จริง (หลังบันทึกสำเร็จเท่านั้น)
        foreach (array_diff($oldVideos, $this->pageVideos($saved->id)) as $path) {
            $this->purgeVideo($path);
        }

        return response()->json(['ok' => true, 'id' => $saved->id, 'redirect' => route('salepage_setting.edit', $saved->id)]);
    }

    private function dateOrNull($v)
    {
        if (!$v) {
            return null;
        }
        try {
            return \Carbon\Carbon::createFromFormat('Y-m-d', (string) $v);
        } catch (\Exception $e) {
            return null;
        }
    }
    // อนุมัติสลิป → สถานะ 5 (กำลังจัดเตรียมสินค้า) เข้าหน้ารายการคำสั่งซื้อเดิม
    public function orderApprove($code)
    {
        $o = DB::table('db_orders')->where('order_source', 'salepage')->where('code_order', $code)->first();
        if (!$o || $o->pay_type !== 'transfer' || (int) $o->order_status_id_fk !== 1) {
            return back()->withError('รายการนี้ไม่ได้อยู่ในสถานะรอตรวจสอบสลิป');
        }
        $admin = \Auth::guard('admin')->user();
        SalePageOrderService::markPaid($o, ['gateway_status' => 'slip_approved'], $admin ? ($admin->name ?: $admin->id) : null);

        return back()->withSuccess('อนุมัติสลิปแล้ว ออเดอร์ ' . $code . ' เข้ารายการคำสั่งซื้อรอจัดส่ง');
    }

    public function orderReject(Request $rs, $code)
    {
        $o = DB::table('db_orders')->where('order_source', 'salepage')->where('code_order', $code)->first();
        if (!$o || $o->pay_type !== 'transfer' || (int) $o->order_status_id_fk !== 1) {
            return back()->withError('รายการนี้ไม่ได้อยู่ในสถานะรอตรวจสอบสลิป');
        }
        DB::table('db_orders')->where('id', $o->id)->update([
            'order_status_id_fk' => 3,
            'note' => 'ปฏิเสธสลิป: ' . mb_substr(trim((string) $rs->input('note')), 0, 200),
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return back()->withSuccess('ปฏิเสธสลิปออเดอร์ ' . $code . ' แล้ว');
    }
}
