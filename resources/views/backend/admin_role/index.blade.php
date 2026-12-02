@extends('layouts.backend.app_new')

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">ระบบสมาชิก</a></li>
        <li class="breadcrumb-item active" aria-current="page">กำหนดสิทธิ์ (Role)</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-6 mt-5">

    {{-- BEGIN ตำแหน่ง/สิทธิ์ --}}
    <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center">
        <h2 class="text-lg font-medium mr-auto">ตำแหน่งและสิทธิ์การเข้าถึงเมนู</h2>
        <a href="{{ route('admin_roles_create') }}" class="btn btn-primary shadow-md">
            <i data-lucide="plus" class="w-4 h-4 mr-2"></i> เพิ่มตำแหน่ง
        </a>
    </div>

    <div class="intro-y col-span-12 overflow-auto">
        <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">ลำดับ</th>
                    <th class="whitespace-nowrap">ตำแหน่ง</th>
                    <th class="whitespace-nowrap">สิทธิ์การเข้าถึงเมนู</th>
                    <th class="text-center whitespace-nowrap">จำนวนผู้ใช้</th>
                    <th class="text-center whitespace-nowrap">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($roles as $i => $role)
                    <tr class="intro-x">
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <div class="font-medium whitespace-nowrap">{{ $role->name }}</div>
                            @if ($role->is_super)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-success text-white">ผู้บริหาร (ทุกเมนู)</span>
                            @endif
                        </td>
                        <td>
                            <div class="text-slate-500 text-xs">{{ $role->description }}</div>
                            <div class="text-xs mt-1">
                                @if ($role->is_super)
                                    ทุกสิทธิ์
                                @else
                                    {{ $role->permission_rows_count }} / {{ $totalPermissions }} สิทธิ์
                                @endif
                            </div>
                        </td>
                        <td class="text-center">{{ $role->members_count }}</td>
                        <td class="table-report__action w-40">
                            <div class="flex justify-center items-center">
                                <a class="flex items-center text-primary" href="{{ route('admin_roles_edit', $role->id) }}">
                                    <i data-lucide="check-square" class="w-4 h-4 mr-1"></i> แก้ไขสิทธิ์
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-500">ยังไม่มีตำแหน่ง</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{-- END ตำแหน่ง/สิทธิ์ --}}

    {{-- BEGIN ผู้ใช้หลังบ้าน --}}
    <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-4">
        <h2 class="text-lg font-medium mr-auto">กำหนดตำแหน่งให้ผู้ใช้หลังบ้าน</h2>
        <a href="{{ route('member') }}" class="btn btn-outline-secondary shadow-md">
            <i data-lucide="user-plus" class="w-4 h-4 mr-2"></i> สร้างรหัสแอดมิน
        </a>
    </div>

    <div class="intro-y col-span-12 overflow-auto">
        <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">#</th>
                    <th class="whitespace-nowrap">Username</th>
                    <th class="whitespace-nowrap">ชื่อ</th>
                    <th class="whitespace-nowrap">สถานะ</th>
                    <th class="whitespace-nowrap">ตำแหน่ง (สิทธิ์)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $m)
                    <tr class="intro-x">
                        <td>{{ $m->id }}</td>
                        <td class="font-medium">{{ $m->username }}</td>
                        <td>{{ trim($m->name . ' ' . $m->last_name) }}</td>
                        <td>
                            @if ($m->status == 1)
                                <span class="text-success">เปิดใช้งาน</span>
                            @else
                                <span class="text-danger">ระงับ</span>
                            @endif
                        </td>
                        <td>
                            <form method="post" action="{{ route('admin_roles_assign') }}" class="flex items-center">
                                @csrf
                                <input type="hidden" name="member_id" value="{{ $m->id }}">
                                <select name="admin_role_id" class="form-select form-select-sm w-48 mr-2" onchange="this.form.submit()">
                                    <option value="" {{ $m->admin_role_id ? '' : 'selected' }}>— ไม่มีสิทธิ์ —</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" {{ $m->admin_role_id == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                @if (!$m->admin_role_id)
                                    <span class="text-xs text-warning">เข้าได้แค่หน้า Dashboard</span>
                                @endif
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{-- END ผู้ใช้หลังบ้าน --}}
</div>
@endsection

@section('script')
@include('backend.admin_role._flash')
@endsection
