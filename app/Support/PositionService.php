<?php

namespace App\Support;

/*
|--------------------------------------------------------------------------
| PositionService
|--------------------------------------------------------------------------
|
| ศูนย์กลางของตรรกะ "อัพตำแหน่ง" ทั้งระบบ
|
| เดิมตรรกะนี้กระจายอยู่หลายที่ (JPController, ConfirmCartController,
| Register*Controller) ทำให้เกณฑ์ PV ไม่ตรงกันและแก้ยาก
| ต่อไปถ้าจะเปลี่ยนเกณฑ์ PV หรือลำดับตำแหน่ง ให้แก้ที่ไฟล์นี้ที่เดียว
|
*/

class PositionService
{
    /*
    |--------------------------------------------------------------------------
    | ตำแหน่งเริ่มต้น
    |--------------------------------------------------------------------------
    */
    const DEFAULT_POSITION = 'MC';

    /*
    |--------------------------------------------------------------------------
    | จำนวนวันที่ต่ออายุต่อการแจงอัพ 1 ครั้ง
    |--------------------------------------------------------------------------
    */
    const EXTEND_DAYS = 33;

    /*
    |--------------------------------------------------------------------------
    | บันไดตำแหน่ง (เรียงจากต่ำไปสูง)
    |--------------------------------------------------------------------------
    |
    | pv = PV สะสม (pv_upgrad รวม) ขั้นต่ำที่ต้องถึงจึงจะได้ตำแหน่งนั้น
    |
    | *** แก้เกณฑ์ PV ที่นี่ที่เดียว ***
    |
    */
    const LADDER = [
        ['code' => 'MC',   'pv' => 0],
        ['code' => 'MB',   'pv' => 20],
        ['code' => 'MO',   'pv' => 270],
        ['code' => 'VIP',  'pv' => 900],
        ['code' => 'VVIP', 'pv' => 2700],
    ];

    /*
    |--------------------------------------------------------------------------
    | โปรเปิดตัว: แจงปรับตำแหน่ง (หน้า jp_clarify > แจงปรับตำแหน่งให้สูงขึ้น)
    |--------------------------------------------------------------------------
    |
    | แจง PV "ครั้งเดียว" ตั้งแต่ยอดที่กำหนดขึ้นไป จึงได้ตำแหน่งตามโปร
    |   800 PV ขึ้นไป  -> VVIP
    |   1600 PV ขึ้นไป -> STAR
    | แจงสะสมหลายครั้งไม่เข้าโปร (ใช้ยอด PV ของรายการนั้นรายการเดียว ไม่ใช่ pv_upgrad สะสม)
    | โปรไม่ลดตำแหน่ง และไม่ยุ่งกับตำแหน่งที่อยู่นอกบันได MC-VVIP
    |
    | *** จบโปร: ตั้ง PROMO_ENABLED = false ที่เดียว ***
    |
    */
    // ปิดโปรทั้งระบบ (หน้า /join และหน้าแจง PV) — เปิดกลับด้วย true
    const PROMO_ENABLED = false;

    // โปรในหน้าแจง PV (jp_clarify > แจงปรับตำแหน่ง) ปิดอยู่ — เปิดกลับด้วย true
    const PROMO_JANG_ENABLED = false;

    const PROMO_UPGRADE = [
        ['code' => 'VVIP', 'pv' => 800],
        ['code' => 'STAR', 'pv' => 1600],
    ];

    /*
    |--------------------------------------------------------------------------
    | โปรตอนสมัคร: ปิดแล้ว (ย้ายไปเป็นโปรแจงปรับตำแหน่งด้านบน)
    |--------------------------------------------------------------------------
    |
    | คงไว้เพื่อให้โค้ดที่เรียก fromRegisterPv() / REGISTER_PROMO ยังทำงานได้
    | ค่าว่าง = สมัครแล้วได้ตำแหน่งตาม LADDER ปกติ
    |
    */
    const REGISTER_PROMO = [];

    /*
    |--------------------------------------------------------------------------
    | PV ขั้นต่ำที่ต่ออายุ expire_date_bonus / expire_date_bonus_balance ด้วย
    |--------------------------------------------------------------------------
    |
    | ต่ำกว่านี้ (แต่ถึง MB) จะต่อแค่ expire_date อย่างเดียว
    |
    */
    const PV_EXTEND_BONUS = 270;

    /*
    |--------------------------------------------------------------------------
    | Normalize Qualification
    |--------------------------------------------------------------------------
    |
    | ค่าว่าง / null / '-' ให้ถือเป็น MC
    |
    */
    public static function normalize($qualification)
    {
        if (empty($qualification) || $qualification === '-') {
            return self::DEFAULT_POSITION;
        }

        return $qualification;
    }

    /*
    |--------------------------------------------------------------------------
    | ลำดับขั้นของตำแหน่ง
    |--------------------------------------------------------------------------
    |
    | MC = 0, MB = 1, MO = 2, VIP = 3, VVIP = 4
    | ตำแหน่งที่ไม่อยู่ในบันได (STAR, MG, MR ฯลฯ) คืน null
    |
    */
    public static function rank($position)
    {
        foreach (self::LADDER as $index => $step) {
            if ($step['code'] === $position) {
                return $index;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | PV สะสม -> ตำแหน่งสูงสุดที่ถึงเกณฑ์
    |--------------------------------------------------------------------------
    */
    public static function fromPv($pvTotal)
    {
        $pvTotal = (float) $pvTotal;
        $position = self::DEFAULT_POSITION;

        foreach (self::LADDER as $step) {
            if ($pvTotal >= $step['pv']) {
                $position = $step['code'];
            }
        }

        return $position;
    }

    /*
    |--------------------------------------------------------------------------
    | ตำแหน่งตอนสมัคร (ตอนนี้ = fromPv เพราะ REGISTER_PROMO ว่าง)
    |--------------------------------------------------------------------------
    */
    public static function fromRegisterPv($pv)
    {
        $position = self::fromPv($pv);

        foreach (self::REGISTER_PROMO as $step) {
            if ((float) $pv >= $step['pv']) {
                $position = $step['code'];
            }
        }

        return $position;
    }

    /*
    |--------------------------------------------------------------------------
    | ตำแหน่งตอนสมัครผ่านลิงก์ /join (ซื้อสินค้า "บิลเดียว" แล้วสมัคร)
    |--------------------------------------------------------------------------
    |
    | ใช้บันไดปกติที่ต่ำกว่าโปร + ขั้นโปร (PROMO_UPGRADE) เพราะ PV ของบิลนี้คือ "ครั้งเดียว"
    | เข้าเงื่อนไขโปรเดียวกับหน้าแจงปรับตำแหน่ง: 800 PV ขึ้นไป = VVIP, 1,600 PV ขึ้นไป = STAR
    | ปิดโปร (PROMO_ENABLED = false) แล้วจะกลับไปใช้บันไดปกติเอง
    |
    */
    public static function registerBillSteps()
    {
        if (!self::PROMO_ENABLED || empty(self::PROMO_UPGRADE)) {
            return self::LADDER;
        }

        $firstPromoPv = self::PROMO_UPGRADE[0]['pv'];
        $steps = array_values(array_filter(self::LADDER, function ($step) use ($firstPromoPv) {
            return $step['pv'] < $firstPromoPv;
        }));

        return array_merge($steps, self::PROMO_UPGRADE);
    }

    public static function fromRegisterBill($pv)
    {
        $position = self::DEFAULT_POSITION;

        foreach (self::registerBillSteps() as $step) {
            if ((float) $pv >= $step['pv']) {
                $position = $step['code'];
            }
        }

        return $position;
    }

    /*
    |--------------------------------------------------------------------------
    | สินค้าโปรโมชั่น "$" (ชื่อสินค้าขึ้นต้นด้วย $): ซื้อแล้วอัพเป็น VVIP ทันที
    |--------------------------------------------------------------------------
    |
    | ใช้กับการสมัครผ่านลิงก์ /join (ฝั่งสั่งซื้อปกติอัพ VVIP ที่ ConfirmCartController)
    | ผู้ซื้อต้องมีตำแหน่ง MC/MB/MO/VIP เท่านั้น (VVIP ขึ้นไปซื้อไม่ได้)
    |
    */
    const UPGRADE_PRODUCT_PREFIX = '$';
    const UPGRADE_PRODUCT_POSITION = 'VVIP';

    // ตำแหน่งสูงสุดที่ยังซื้อสินค้า $ ได้ (dataset_qualification.id: MC1 MB2 MO3 VIP4 VVIP5 STAR6)
    const UPGRADE_PRODUCT_MAX_BUYER_ID = 4;

    public static function isUpgradeProduct($productName)
    {
        return strpos(ltrim((string) $productName), self::UPGRADE_PRODUCT_PREFIX) === 0;
    }

    // $target = ตำแหน่งที่โปรอัพให้ (โปร promo_type เช่น STAR) ว่าง = VVIP ตามโปร $
    public static function fromRegisterBillWithProduct($pv, $hasUpgradeProduct, $target = null)
    {
        $position = self::fromRegisterBill($pv);

        if (!$hasUpgradeProduct) {
            return $position;
        }

        // สมัครใหม่พร้อมสินค้า $ ได้ VVIP เสมอ (ถ้าบิลนี้ได้ตำแหน่งนอกบันไดจากโปรอยู่แล้ว ไม่ลดลง)
        // โปร promo_type ได้ตำแหน่ง $target (เช่น STAR) แทน
        if (self::rank($position) === null && !$target) {
            return $position;
        }

        return $target ?: self::UPGRADE_PRODUCT_POSITION;
    }

    /*
    |--------------------------------------------------------------------------
    | โปรอัพ STAR (ระบุที่ products.promo_type ไม่ผูกกับชื่อสินค้า)
    |--------------------------------------------------------------------------
    |
    | ช่องทางซื้อ:
    |   สมัครผ่าน /join              -> ได้ผลทันที (อัพ target + จ่าย Fast) ไม่มีโฮ
    |   ในระบบ + ตำแหน่ง immediate_codes -> ได้ผลทันที ซื้อได้ 1 ครั้งต่อรหัส
    |   ในระบบ + ตำแหน่ง hold_codes      -> บังคับโฮ ได้สิทธิ์ (promo_rights) เก็บไว้ใช้ให้ลูกทีม
    |   ตำแหน่งอื่น (เช่น MC)            -> ซื้อในระบบไม่ได้
    |
    | recipient_codes = ตำแหน่งของลูกทีมที่รับสิทธิ์ได้ (ใช้ตอนแจงสิทธิ์ ระยะ 2)
    | ห้ามซื้อรวมกับสินค้าอื่นในบิลเดียว / PV ของสินค้าไม่สะสม (จ่าย Fast ตอนได้ผลเท่านั้น)
    |
    | *** hold_codes ต้องตรงกับรหัสตำแหน่งจริงที่ถือเป็น "STAR ขึ้นไป" ใน dataset_qualification ***
    |
    */
    const PROMO_STAR = 'star_upgrade';

    const PROMO_TYPES = [
        'star_upgrade' => [
            'target' => 'STAR',
            'immediate_codes' => ['MB', 'MO', 'VIP', 'VVIP'],
            'hold_codes' => ['STAR', 'MDK_STAR', 'XVVIP', 'SVVIP', 'MG', 'MR', 'ME', 'MD'],
            'recipient_codes' => ['MB', 'MO', 'VIP', 'VVIP'],
            'once_per_user' => true,
        ],
    ];

    // ตั้งค่าของชนิดโปร (null = ไม่ใช่โปรที่รู้จัก)
    public static function promoConfig($promoType)
    {
        return self::PROMO_TYPES[(string) $promoType] ?? null;
    }

    // promo_type ของสินค้า (null = สินค้าปกติ)
    public static function productPromoType($productId)
    {
        $type = \Illuminate\Support\Facades\DB::table('products')
            ->where('id', $productId)
            ->value('promo_type');

        return self::promoConfig($type) ? $type : null;
    }

    // promo_type ของสินค้าหลายตัว [product_id => promo_type] เฉพาะที่เป็นโปร
    public static function promoTypesOf(array $productIds)
    {
        if (!$productIds) {
            return [];
        }

        $rows = \Illuminate\Support\Facades\DB::table('products')
            ->whereIn('id', $productIds)
            ->whereNotNull('promo_type')
            ->pluck('promo_type', 'id');

        $result = [];
        foreach ($rows as $id => $type) {
            if (self::promoConfig($type)) {
                $result[$id] = $type;
            }
        }

        return $result;
    }

    /*
    | โหมดการซื้อในระบบของตำแหน่งนี้: 'immediate' | 'hold' | null (ซื้อไม่ได้)
    */
    public static function promoBuyMode($promoType, $position)
    {
        $config = self::promoConfig($promoType);
        if (!$config) {
            return null;
        }

        $position = self::normalize($position);

        if (in_array($position, $config['immediate_codes'], true)) {
            return 'immediate';
        }
        if (in_array($position, $config['hold_codes'], true)) {
            return 'hold';
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | อัตราโบนัสแนะนำ 5 ชั้น (แผนใหม่ — ใช้ร่วมกับหน้าแจงปรับตำแหน่ง)
    |--------------------------------------------------------------------------
    |
    | $level = ชั้นที่ 1-5 ขึ้นไปตามสายแนะนำ, $qualification = ตำแหน่งของ "ผู้รับโบนัส"
    | คืนเป็น % ของ PV (ยังไม่หักภาษี 3%)
    |
    |   ชั้น 1: MB 50 / MO 70 / VIP 90 / ตำแหน่งอื่น (VVIP ขึ้นไป) 120 / MC 0
    |   ชั้น 2: 5  (MC, MB = 0)
    |   ชั้น 3: 5  (MC, MB, MO = 0)
    |   ชั้น 4: 3  (MC, MB, MO, VIP = 0)
    |   ชั้น 5: 2  (MC, MB, MO, VIP = 0)
    |
    | ปัจจุบันใช้ที่ ConfirmCartController::runbonus_faststart (ซื้อโปร $)
    | หน้าแจง (JPController) และหน้าสมัคร (PublicRegisterService) ยังมีตารางเดียวกันในโค้ดของตัวเอง
    |
    */
    public static function referralBonusRate($level, $qualification)
    {
        $q = self::normalize($qualification);

        if ($level == 1) {
            return ['MC' => 0, 'MB' => 50, 'MO' => 70, 'VIP' => 90][$q] ?? 120;
        }

        $zero = [
            2 => ['MC', 'MB'],
            3 => ['MC', 'MB', 'MO'],
            4 => ['MC', 'MB', 'MO', 'VIP'],
            5 => ['MC', 'MB', 'MO', 'VIP'],
        ];
        $percent = [2 => 5, 3 => 5, 4 => 3, 5 => 2];

        if (!isset($percent[$level])) {
            return 0;
        }

        return in_array($q, $zero[$level], true) ? 0 : $percent[$level];
    }

    /*
    |--------------------------------------------------------------------------
    | ตำแหน่งตามโปรแจงปรับตำแหน่ง
    |--------------------------------------------------------------------------
    |
    | $pvInput = PV ที่แจงในรายการนี้รายการเดียว (ไม่ใช่ PV สะสม)
    | $currentPosition = ตำแหน่งหลังคำนวณปกติแล้ว
    |
    | คืนตำแหน่งตามโปร ถ้าเข้าเงื่อนไขและสูงกว่าตำแหน่งปัจจุบัน
    | ไม่เข้าเงื่อนไข คืน null
    |
    */
    public static function promoUpgrade($pvInput, $currentPosition)
    {
        if (!self::PROMO_ENABLED || !self::PROMO_JANG_ENABLED) {
            return null;
        }

        // ตำแหน่งนอกบันได (STAR, MG ฯลฯ) ไม่ยุ่ง
        $currentRank = self::rank(self::normalize($currentPosition));
        if ($currentRank === null) {
            return null;
        }

        // เลือกขั้นสูงสุดที่ PV ของรายการนี้ถึงเกณฑ์
        $promoCode = null;
        foreach (self::PROMO_UPGRADE as $step) {
            if ((float) $pvInput >= $step['pv']) {
                $promoCode = $step['code'];
            }
        }

        if ($promoCode === null) {
            return null;
        }

        $targetRank = self::rank($promoCode);

        // STAR อยู่นอกบันได = สูงกว่าทุกขั้นในบันไดเสมอ
        if ($targetRank === null || $targetRank > $currentRank) {
            return $promoCode;
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | คำนวณตำแหน่งใหม่
    |--------------------------------------------------------------------------
    |
    | กติกา: ตำแหน่งใหม่ = ค่าที่สูงกว่าระหว่าง "ตำแหน่งเดิม" กับ "ตำแหน่งตาม PV"
    |        ไม่มีการลดตำแหน่งลง
    |
    | ตำแหน่งที่ไม่อยู่ในบันได (STAR, MG, MR, ME, MD ฯลฯ) จะคืนค่าเดิม
    | ไม่ถูกแตะต้อง
    |
    */
    public static function calculate($oldPosition, $pvUpgradTotal)
    {
        $oldPosition = self::normalize($oldPosition);
        $oldRank = self::rank($oldPosition);

        // ตำแหน่งนอกบันได ไม่ยุ่ง
        if ($oldRank === null) {
            return $oldPosition;
        }

        $newPosition = self::fromPv($pvUpgradTotal);
        $newRank = self::rank($newPosition);

        return $newRank > $oldRank ? $newPosition : $oldPosition;
    }

    /*
    |--------------------------------------------------------------------------
    | ต่ออายุวันหมดอายุ
    |--------------------------------------------------------------------------
    |
    | - ไม่มีวันหมดอายุเดิม     -> วันนี้ + 33 วัน
    | - เหลือน้อยกว่า 33 วัน    -> ดันให้ครบ 33 วันนับจากวันนี้
    | - เหลือตั้งแต่ 33 วันขึ้นไป -> คงเดิม
    |
    */
    public static function extendExpireDate($expireDate)
    {
        $days = self::EXTEND_DAYS;

        if (empty($expireDate)) {
            return date('Y-m-d', strtotime("+{$days} day"));
        }

        $today = strtotime(date('Y-m-d'));
        $expireTime = strtotime($expireDate);

        $daysDiff = ceil(($expireTime - $today) / 86400);

        if ($daysDiff < $days) {
            $daysToAdd = $days - $daysDiff;

            return date('Y-m-d', strtotime("+{$daysToAdd} day", $expireTime));
        }

        return $expireDate;
    }

    /*
    |--------------------------------------------------------------------------
    | คำนวณวันหมดอายุใหม่จาก PV ที่แจงเข้ามาครั้งนี้
    |--------------------------------------------------------------------------
    |
    | $current = [
    |     'expire_date'               => ...,
    |     'expire_date_bonus'         => ...,
    |     'expire_date_bonus_balance' => ...,
    | ]
    |
    | เกณฑ์:
    |   - PV < 20            -> ไม่ต่ออะไรเลย
    |   - PV 20 ถึง < 270    -> ต่อ expire_date
    |   - PV >= 270          -> ต่อทั้ง 3 ค่า
    |
    */
    public static function expireDates(array $current, $pvInput)
    {
        $pvInput = (float) $pvInput;

        $expire_date = $current['expire_date'] ?? null;
        $expire_date_bonus = $current['expire_date_bonus'] ?? null;
        $expire_date_bonus_balance = $current['expire_date_bonus_balance'] ?? null;

        $pvMinUpgrade = self::LADDER[1]['pv']; // PV ขั้นต่ำที่ถือว่าแจงอัพ (MB)

        if ($pvInput >= $pvMinUpgrade) {
            $expire_date = self::extendExpireDate($expire_date);
        }

        if ($pvInput >= self::PV_EXTEND_BONUS) {
            $expire_date_bonus = self::extendExpireDate($expire_date_bonus);
            $expire_date_bonus_balance = self::extendExpireDate($expire_date_bonus_balance);
        }

        return [
            'expire_date' => $expire_date,
            'expire_date_bonus' => $expire_date_bonus,
            'expire_date_bonus_balance' => $expire_date_bonus_balance,
        ];
    }
}
