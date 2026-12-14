<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * สวิตช์เปิด/ปิดทั้งระบบ SalePage (ตั้งจากหลังบ้าน /admin/salepage_setting)
 * ปิด = หน้าบ้านไม่แสดงทั้งระบบ: หน้าขาย /sp/*, เช็คพัสดุ, หน้า Affiliate ของสมาชิก, แบนเนอร์/เมนูในหน้าสมาชิก
 * ไม่กระทบ: หลังบ้าน, การอนุมัติสลิป, การจ่ายโบนัสของออเดอร์ที่มีอยู่, หน้าผลการสั่งซื้อ (done)
 * ไม่เคยตั้งค่า / ยังไม่มีตาราง = เปิด
 */
class SalePageSystem
{
    const KEY = 'system_enabled';

    private static $memo = null;

    public static function enabled(): bool
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        try {
            $v = DB::table('salepage_settings')->where('key', self::KEY)->value('value');
            self::$memo = ($v === null) ? true : ($v !== '0');
        } catch (\Throwable $e) {
            self::$memo = true;
        }

        return self::$memo;
    }

    public static function set(bool $on): void
    {
        DB::table('salepage_settings')->updateOrInsert(
            ['key' => self::KEY],
            ['value' => $on ? '1' : '0', 'updated_at' => now(), 'created_at' => now()]
        );
        self::$memo = $on;
    }
}
