<?php

namespace App\Support;

/**
 * ขนส่งที่ใช้จัดส่ง (db_orders.tracking_type = Kerry / Flash / Ems) และลิงก์ติดตามพัสดุของแต่ละเจ้า
 */
class Carrier
{
    private static $map = [
        'kerry' => ['Kerry Express', 'https://th.kerryexpress.com/th/track/?track=%s'],
        'flash' => ['Flash Express', 'https://www.flashexpress.co.th/tracking/?se=%s'],
        'ems' => ['ไปรษณีย์ไทย (EMS)', 'https://track.thailandpost.co.th/?trackNumber=%s'],
    ];

    public static function name($type): ?string
    {
        $k = strtolower(trim((string) $type));
        return $k === '' ? null : (self::$map[$k][0] ?? trim((string) $type));
    }

    // เลขพัสดุอาจมีหลายเลขคั่นด้วยช่องว่าง/คอมมา -> [['no' =>, 'url' => ?], ...]
    public static function numbers($type, $trackingNo): array
    {
        $k = strtolower(trim((string) $type));
        $out = [];
        foreach (preg_split('/[\s,]+/', trim((string) $trackingNo), -1, PREG_SPLIT_NO_EMPTY) as $no) {
            if (!preg_match('/^[A-Za-z0-9\-]{5,40}$/', $no)) {
                continue;
            }
            $out[] = ['no' => $no, 'url' => isset(self::$map[$k]) ? sprintf(self::$map[$k][1], rawurlencode($no)) : null];
        }
        return $out;
    }
}
