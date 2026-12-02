<?php

namespace App\Services;

use App\Models\AdminRole;
use Illuminate\Support\Facades\Auth;

/**
 * ตรวจสิทธิ์แอดมินหลังบ้าน (อ่านรายการสิทธิ์จาก config/admin_permissions.php)
 *
 * - แอดมินที่ยังไม่มี role (admin_role_id = null) → เข้าได้แค่ public_routes
 * - role ที่ is_super → ผ่านทุกอย่าง
 */
class AdminPermission
{
    /** @var array<int, array{super: bool, keys: array}> cache ต่อ request */
    protected static $resolved = [];
    protected static $routeMap = null;

    public static function user()
    {
        return Auth::guard('admin')->user();
    }

    /** key ทั้งหมดที่ประกาศใน config */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (config('admin_permissions.groups', []) as $group) {
            $keys = array_merge($keys, array_keys($group['items']));
        }
        return $keys;
    }

    /** แปลง 'group:xxx' เป็น key ในกลุ่ม */
    public static function expand(array $entries): array
    {
        $groups = config('admin_permissions.groups', []);
        $out = [];
        foreach ($entries as $entry) {
            if (strpos($entry, 'group:') === 0) {
                $g = substr($entry, 6);
                $out = array_merge($out, array_keys($groups[$g]['items'] ?? []));
            } else {
                $out[] = $entry;
            }
        }
        return array_values(array_unique($out));
    }

    /** route name => [permission keys] */
    public static function routeMap(): array
    {
        if (static::$routeMap === null) {
            static::$routeMap = [];
            foreach (config('admin_permissions.groups', []) as $group) {
                foreach ($group['items'] as $key => $item) {
                    foreach ($item['routes'] as $route) {
                        static::$routeMap[$route][] = $key;
                    }
                }
            }
        }
        return static::$routeMap;
    }

    protected static function resolve($user): array
    {
        if (!$user) {
            return ['super' => false, 'keys' => []];
        }
        if (!isset(static::$resolved[$user->id])) {
            $role = $user->admin_role_id ? AdminRole::find($user->admin_role_id) : null;
            static::$resolved[$user->id] = [
                'super' => (bool) optional($role)->is_super,
                'keys' => $role ? $role->permissionKeys() : [],
                'role' => $role,
            ];
        }
        return static::$resolved[$user->id];
    }

    public static function flush(): void
    {
        static::$resolved = [];
    }

    public static function role($user = null)
    {
        return static::resolve($user ?: static::user())['role'] ?? null;
    }

    public static function isSuper($user = null): bool
    {
        return static::resolve($user ?: static::user())['super'];
    }

    /** มีสิทธิ์ key ใด key หนึ่งหรือไม่ */
    public static function can($keys, $user = null): bool
    {
        $r = static::resolve($user ?: static::user());
        if ($r['super']) {
            return true;
        }
        return (bool) array_intersect((array) $keys, $r['keys']);
    }

    /** เข้า route นี้ได้หรือไม่ */
    public static function canRoute(?string $routeName, $user = null): bool
    {
        $user = $user ?: static::user();
        if (!$user) {
            return false;
        }
        if (static::isSuper($user)) {
            return true;
        }
        if ($routeName === null) {
            return false;
        }
        if (in_array($routeName, config('admin_permissions.public_routes', []), true)) {
            return true;
        }
        if (in_array($routeName, config('admin_permissions.super_routes', []), true)) {
            return false;
        }
        $map = static::routeMap();
        if (!isset($map[$routeName])) {
            return false; // route ที่ยังไม่ได้ผูกสิทธิ์ → ปฏิเสธไว้ก่อน
        }
        return static::can($map[$routeName], $user);
    }

    /** เข้าได้อย่างน้อยหนึ่ง route (ใช้ซ่อน/แสดงกลุ่มเมนู) */
    public static function canAnyRoute(array $routeNames, $user = null): bool
    {
        foreach ($routeNames as $name) {
            if (static::canRoute($name, $user)) {
                return true;
            }
        }
        return false;
    }
}
