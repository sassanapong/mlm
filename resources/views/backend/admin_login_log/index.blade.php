@extends('layouts.backend.app_new')

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">ระบบสมาชิก</a></li>
        <li class="breadcrumb-item active" aria-current="page">ประวัติการเข้าใช้งาน</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-6 mt-5">
    <form method="get" class="intro-y col-span-12 flex flex-wrap items-end gap-2">
        <div>
            <label class="form-label">Username</label>
            <input type="text" name="username" value="{{ request('username') }}" class="form-control w-48 box" placeholder="ค้นหา...">
        </div>
        <div>
            <label class="form-label">ผลการเข้าระบบ</label>
            <select name="status" class="form-select w-36 box">
                <option value="">ทั้งหมด</option>
                <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>สำเร็จ</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>ไม่สำเร็จ</option>
            </select>
        </div>
        <div>
            <label class="form-label">ตั้งแต่วันที่</label>
            <input type="date" name="date_start" value="{{ request('date_start') }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ถึงวันที่</label>
            <input type="date" name="date_end" value="{{ request('date_end') }}" class="form-control box">
        </div>
        <button type="submit" class="btn btn-primary">ค้นหา</button>
        <a href="{{ route('admin_login_logs') }}" class="btn btn-outline-secondary">ล้าง</a>
    </form>

    <div class="intro-y col-span-12 overflow-auto">
        <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">วันที่ / เวลา</th>
                    <th class="whitespace-nowrap">Username</th>
                    <th class="whitespace-nowrap">ผล</th>
                    <th class="whitespace-nowrap">IP</th>
                    <th class="whitespace-nowrap">อุปกรณ์ / เบราว์เซอร์</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="intro-x">
                        <td class="whitespace-nowrap">{{ optional($log->created_at)->format('d/m/Y H:i:s') }}</td>
                        <td class="font-medium">{{ $log->username }}</td>
                        <td>
                            @if ($log->success)
                                <span class="text-success">สำเร็จ</span>
                            @else
                                <span class="text-danger">รหัสผ่านผิด / ไม่พบผู้ใช้</span>
                            @endif
                        </td>
                        <td>{{ $log->ip }}</td>
                        <td class="text-xs text-slate-500" style="max-width: 360px">{{ $log->user_agent }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-500">ไม่พบข้อมูล</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="intro-y col-span-12">
        {{ $logs->links() }}
    </div>
</div>
@endsection
