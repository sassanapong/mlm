<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * ส่วนแรกของหน้า Affiliate ของสมาชิก (/salepage_affiliate): ข้อความต้อนรับ + วิดีโออธิบาย
 * ตั้งจากหลังบ้าน SalePage Setting > หน้า Affiliate (ส่วนแรก) เก็บในตาราง salepage_settings (key/value)
 * ยังไม่เคยตั้ง / ยังไม่มีตาราง = ใช้ค่าเริ่มต้นด้านล่าง
 */
class SalePageIntro
{
    const FIELDS = ['on', 'lead', 'title', 'sub', 'video', 'video_title', 'video_caption'];
    const MAX = ['lead' => 60, 'title' => 120, 'sub' => 200, 'video_title' => 80, 'video_caption' => 120];

    public static function defaults(): array
    {
        return [
            'on' => '1',
            'lead' => 'ขอแสดงความยินดี',
            'title' => "โอกาสสร้างรายได้แบบไร้ขีดจำกัด\nอยู่ในมือคุณแล้ว",
            'sub' => 'แชร์เองก็ได้เยอะ สอนคนให้แชร์เป็นยิ่งได้เยอะกว่า',
            'video' => '',
            'video_title' => 'วิธีสร้างรายได้จาก Affiliate',
            'video_caption' => 'วิดีโออธิบาย ดูก่อนเริ่มแชร์',
        ];
    }

    public static function get(): array
    {
        $out = self::defaults();
        try {
            foreach (DB::table('salepage_settings')->where('key', 'like', 'intro_%')->pluck('value', 'key') as $k => $v) {
                $f = substr($k, 6);
                if (array_key_exists($f, $out) && $v !== null) {
                    $out[$f] = $v;
                }
            }
        } catch (\Throwable $e) {
        }

        return $out;
    }

    public static function save(array $v): void
    {
        foreach (self::FIELDS as $f) {
            DB::table('salepage_settings')->updateOrInsert(
                ['key' => 'intro_' . $f],
                ['value' => (string) ($v[$f] ?? ''), 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
