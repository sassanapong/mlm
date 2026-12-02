@extends('layouts.backend.app_new')

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin_roles') }}">กำหนดสิทธิ์ (Role)</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $role->exists ? 'แก้ไข: ' . $role->name : 'เพิ่มตำแหน่ง' }}</li>
    </ol>
</nav>
@endsection

@section('content')
@php
    $checked = old('permissions', $checked);
    $isSuper = (bool) old('is_super', $role->is_super);
@endphp

<form method="post" action="{{ $role->exists ? route('admin_roles_update', $role->id) : route('admin_roles_store') }}">
    @csrf
    <div class="grid grid-cols-12 gap-6 mt-5">

        <div class="intro-y col-span-12 lg:col-span-4">
            <div class="box p-5">
                <h2 class="font-medium text-base mb-4">ข้อมูลตำแหน่ง</h2>
                <div>
                    <label class="form-label">ชื่อตำแหน่ง <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $role->name) }}" maxlength="100" required>
                </div>
                <div class="mt-3">
                    <label class="form-label">หมายเหตุ</label>
                    <textarea name="description" class="form-control" rows="3" maxlength="500">{{ old('description', $role->description) }}</textarea>
                </div>
                <div class="form-check form-switch mt-4">
                    <input id="is_super" name="is_super" value="1" class="form-check-input" type="checkbox" {{ $isSuper ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_super">ผู้บริหาร — เข้าถึงได้ทุกเมนู</label>
                </div>
                <div class="text-slate-500 text-xs mt-2">
                    รวมถึงกำหนดสิทธิ์ (Role), แก้ไขรหัสผู้แนะนำ/อัพไลน์ และเมนูที่เพิ่มในอนาคต
                </div>

                <div class="flex mt-6">
                    <a href="{{ route('admin_roles') }}" class="btn btn-outline-secondary w-24 mr-2">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary w-24">บันทึก</button>
                </div>
            </div>
        </div>

        <div class="intro-y col-span-12 lg:col-span-8">
            <div class="box p-5" id="permission_box">
                <div class="flex items-center mb-4">
                    <h2 class="font-medium text-base mr-auto">สิทธิ์การเข้าถึงเมนู</h2>
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-2" onclick="toggleAll(true)">เลือกทั้งหมด</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAll(false)">ล้าง</button>
                </div>
                <div id="super_notice" class="alert alert-success-soft show mb-4 {{ $isSuper ? '' : 'hidden' }}">
                    ตำแหน่งผู้บริหารเข้าถึงได้ทุกเมนูอยู่แล้ว ไม่ต้องเลือกรายการด้านล่าง
                </div>

                <div class="grid grid-cols-12 gap-4">
                    @foreach (config('admin_permissions.groups') as $groupKey => $group)
                        <div class="col-span-12 md:col-span-6 border rounded-md p-4 perm-group">
                            <div class="form-check font-medium mb-2">
                                <input id="group_{{ $groupKey }}" class="form-check-input group-toggle" type="checkbox">
                                <label class="form-check-label" for="group_{{ $groupKey }}">{{ $group['label'] }}</label>
                            </div>
                            @foreach ($group['items'] as $key => $item)
                                <div class="form-check ml-5 mt-2">
                                    <input id="perm_{{ $loop->parent->index }}_{{ $loop->index }}" name="permissions[]" value="{{ $key }}"
                                        class="form-check-input perm-item" type="checkbox" {{ in_array($key, $checked) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="perm_{{ $loop->parent->index }}_{{ $loop->index }}">
                                        {{ $item['label'] }}
                                        @if ($key === 'cs.edit_upline')
                                            <span class="text-xs text-danger">(สิทธิ์พิเศษ)</span>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@section('script')
@include('backend.admin_role._flash')
<script>
    function syncGroup($group) {
        const $items = $group.find('.perm-item');
        const n = $items.filter(':checked').length;
        $group.find('.group-toggle').prop('checked', n === $items.length).prop('indeterminate', n > 0 && n < $items.length);
    }

    function toggleAll(state) {
        $('.perm-item').prop('checked', state);
        $('.perm-group').each(function () { syncGroup($(this)); });
    }

    function syncSuper() {
        const on = $('#is_super').is(':checked');
        $('#super_notice').toggleClass('hidden', !on);
        $('#permission_box .grid').css('opacity', on ? .45 : 1);
    }

    $(function () {
        $('.perm-group').each(function () { syncGroup($(this)); });
        $('.group-toggle').on('change', function () {
            const $g = $(this).closest('.perm-group');
            $g.find('.perm-item').prop('checked', this.checked);
            syncGroup($g);
        });
        $('.perm-item').on('change', function () { syncGroup($(this).closest('.perm-group')); });
        $('#is_super').on('change', syncSuper);
        syncSuper();
    });
</script>
@endsection
