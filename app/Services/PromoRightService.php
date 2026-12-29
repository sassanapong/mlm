<?php

namespace App\Services;

use App\Support\PositionService;
use Illuminate\Support\Facades\DB;

/**
 * โปรอัพ STAR ฝั่งสั่งซื้อในระบบ (ดู PositionService::PROMO_TYPES)
 *
 *  - ตรวจตะกร้า/ผู้ซื้อ (checkItems)
 *  - อ่านโปรในออเดอร์ (orderPromo / fastTarget)
 *  - สร้างสิทธิ์ที่ซื้อเก็บไว้ (createRights) ตอนจ่ายเงินสำเร็จ สำหรับผู้ซื้อที่ถูกบังคับโฮ
 */
class PromoRightService
{
    // ใช้สิทธิ์ได้ลึกกี่ชั้นตามสายผู้แนะนำ (1 = สายตรง)
    const RIGHT_MAX_DEPTH = 5;

    /**
     * ตรวจรายการสินค้า [product_id => qty] ของผู้ซื้อที่ล็อกอิน
     * คืนข้อความ error หรือ null ถ้าผ่าน (null ด้วยถ้าไม่มีสินค้าโปรในรายการ)
     */
    public static function checkItems($user, array $items): ?string
    {
        $types = PositionService::promoTypesOf(array_keys($items));
        if (!$types) {
            return null;
        }

        if (count($items) > count($types)) {
            return 'ไม่สามารถซื้อสินค้าโปรโมชั่นนี้รวมกับสินค้าอื่นได้ กรุณาแยกออเดอร์';
        }

        if (count(array_unique($types)) > 1) {
            return 'ไม่สามารถซื้อโปรโมชั่นต่างชนิดกันในออเดอร์เดียวกันได้ กรุณาแยกออเดอร์';
        }

        $type = reset($types);
        $mode = PositionService::promoBuyMode($type, $user->qualification_id);

        if ($mode === null) {
            return 'ตำแหน่งของคุณไม่สามารถซื้อโปรโมชั่นนี้ได้';
        }

        if ($mode === 'immediate') {
            $qty = array_sum($items);
            if ($qty > 1) {
                return 'ไม่สามารถซื้อโปรโมชั่นนี้เกิน 1 ชิ้นได้';
            }

            if (self::paidCount($user->user_name, $type) > 0) {
                return 'สามารถซื้อโปรโมชั่นนี้ได้ 1 ครั้งเท่านั้น';
            }

            return null;
        }

        // hold: ต้องตั้งระยะถือสิทธิ์ที่สินค้าก่อน
        $noDays = DB::table('products')
            ->whereIn('id', array_keys($items))
            ->where(function ($q) {
                $q->whereNull('hold_days')->orWhere('hold_days', '<', 1);
            })
            ->exists();

        if ($noDays) {
            return 'สินค้าโปรโมชั่นนี้ยังไม่ได้ตั้งระยะถือสิทธิ์ กรุณาติดต่อเจ้าหน้าที่';
        }

        return null;
    }

    // จำนวนรายการโปรชนิดนี้ที่ผู้ใช้จ่ายสำเร็จแล้ว (สถานะ 4-7)
    public static function paidCount($userName, $promoType): int
    {
        return (int) DB::table('db_order_products_list as l')
            ->join('db_orders as o', 'o.code_order', '=', 'l.code_order')
            ->join('products as p', 'p.id', '=', 'l.product_id_fk')
            ->where('p.promo_type', $promoType)
            ->where('l.customers_username', $userName)
            ->whereIn('o.order_status_id_fk', [4, 5, 6, 7])
            ->whereNull('o.deleted_at')
            ->whereNull('l.deleted_at')
            ->count();
    }

    // สินค้าโปรในออเดอร์ (เฉพาะชนิดที่รู้จัก) แต่ละแถว: product_id_fk, amt, promo_type, hold_days
    public static function orderPromo($codeOrder)
    {
        return DB::table('db_order_products_list as l')
            ->join('products as p', 'p.id', '=', 'l.product_id_fk')
            ->where('l.code_order', $codeOrder)
            ->whereNull('l.deleted_at')
            ->whereNotNull('p.promo_type')
            ->select('l.product_id_fk', 'l.amt', 'p.promo_type', 'p.hold_days')
            ->get()
            ->filter(function ($row) {
                return PositionService::promoConfig($row->promo_type) !== null;
            })
            ->values();
    }

    /**
     * ตำแหน่งปลายทางที่ต้องอัพ+จ่าย Fast ทันที ถ้าออเดอร์นี้เป็นโปรและผู้ซื้อได้ผลทันที
     * คืน null ถ้าไม่ใช่ (ไม่ใช่โปร / ถูกบังคับโฮ / ซื้อไม่ได้)
     */
    public static function fastTarget($codeOrder, $buyerPosition)
    {
        $lines = self::orderPromo($codeOrder);
        if ($lines->isEmpty()) {
            return null;
        }

        $type = $lines->first()->promo_type;
        if (PositionService::promoBuyMode($type, $buyerPosition) !== 'immediate') {
            return null;
        }

        return PositionService::promoConfig($type)['target'];
    }

    /**
     * สร้างสิทธิ์ (1 ชิ้น = 1 สิทธิ์) ให้ผู้ซื้อที่ถูกบังคับโฮ เรียกในทรานแซกชันของ run_payment
     * คืนข้อความ error หรือ null ถ้าสำเร็จ / ไม่เกี่ยวข้อง
     */
    public static function createRights($order, $ownerUserName, $ownerPosition): ?string
    {
        $lines = self::orderPromo($order->code_order);
        if ($lines->isEmpty()) {
            return null;
        }

        $type = $lines->first()->promo_type;
        $mode = PositionService::promoBuyMode($type, $ownerPosition);

        if ($mode === null) {
            return 'ตำแหน่งของคุณไม่สามารถซื้อโปรโมชั่นนี้ได้';
        }

        if ($mode !== 'hold') {
            return null;
        }

        // กันสร้างซ้ำถ้า run_payment ถูกเรียกซ้ำ
        if (DB::table('promo_rights')->where('source_code_order', $order->code_order)->exists()) {
            return null;
        }

        $now = now();
        $rows = [];
        foreach ($lines as $line) {
            $days = (int) $line->hold_days;
            if ($days < 1) {
                return 'สินค้าโปรโมชั่นนี้ยังไม่ได้ตั้งระยะถือสิทธิ์ กรุณาติดต่อเจ้าหน้าที่';
            }

            for ($i = 0; $i < (int) $line->amt; $i++) {
                $rows[] = [
                    'owner_user_name' => $ownerUserName,
                    'product_id' => $line->product_id_fk,
                    'promo_type' => $line->promo_type,
                    'source_code_order' => $order->code_order,
                    'status' => 'held',
                    'expire_at' => $now->copy()->addDays($days),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows) {
            DB::table('promo_rights')->insert($rows);
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | ใช้สิทธิ์ที่ถือไว้ (หน้าแจง PV)
    |--------------------------------------------------------------------------
    */

    // รายงานแอดมิน: สถานะจริง (held ที่เลยวันหมดอายุนับเป็น expired)
    public static function adminReport(array $f = [])
    {
        $q = DB::table('promo_rights as r')
            ->leftJoin('products_details as d', function ($j) {
                $j->on('d.product_id_fk', '=', 'r.product_id')->where('d.lang_id', 1);
            })
            ->selectRaw("r.*, d.product_name, IF(r.status = 'held' AND r.expire_at < NOW(), 'expired', r.status) as eff_status");

        if (!empty($f['user_name'])) {
            $u = '%' . $f['user_name'] . '%';
            $q->where(function ($w) use ($u) {
                $w->where('r.owner_user_name', 'like', $u)->orWhere('r.used_for_user_name', 'like', $u);
            });
        }
        if (!empty($f['product_id'])) {
            $q->where('r.product_id', $f['product_id']);
        }
        if (!empty($f['s_date'])) {
            $q->whereDate('r.created_at', '>=', $f['s_date']);
        }
        if (!empty($f['e_date'])) {
            $q->whereDate('r.created_at', '<=', $f['e_date']);
        }
        if (!empty($f['status'])) {
            if ($f['status'] === 'expired') {
                $q->where(function ($w) {
                    $w->where('r.status', 'expired')->orWhere(function ($x) {
                        $x->where('r.status', 'held')->where('r.expire_at', '<', now());
                    });
                });
            } elseif ($f['status'] === 'held') {
                $q->where('r.status', 'held')->where('r.expire_at', '>=', now());
            } else {
                $q->where('r.status', $f['status']);
            }
        }
        return $q;
    }

    public static function adminSummary(array $f = []): array
    {
        $base = self::adminReport($f);
        $rows = DB::query()->fromSub($base, 't')->selectRaw('eff_status, COUNT(*) c')->groupBy('eff_status')->pluck('c', 'eff_status');
        $held = (int) ($rows['held'] ?? 0);
        $used = (int) ($rows['used'] ?? 0);
        $exp = (int) ($rows['expired'] ?? 0);
        return ['total' => $held + $used + $exp, 'held' => $held, 'used' => $used, 'expired' => $exp];
    }

    // สิทธิ์ที่ยังถืออยู่ของผู้ใช้ (เรียงใกล้หมดอายุก่อน) พร้อมตั้งสถานะ expired ให้สิทธิ์ที่เลยกำหนดแล้ว
    public static function activeRights($ownerUserName)
    {
        DB::table('promo_rights')
            ->where('owner_user_name', $ownerUserName)
            ->where('status', 'held')
            ->where('expire_at', '<', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);

        return DB::table('promo_rights as r')
            ->leftJoin('products_details as d', function ($j) {
                $j->on('d.product_id_fk', '=', 'r.product_id')->where('d.lang_id', 1);
            })
            ->where('r.owner_user_name', $ownerUserName)
            ->where('r.status', 'held')
            ->orderBy('r.expire_at')
            ->orderBy('r.id')
            ->select('r.id', 'r.promo_type', 'r.expire_at', 'r.source_code_order', 'd.product_name')
            // PV ของสินค้า (ใช้แสดงตัวเลือกรับ PV เข้าบัญชีตัวเอง)
            ->selectSub(function ($q) {
                $q->from('products_cost')
                    ->whereColumn('product_id_fk', 'r.product_id')
                    ->where('business_location_id', 1)
                    ->select('pv')
                    ->limit(1);
            }, 'pv')
            ->get();
    }

    // ตรวจรหัสปลายทาง ($target = แถว customers หรือ null) คืนข้อความ error หรือ null ถ้ารับสิทธิ์ได้
    public static function recipientError($ownerUserName, $target, array $config): ?string
    {
        if (!$target) {
            return 'ไม่พบรหัสสมาชิกนี้';
        }

        if ($target->status_customer === 'cancel') {
            return 'รหัสนี้ถูกยกเลิกแล้ว ไม่สามารถรับสิทธิ์ได้';
        }

        if (!self::inDownline($ownerUserName, $target)) {
            return 'ใช้สิทธิ์ได้เฉพาะลูกทีมตามสายผู้แนะนำของท่าน ไม่เกิน ' . self::RIGHT_MAX_DEPTH . ' ชั้น';
        }

        $position = PositionService::normalize($target->qualification_id);
        if (!in_array($position, $config['recipient_codes'], true)) {
            return 'ตำแหน่งของรหัสนี้ (' . $position . ') ไม่สามารถรับโปรโมชั่นนี้ได้ รับได้เฉพาะ ' . implode('/', $config['recipient_codes']);
        }

        return null;
    }

    // เดินขึ้นสายผู้แนะนำจากรหัสปลายทาง นับทุกรหัสตามสายจริง (รวม MC / ยกเลิก) ไม่เกิน RIGHT_MAX_DEPTH ชั้น
    private static function inDownline($ownerUserName, $target): bool
    {
        if ((string) $target->user_name === (string) $ownerUserName) {
            return false;
        }

        $sponsor = (string) $target->introduce_id;
        for ($depth = 1; $depth <= self::RIGHT_MAX_DEPTH && $sponsor !== ''; $depth++) {
            if ($sponsor === (string) $ownerUserName) {
                return true;
            }
            $sponsor = (string) DB::table('customers')->where('user_name', $sponsor)->value('introduce_id');
        }

        return false;
    }

    // ตรวจรหัสปลายทางสำหรับหน้าจอ (ยังไม่ตัดสิทธิ์)
    public static function checkRecipient($ownerUserName, $rightId, $targetUserName): array
    {
        $right = DB::table('promo_rights')
            ->where('id', $rightId)
            ->where('owner_user_name', $ownerUserName)
            ->first();

        if (!$right || $right->status !== 'held' || strtotime($right->expire_at) < time()) {
            return ['status' => 'fail', 'ms' => 'สิทธิ์นี้ไม่พร้อมใช้งาน (ถูกใช้แล้วหรือหมดอายุ)'];
        }

        $config = PositionService::promoConfig($right->promo_type);
        if (!$config) {
            return ['status' => 'fail', 'ms' => 'ไม่พบชนิดโปรโมชั่นของสิทธิ์นี้'];
        }

        $target = DB::table('customers')
            ->select('user_name', 'name', 'last_name', 'qualification_id', 'introduce_id', 'status_customer')
            ->where('user_name', trim((string) $targetUserName))
            ->first();

        $error = self::recipientError($ownerUserName, $target, $config);
        if ($error) {
            return ['status' => 'fail', 'ms' => $error];
        }

        return [
            'status' => 'success',
            'user_name' => $target->user_name,
            'name' => trim($target->name . ' ' . $target->last_name),
            'position' => PositionService::normalize($target->qualification_id),
            'target_position' => $config['target'],
        ];
    }

    /**
     * ใช้ 1 สิทธิ์กับรหัสลูกทีม: ตัดสิทธิ์ + สร้างรายการที่ตกกับรหัสปลายทาง + อัพตำแหน่ง + จ่าย Fast 5 ชั้น
     *
     * หมายเหตุ: db_orders / db_order_products_list เป็น MyISAM ย้อนกลับด้วยทรานแซกชันไม่ได้
     * จึงสร้างก่อนและลบทิ้งเองถ้าขั้นตอนหลังล้มเหลว (runbonus_faststart มี commit ของตัวเองด้านใน)
     */
    public static function useRight($ownerUserName, $rightId, $targetUserName): array
    {
        $code_order = null;
        $order_created = false;

        try {
            DB::beginTransaction();

            $right = DB::table('promo_rights')
                ->where('id', $rightId)
                ->where('owner_user_name', $ownerUserName)
                ->lockForUpdate()
                ->first();

            if (!$right) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'ไม่พบสิทธิ์ที่เลือก'];
            }

            if ($right->status !== 'held') {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'สิทธิ์นี้ถูกใช้แล้วหรือหมดอายุ'];
            }

            if (strtotime($right->expire_at) < time()) {
                DB::table('promo_rights')->where('id', $right->id)->update(['status' => 'expired', 'updated_at' => now()]);
                DB::commit();
                return ['status' => 'fail', 'message' => 'สิทธิ์นี้หมดอายุแล้ว'];
            }

            $config = PositionService::promoConfig($right->promo_type);
            if (!$config) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'ไม่พบชนิดโปรโมชั่นของสิทธิ์นี้'];
            }

            $target = DB::table('customers')
                ->where('user_name', trim((string) $targetUserName))
                ->lockForUpdate()
                ->first();

            $error = self::recipientError($ownerUserName, $target, $config);
            if ($error) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => $error];
            }

            $product = DB::table('products as p')
                ->leftJoin('products_details as d', function ($j) {
                    $j->on('d.product_id_fk', '=', 'p.id')->where('d.lang_id', 1);
                })
                ->leftJoin('products_cost as c', function ($j) {
                    $j->on('c.product_id_fk', '=', 'p.id')->where('c.business_location_id', 1);
                })
                ->where('p.id', $right->product_id)
                ->select('d.product_name', 'c.pv')
                ->first();

            $pv = (float) ($product->pv ?? 0);
            $product_name = $product->product_name ?? 'โปรโมชั่น';
            $old_position = PositionService::normalize($target->qualification_id);

            $code_order = \App\Http\Controllers\Frontend\FC\RunCodeController::db_code_order();

            // ตัดสิทธิ์ก่อน (ถูกล็อกแถวไว้แล้ว) กันใช้ซ้ำ
            DB::table('promo_rights')->where('id', $right->id)->update([
                'status' => 'used',
                'used_for_user_name' => $target->user_name,
                'used_code_order' => $code_order,
                'used_at' => now(),
                'updated_at' => now(),
            ]);

            // รายการที่ตกกับรหัสปลายทาง (ไม่ตัดเงินซ้ำ: เงินถูกตัดไปแล้วที่ออเดอร์ซื้อเดิม)
            $order_id = DB::table('db_orders')->insertGetId([
                'customers_id_fk' => $target->id,
                'customers_user_name' => $target->user_name,
                'position' => $old_position,
                'business_location_id_fk' => 1,
                'code_order' => $code_order,
                'quantity' => 1,
                'sum_price' => 0,
                'total_price' => 0,
                'shipping_price' => 0,
                'pv_total' => 0,
                'ewallet_price' => 0,
                // 7 = ไม่มีการจัดส่งซ้ำ (สินค้าถูกจัดการที่ออเดอร์ซื้อเดิม) และนับเป็นออเดอร์ที่จ่ายแล้ว (4-7)
                'order_status_id_fk' => 7,
                'type_order' => 'hold',
                'paid_at' => now(),
                'note' => 'ใช้สิทธิ์โปรจากรหัส ' . $ownerUserName . ' (ออเดอร์ซื้อ ' . $right->source_code_order . ')',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $order_created = true;

            DB::table('db_order_products_list')->insert([
                'order_id_fk' => $order_id,
                'code_order' => $code_order,
                'customers_username' => $target->user_name,
                'selling_price' => 0,
                'product_id_fk' => $right->product_id,
                'product_name' => $product_name,
                'amt' => 1,
                'pv' => (int) $pv,
                'total_pv' => (int) $pv,
                'total_price' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // บันทึก PV โปรลง jang_pv ให้รหัสปลายทาง เพื่อให้เข้าคำนวณ Balance (ซ้าย/ขวา)
            // ออเดอร์ใช้สิทธิ์ไม่ผ่าน run_payment จึงไม่มีใครบันทึกให้ (ถ้าล้มเหลว removeUseOrder ลบทิ้งด้วย)
            $owner_pv = (float) DB::table('customers')->where('user_name', $ownerUserName)->value('pv');
            \App\Jang_pv::create([
                'code' => \App\Http\Controllers\Frontend\FC\RunCodeController::db_code_pv(),
                'code_order' => $code_order,
                'customer_username' => $ownerUserName,
                'to_customer_username' => $target->user_name,
                'old_position' => $old_position,
                'position' => $config['target'],
                'pv_old' => $owner_pv,
                'pv' => $pv,
                'pv_balance' => $owner_pv,
                'type' => '3',
                'status' => 'Success',
            ]);

            // อัพตำแหน่ง + จ่าย Fast 5 ชั้นนับจากรหัสปลายทาง (ผู้ถือสิทธิ์ได้อัตราตามชั้นที่ตัวเองอยู่: สายตรง = ชั้น 1)
            $bonus = \App\Http\Controllers\Frontend\ConfirmCartController::runbonus_faststart(
                $target->user_name,
                $pv,
                $config['target']
            );

            if (($bonus['status'] ?? null) !== 'success') {
                DB::rollBack();
                self::removeUseOrder($code_order);
                return ['status' => 'fail', 'message' => $bonus['message'] ?? 'อัพตำแหน่ง/จ่ายโบนัสไม่สำเร็จ'];
            }

            if (DB::transactionLevel() > 0) {
                DB::commit();
            }

            return [
                'status' => 'success',
                'message' => 'ใช้สิทธิ์สำเร็จ รหัส ' . $target->user_name . ' อัพตำแหน่งจาก ' . $old_position . ' เป็น ' . $config['target'] . ' แล้ว',
                'code_order' => $code_order,
            ];
        } catch (\Throwable $e) {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($order_created && $code_order) {
                self::removeUseOrder($code_order);
            }

            \Illuminate\Support\Facades\Log::error('promo right use failed', [
                'owner' => $ownerUserName,
                'right_id' => $rightId,
                'target' => $targetUserName,
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'fail', 'message' => 'ใช้สิทธิ์ไม่สำเร็จ กรุณาลองใหม่อีกครั้งหรือติดต่อเจ้าหน้าที่'];
        }
    }

    /**
     * ไม่อัพให้ลูกทีม: รับ PV ของสิทธิ์เข้า PV สะสมของเจ้าของสิทธิ์ แล้วนำไปแจง/โอนต่อเอง
     * บันทึก jang_pv type 6 (โอน PV) จึงไม่เข้า Balance และไม่ถูกนับซ้ำตอนนำ PV ไปแจง
     * ไม่สร้างออเดอร์ ไม่จ่ายโบนัส ไม่แตะตำแหน่ง / pv_all / pv_upgrad
     *
     * บวก customers.pv เป็นขั้นสุดท้าย และคืนสิทธิ์เองเมื่อล้มเหลว เผื่อตารางที่ทรานแซกชันย้อนไม่ได้
     */
    public static function takeRightPv($ownerUserName, $rightId): array
    {
        $claimed = false;
        $code = null;

        try {
            DB::beginTransaction();

            $owner = DB::table('customers')
                ->where('user_name', $ownerUserName)
                ->lockForUpdate()
                ->first();

            $right = DB::table('promo_rights')
                ->where('id', $rightId)
                ->where('owner_user_name', $ownerUserName)
                ->lockForUpdate()
                ->first();

            if (!$owner || !$right) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'ไม่พบสิทธิ์ที่เลือก'];
            }

            if ($right->status !== 'held' || strtotime($right->expire_at) < time()) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'สิทธิ์นี้ถูกใช้แล้วหรือหมดอายุ'];
            }

            $pv = (float) DB::table('products_cost')
                ->where('product_id_fk', $right->product_id)
                ->where('business_location_id', 1)
                ->value('pv');

            if ($pv <= 0) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'สินค้าของสิทธิ์นี้ไม่มี PV กรุณาติดต่อเจ้าหน้าที่'];
            }

            // ตัดสิทธิ์แบบมีเงื่อนไข กันกดซ้ำ / ชนกับการใช้ให้ลูกทีม
            $claimed = DB::table('promo_rights')
                ->where('id', $right->id)
                ->where('status', 'held')
                ->update([
                    'status' => 'used',
                    'used_for_user_name' => $ownerUserName,
                    'used_at' => now(),
                    'updated_at' => now(),
                ]) === 1;

            if (!$claimed) {
                DB::rollBack();
                return ['status' => 'fail', 'message' => 'สิทธิ์นี้ถูกใช้แล้วหรือหมดอายุ'];
            }

            $pv_old = (float) $owner->pv;
            $code = \App\Http\Controllers\Frontend\FC\RunCodeController::db_code_pv();

            \App\Jang_pv::create([
                'code' => $code,
                'customer_username' => $ownerUserName,
                'to_customer_username' => $ownerUserName,
                'customers_username_tranfer' => $ownerUserName,
                'position' => PositionService::normalize($owner->qualification_id),
                'pv_old' => $pv_old,
                'pv_old_recive' => $pv_old,
                'pv' => $pv,
                'pv_balance' => $pv_old + $pv,
                'pv_balance_recive' => $pv_old + $pv,
                'type' => 6,
                'status' => 'Success',
                'note_orther' => 'รับ PV จากสิทธิ์โปร (ออเดอร์ซื้อ ' . $right->source_code_order . ')',
            ]);

            DB::table('customers')
                ->where('id', $owner->id)
                ->update(['pv' => DB::raw('IFNULL(pv, 0) + ' . $pv)]);

            DB::commit();

            return ['status' => 'success', 'message' => 'รับ ' . number_format($pv) . ' PV เข้าบัญชีของท่านแล้ว'];
        } catch (\Throwable $e) {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if ($claimed) {
                DB::table('promo_rights')
                    ->where('id', $rightId)
                    ->where('used_for_user_name', $ownerUserName)
                    ->update(['status' => 'held', 'used_for_user_name' => null, 'used_at' => null]);
            }
            if ($code) {
                DB::table('jang_pv')->where('code', $code)->where('customer_username', $ownerUserName)->delete();
            }

            \Illuminate\Support\Facades\Log::error('promo right take pv failed', [
                'owner' => $ownerUserName,
                'right_id' => $rightId,
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'fail', 'message' => 'รับ PV ไม่สำเร็จ กรุณาลองใหม่อีกครั้งหรือติดต่อเจ้าหน้าที่'];
        }
    }

    // ลบรายการที่สร้างตอนใช้สิทธิ์ (MyISAM ย้อนกลับไม่ได้) เมื่อขั้นตอนหลังล้มเหลว
    private static function removeUseOrder($codeOrder): void
    {
        DB::table('jang_pv')->where('code_order', $codeOrder)->delete();
        DB::table('db_order_products_list')->where('code_order', $codeOrder)->delete();
        DB::table('db_orders')->where('code_order', $codeOrder)->delete();
    }
}
