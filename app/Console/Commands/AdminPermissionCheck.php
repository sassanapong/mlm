<?php

namespace App\Console\Commands;

use App\Services\AdminPermission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/**
 * ตรวจว่า route หลังบ้านทุกตัวถูกผูกสิทธิ์ใน config/admin_permissions.php
 * (route ที่ไม่ได้ผูก จะถูกปฏิเสธสำหรับคนที่ไม่ใช่ผู้บริหาร)
 */
class AdminPermissionCheck extends Command
{
    protected $signature = 'admin:permission-check';
    protected $description = 'แสดง route หลังบ้านที่ยังไม่ได้ผูกสิทธิ์ และชื่อ route ใน config ที่ไม่มีอยู่จริง';

    public function handle()
    {
        $map = AdminPermission::routeMap();
        $known = array_merge(
            array_keys($map),
            config('admin_permissions.public_routes', []),
            config('admin_permissions.super_routes', [])
        );

        $unmapped = [];
        $existing = [];
        foreach (Route::getRoutes() as $route) {
            // ใช้ middleware() (ประกาศใน route) ไม่ใช้ gatherMiddleware() ซึ่งต้อง resolve controller
            if (!in_array('admin.permission', (array) $route->middleware(), true)) {
                continue;
            }
            $name = $route->getName();
            $existing[] = $name;
            if ($name === null || !in_array($name, $known, true)) {
                $unmapped[] = ($name ?? '(ไม่มีชื่อ)') . '  [' . $route->uri() . ']';
            }
        }

        $stale = array_diff(array_unique($known), $existing);

        foreach ($unmapped as $u) {
            $this->error('ยังไม่ผูกสิทธิ์: ' . $u);
        }
        foreach ($stale as $s) {
            $this->warn('ใน config แต่ไม่มี route นี้: ' . $s);
        }
        if (!$unmapped && !$stale) {
            $this->info('OK — route หลังบ้านทุกตัวผูกสิทธิ์แล้ว (' . count(array_unique($existing)) . ' routes)');
        }

        return $unmapped ? 1 : 0;
    }
}
