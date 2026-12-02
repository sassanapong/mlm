<?php

namespace App\Console\Commands;

use App\Models\AdminRole;
use App\Services\AdminPermission;
use Illuminate\Console\Command;

/**
 * เพิ่มสิทธิ์ให้ตำแหน่งที่มีอยู่แล้ว (เพิ่มอย่างเดียว ไม่ถอดสิทธิ์เดิม) — ใช้ตอนเพิ่มเมนูใหม่
 *   php artisan admin:permission-grant คลังสินค้า po.view po.create po.receive
 */
class AdminPermissionGrant extends Command
{
    protected $signature = 'admin:permission-grant {role : ชื่อตำแหน่ง} {permissions* : key ของสิทธิ์ หรือ group:<ชื่อกลุ่ม>}';
    protected $description = 'เพิ่มสิทธิ์ให้ตำแหน่ง (ไม่ถอดสิทธิ์เดิม)';

    public function handle()
    {
        $role = AdminRole::where('name', $this->argument('role'))->first();
        if (!$role) {
            $this->error('ไม่พบตำแหน่ง "' . $this->argument('role') . '"');
            return 1;
        }

        $wanted = AdminPermission::expand($this->argument('permissions'));
        $unknown = array_diff($wanted, AdminPermission::allKeys());
        if ($unknown) {
            $this->error('ไม่รู้จักสิทธิ์: ' . implode(', ', $unknown));
            return 1;
        }

        $current = $role->permissionKeys();
        $role->syncPermissions(array_merge($current, $wanted));
        $added = array_diff($wanted, $current);
        $this->info($role->name . ': เพิ่ม ' . count($added) . ' สิทธิ์' . ($added ? ' (' . implode(', ', $added) . ')' : ''));
        return 0;
    }
}
