<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * สิทธิ์เมนูหลังบ้านตามตำแหน่ง (member.position_id -> admin_positions -> admin_position_menus)
 *  - ผู้ดูแลที่ยังไม่มีตำแหน่ง (position_id ว่าง) หรือยังไม่มีตาราง = เห็นและเข้าได้ทุกเมนู (ไม่ล็อกใครออก)
 *  - แถบเมนู: ซ่อนเมนูที่ตำแหน่งไม่มีสิทธิ์ (show/showAny)
 *  - เข้า URL ตรง: middleware admin.menu บล็อกหน้าของเมนูที่ไม่มีสิทธิ์ (allowsPath) — ตรวจตาม URL ของหน้าเมนูและ URL ย่อยใต้หน้านั้น
 *    (ปลายทาง ajax ที่อยู่นอก URL ของหน้าเมนู ไม่ได้ถูกกั้นแยก)
 *  - เมนูที่ไม่อยู่ใน config/admin_menu.php + หน้า Dashboard = ทุกคนเข้าได้
 */
class AdminMenu
{
    private static $allowed = false; // false = ยังไม่โหลด, null = เข้าได้ทุกเมนู, array = รายการ key
    private static $uris = null;

    public static function catalog(): array
    {
        return config('admin_menu.groups', []);
    }

    public static function keys(): array
    {
        $k = [];
        foreach (self::catalog() as $g) {
            foreach ($g['items'] as $i) {
                $k[] = $i['key'];
            }
        }

        return $k;
    }

    public static function reset(): void
    {
        self::$allowed = false;
    }

    // null = เข้าได้ทุกเมนู
    public static function allowedKeys(): ?array
    {
        if (self::$allowed !== false) {
            return self::$allowed;
        }
        self::$allowed = null;
        try {
            $m = Auth::guard('admin')->user();
            if ($m && !empty($m->position_id)) {
                self::$allowed = DB::table('admin_position_menus')->where('position_id', $m->position_id)->pluck('menu_key')->all();
            }
        } catch (\Throwable $e) {
            self::$allowed = null;
        }

        return self::$allowed;
    }

    public static function can(string $key): bool
    {
        $a = self::allowedKeys();

        return $a === null || !in_array($key, self::keys(), true) || in_array($key, $a, true);
    }

    public static function show(string $key): bool
    {
        return self::can($key);
    }

    // กลุ่มเมนู: แสดงเมื่อมีเมนูย่อยอย่างน้อยหนึ่งอันที่มีสิทธิ์
    public static function showAny(array $keys): bool
    {
        foreach ($keys as $k) {
            if (self::can($k)) {
                return true;
            }
        }

        return false;
    }

    // [key => uri prefix (ตัด {param})] ของเมนูทั้งหมด
    private static function uris(): array
    {
        if (self::$uris !== null) {
            return self::$uris;
        }
        self::$uris = [];
        foreach (self::keys() as $k) {
            $r = Route::getRoutes()->getByName($k);
            if ($r) {
                self::$uris[$k] = trim(preg_replace('~/?\{[^}]*\}.*$~', '', $r->uri()), '/');
            }
        }

        return self::$uris;
    }

    // เข้า URL นี้ได้ไหม ($path ไม่มี / นำหน้า เช่น admin/member/get_data_member)
    public static function allowsPath(string $path): bool
    {
        if (self::allowedKeys() === null) {
            return true;
        }
        $path = trim($path, '/');
        $owners = [];
        foreach (self::uris() as $k => $u) {
            if ($u !== '' && ($path === $u || strpos($path, $u . '/') === 0)) {
                $owners[] = $k;
            }
        }
        if (!$owners) {
            return true;
        }
        foreach ($owners as $k) {
            if (self::can($k)) {
                return true;
            }
        }

        return false;
    }

    // เมนูแรกที่ตำแหน่งนี้เข้าได้ (ไว้พาไปหลังถูกบล็อก) ไม่มี = Dashboard
    public static function firstAllowedUrl(): string
    {
        foreach (self::keys() as $k) {
            if (self::can($k) && Route::has($k)) {
                try {
                    return route($k);
                } catch (\Throwable $e) {
                }
            }
        }

        return route('admin.Dashboard');
    }
}
