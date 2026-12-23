<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * สิทธิ์เมนูหลังบ้านตามตำแหน่ง (member.position_id -> admin_positions -> admin_position_menus)
 *  - ผู้ดูแลที่ยังไม่มีตำแหน่ง (position_id ว่าง) หรือยังไม่มีตาราง = เห็นและเข้าได้ทุกเมนู (ไม่ล็อกใครออก)
 *  - แถบเมนู: ซ่อนเมนูที่ตำแหน่งไม่มีสิทธิ์ (show/showAny)
 *  - ทุก route หลังบ้านผ่าน middleware admin.menu -> allowsRoute: เจ้าของ = config('admin_menu.routes')
 *    ถ้าไม่ระบุ = เมนูที่ URL หน้านั้นครอบอยู่ ; ไม่มีเจ้าของ = เฉพาะตำแหน่งที่มีสิทธิ์ครบ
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

    // ตำแหน่งนี้มีสิทธิ์ครบทุกเมนู (หรือยังไม่กำหนดตำแหน่ง)
    public static function full(): bool
    {
        $a = self::allowedKeys();

        return $a === null || !array_diff(self::keys(), $a);
    }

    // เมนูเจ้าของของ route (uri ตามที่ประกาศ เช่น admin/product/delete/{id}) ว่าง = ไม่มีเจ้าของ
    public static function owners(string $uri): array
    {
        $uri = trim($uri, '/');
        $map = config('admin_menu.routes', []);
        if (isset($map[$uri])) {
            return $map[$uri];
        }
        $owners = [];
        foreach (self::uris() as $k => $u) {
            if ($u !== '' && ($uri === $u || strpos($uri, $u . '/') === 0)) {
                $owners[] = $k;
            }
        }

        return $owners;
    }

    // เรียก route นี้ได้ไหม (ปิดไว้ก่อน: ไม่มีเจ้าของ = เฉพาะสิทธิ์ครบ)
    public static function allowsRoute(string $uri): bool
    {
        if (self::full() || in_array(trim($uri, '/'), config('admin_menu.public', []), true)) {
            return true;
        }
        foreach (self::owners($uri) as $k) {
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
