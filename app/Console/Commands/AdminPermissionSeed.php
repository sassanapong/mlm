<?php

namespace App\Console\Commands;

use App\Member;
use App\Models\AdminRole;
use App\Services\AdminPermission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * สร้าง Role เริ่มต้นตาม config/admin_permissions.php (default_roles)
 * - เพิ่มเฉพาะที่ยังไม่มี ไม่แก้ไข/ลบของเดิม รันซ้ำได้
 * - ติดตั้งครั้งแรก (ยังไม่มี role เลย): แอดมินเดิมที่ยังไม่มี role ได้ "ผู้บริหาร" เพื่อให้ใช้งานได้เหมือนเดิม
 * - --users: สร้างรหัสตัวอย่างตามเอกสารลูกค้า (เฉพาะ username ที่ยังไม่มี)
 */
class AdminPermissionSeed extends Command
{
    protected $signature = 'admin:permission-seed {--users : สร้างรหัส MDKACC / MDKWH / MDKAdmin ตามเอกสารลูกค้า}';
    protected $description = 'สร้างตำแหน่ง/สิทธิ์เริ่มต้นของหลังบ้าน (ไม่ทับข้อมูลเดิม)';

    // username => [ตำแหน่ง, รหัสผ่าน, ชื่อ]
    protected $sampleUsers = [
        'MDKACC' => ['การเงิน', '454545', 'การเงิน'],
        'MDKWH' => ['คลังสินค้า', '999999', 'คลังสินค้า'],
        'MDKAdmin' => ['แอดมิน', '123456', 'แอดมิน'],
    ];

    public function handle()
    {
        $firstInstall = AdminRole::count() === 0;

        DB::transaction(function () use ($firstInstall) {
            foreach (config('admin_permissions.default_roles') as $name => $def) {
                if (AdminRole::where('name', $name)->exists()) {
                    $this->line("- มีตำแหน่ง \"{$name}\" อยู่แล้ว (ข้าม)");
                    continue;
                }
                $role = AdminRole::create([
                    'name' => $name,
                    'description' => $def['description'] ?? null,
                    'is_super' => !empty($def['is_super']),
                ]);
                $role->syncPermissions(AdminPermission::expand($def['permissions'] ?? []));
                $this->info("+ สร้างตำแหน่ง \"{$name}\" (" . count($role->permissionKeys()) . ' สิทธิ์)');
            }

            $super = AdminRole::where('is_super', true)->orderBy('id')->first();

            if ($firstInstall && $super) {
                $members = Member::whereNull('admin_role_id')->get();
                foreach ($members as $m) {
                    $m->admin_role_id = $super->id;
                    $m->save();
                    $this->info("+ {$m->username} → {$super->name} (คงสิทธิ์เดิมแบบเข้าได้ทุกเมนู)");
                }
            }

            if ($this->option('users')) {
                foreach ($this->sampleUsers as $username => [$roleName, $password, $displayName]) {
                    if (Member::where('username', $username)->exists()) {
                        $this->line("- มีผู้ใช้ {$username} อยู่แล้ว (ข้าม ไม่แก้รหัสผ่าน)");
                        continue;
                    }
                    $role = AdminRole::where('name', $roleName)->first();
                    Member::create([
                        'username' => $username,
                        'password' => md5($password),
                        'name' => $displayName,
                        'last_name' => '-',
                        'phone' => '-',
                        'role' => 'MB',
                        'status' => 1,
                        'admin_role_id' => optional($role)->id,
                    ]);
                    $this->info("+ สร้างผู้ใช้ {$username} → {$roleName}");
                }
            }
        });

        return 0;
    }
}
