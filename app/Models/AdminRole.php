<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminRole extends Model
{
    protected $table = 'admin_roles';
    protected $guarded = [];
    protected $casts = ['is_super' => 'boolean'];

    public function permissionRows()
    {
        return $this->hasMany(AdminRolePermission::class, 'admin_role_id');
    }

    public function members()
    {
        return $this->hasMany(\App\Member::class, 'admin_role_id');
    }

    public function permissionKeys(): array
    {
        return $this->permissionRows()->pluck('permission')->all();
    }

    /** แทนที่สิทธิ์ทั้งหมดของ role นี้ด้วยรายการใหม่ (เฉพาะ key ที่มีใน config) */
    public function syncPermissions(array $keys): void
    {
        $valid = array_values(array_intersect(array_unique($keys), \App\Services\AdminPermission::allKeys()));

        $this->permissionRows()->whereNotIn('permission', $valid ?: [''])->delete();
        $existing = $this->permissionRows()->pluck('permission')->all();

        foreach (array_diff($valid, $existing) as $key) {
            $this->permissionRows()->create(['permission' => $key]);
        }
    }
}
