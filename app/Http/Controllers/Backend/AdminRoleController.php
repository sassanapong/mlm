<?php

namespace App\Http\Controllers\Backend;

use App\Member;
use App\Models\AdminRole;
use App\Services\AdminPermission;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/**
 * กำหนดสิทธิ์ (Role) — เฉพาะผู้บริหาร (is_super) ตาม super_routes ใน config/admin_permissions.php
 */
class AdminRoleController extends Controller
{
    public function index()
    {
        $roles = AdminRole::withCount(['permissionRows', 'members'])->orderByDesc('is_super')->orderBy('id')->get();
        $members = Member::orderBy('id')->get(['id', 'username', 'name', 'last_name', 'role', 'status', 'admin_role_id']);
        $totalPermissions = count(AdminPermission::allKeys());

        return view('backend.admin_role.index', compact('roles', 'members', 'totalPermissions'));
    }

    public function create()
    {
        $role = new AdminRole();
        $checked = [];
        return view('backend.admin_role.form', compact('role', 'checked'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $request) {
            $role = AdminRole::create($data);
            $role->syncPermissions((array) $request->input('permissions', []));
        });

        return redirect()->route('admin_roles')->with('success', 'สร้างสิทธิ์ "' . $data['name'] . '" เรียบร้อย');
    }

    public function edit($id)
    {
        $role = AdminRole::findOrFail($id);
        $checked = $role->permissionKeys();
        return view('backend.admin_role.form', compact('role', 'checked'));
    }

    public function update(Request $request, $id)
    {
        $role = AdminRole::findOrFail($id);
        $data = $this->validated($request, $role->id);

        // กันผู้บริหารถอดสิทธิ์ super ของ role ตัวเองจนไม่มีใครจัดการสิทธิ์ได้
        if ($role->is_super && !$data['is_super'] && AdminRole::where('is_super', true)->count() <= 1) {
            return back()->withInput()->with('error', 'ต้องมีสิทธิ์ระดับผู้บริหารอย่างน้อย 1 รายการ');
        }

        DB::transaction(function () use ($role, $data, $request) {
            $role->update($data);
            $role->syncPermissions((array) $request->input('permissions', []));
        });
        AdminPermission::flush();

        return redirect()->route('admin_roles')->with('success', 'บันทึกสิทธิ์ "' . $role->name . '" เรียบร้อย');
    }

    /** กำหนด role ให้แอดมิน */
    public function assign(Request $request)
    {
        $request->validate([
            'member_id' => 'required|integer|exists:member,id',
            'admin_role_id' => 'nullable|integer|exists:admin_roles,id',
        ]);

        $member = Member::findOrFail($request->member_id);
        $newRoleId = $request->admin_role_id ?: null;

        // กันถอดสิทธิ์ผู้บริหารคนสุดท้าย (รวมถึงตัวเอง)
        $currentRole = $member->admin_role_id ? AdminRole::find($member->admin_role_id) : null;
        $newRole = $newRoleId ? AdminRole::find($newRoleId) : null;
        if (optional($currentRole)->is_super && !optional($newRole)->is_super) {
            $superCount = Member::whereIn('admin_role_id', AdminRole::where('is_super', true)->pluck('id'))->count();
            if ($superCount <= 1) {
                return back()->with('error', 'ไม่สามารถเปลี่ยนได้ ต้องมีผู้ใช้ระดับผู้บริหารอย่างน้อย 1 คน');
            }
        }

        $member->admin_role_id = $newRoleId;
        $member->save();
        AdminPermission::flush();

        return back()->with('success', 'กำหนดสิทธิ์ให้ ' . $member->username . ' เป็น "' . (optional($newRole)->name ?? 'ไม่มีสิทธิ์') . '" เรียบร้อย');
    }

    protected function validated(Request $request, $ignoreId = null): array
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:admin_roles,name' . ($ignoreId ? ',' . $ignoreId : ''),
            'description' => 'nullable|string|max:500',
            'permissions' => 'array',
            'permissions.*' => 'string',
        ], [
            'name.required' => 'กรุณากรอกชื่อตำแหน่ง',
            'name.unique' => 'ชื่อตำแหน่งนี้มีอยู่แล้ว',
        ]);

        return [
            'name' => trim($request->name),
            'description' => $request->description,
            'is_super' => $request->boolean('is_super'),
        ];
    }
}
