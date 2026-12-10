@extends('layouts.backend.app_new')
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">กระเป๋าเงิน</a></li>
        <li class="breadcrumb-item"><a href="{{ route('ewallet_import') }}">นำเข้า eWallet</a></li>
        <li class="breadcrumb-item active" aria-current="page">รายการ #{{ $batch->id }}</li>
    </ol>
</nav>
@endsection
@section('content')
@php
    $statusText = ['draft' => 'รอยืนยัน (ยังไม่จ่ายเงิน)', 'processing' => 'กำลังจ่าย', 'completed' => 'จ่ายครบแล้ว', 'partial' => 'จ่ายบางส่วน มีรายการล้มเหลว', 'cancelled' => 'ยกเลิก'];
    $okCount = $items->where('check_status', 'ok')->count();
    $okAmount = $items->where('check_status', 'ok')->sum('amount');
    $okTax = $items->where('check_status', 'ok')->sum('tax_amount');
    $okNet = $items->where('check_status', 'ok')->sum('net_amount');
    $rawSum = $items->sum(function ($i) { return (float) str_replace(',', '', $i->raw_amount); });
@endphp
<h2 class="text-lg font-medium mr-auto mt-2">นำเข้า eWallet #{{ $batch->id }} — {{ $statusText[$batch->status] ?? $batch->status }}</h2>

@if (session('error'))
    <div class="alert alert-danger show mt-4" role="alert">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div class="alert alert-success show mt-4" role="alert">{{ session('success') }}</div>
@endif

<div class="intro-y box p-5 mt-5">
    <div class="grid grid-cols-12 gap-4 text-sm">
        <div class="col-span-12 md:col-span-4">ไฟล์: <b>{{ $batch->file_name }}</b>
            <a href="{{ route('ewallet_import_download', $batch->id) }}" class="text-primary ml-1">[ดาวน์โหลด]</a></div>
        <div class="col-span-12 md:col-span-4">อัปโหลดโดย: {{ $batch->created_by_name }} · {{ $batch->created_at }}</div>
        <div class="col-span-12 md:col-span-4">ยืนยันโดย: {{ $batch->confirmed_by_name ?: '-' }} {{ $batch->confirmed_at }}</div>
        <div class="col-span-6 md:col-span-3">แถวทั้งหมด: <b>{{ number_format($batch->total_rows) }}</b></div>
        <div class="col-span-6 md:col-span-3">ผ่านการตรวจ: <b class="text-success">{{ number_format($okCount) }}</b></div>
        <div class="col-span-6 md:col-span-3">ผิด (ห้ามยืนยัน): <b class="{{ $batch->error_rows ? 'text-danger' : '' }}">{{ number_format($batch->error_rows) }}</b></div>
        <div class="col-span-6 md:col-span-3">เตือน (ชื่อไม่ตรง/เติมศูนย์): <b class="{{ $batch->warning_rows ? 'text-warning' : '' }}">{{ number_format($batch->warning_rows) }}</b></div>
        <div class="col-span-12">
            <table class="table table-bordered w-auto">
                <tbody>
                    <tr><td>ยอดในไฟล์ (ก่อนหักภาษี)</td><td class="text-right">{{ number_format($okAmount, 2) }} บาท</td></tr>
                    <tr><td>หักภาษี {{ \App\Services\EwalletImportService::TAX_PERCENT }}%</td><td class="text-right text-danger">- {{ number_format($okTax, 2) }} บาท</td></tr>
                    <tr class="bg-slate-100"><td><b>ยอดสุทธิที่เข้า eWallet</b></td><td class="text-right"><b>{{ number_format($okNet, 2) }} บาท</b></td></tr>
                </tbody>
            </table>
            <div class="text-xs text-slate-500">ยอดรวมในไฟล์ก่อนปัดเศษ {{ number_format($rawSum, 4) }} บาท · แต่ละแถวปัดเป็น 2 ตำแหน่ง ภาษีคิดต่อแถว (ปัดครึ่งขึ้น) · นับเฉพาะแถวที่ผ่านการตรวจ</div>
        </div>
        @if ($batch->status != 'draft' && $batch->status != 'cancelled')
            <div class="col-span-12 md:col-span-6 text-base">จ่ายแล้ว: <b class="text-success">{{ number_format($batch->paid_rows) }}</b> รายการ
                / ยอดสุทธิ {{ number_format($batch->paid_amount, 2) }} บาท · ล้มเหลว: <b>{{ number_format($batch->failed_rows) }}</b></div>
        @endif
    </div>

    <div class="mt-5 flex flex-wrap gap-2">
        @if ($batch->status == 'draft')
            @if ($batch->error_rows == 0)
                <form action="{{ route('ewallet_import_confirm', $batch->id) }}" method="POST"
                    onsubmit="this.querySelector('button').disabled=true; return confirm('ยืนยันจ่ายเข้า eWallet {{ number_format($okCount) }} รายการ\nยอดในไฟล์ {{ number_format($okAmount, 2) }} หักภาษี {{ number_format($okTax, 2) }}\nยอดสุทธิเข้า eWallet {{ number_format($okNet, 2) }} บาท ?\nเมื่อยืนยันแล้วย้อนกลับไม่ได้');">
                    @csrf
                    <button type="submit" class="btn btn-success">ยืนยัน จ่ายเข้า eWallet</button>
                </form>
            @else
                <div class="text-danger self-center">มีแถวที่ผิด {{ $batch->error_rows }} แถว กรุณาแก้ไฟล์แล้วอัปโหลดใหม่ (กดยกเลิกรายการนี้ก่อน)</div>
            @endif
            <form action="{{ route('ewallet_import_cancel', $batch->id) }}" method="POST" onsubmit="return confirm('ยกเลิกรายการนำเข้านี้ ?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger">ยกเลิก</button>
            </form>
        @elseif ($batch->status == 'partial')
            <form action="{{ route('ewallet_import_retry', $batch->id) }}" method="POST" onsubmit="return confirm('จ่ายเฉพาะรายการที่ค้าง/ล้มเหลวอีกครั้ง ?');">
                @csrf
                <button type="submit" class="btn btn-warning">จ่ายรายการที่ค้างอีกครั้ง</button>
            </form>
        @endif
        <a href="{{ route('ewallet_import_report', $batch->id) }}" class="btn btn-outline-success">ดาวน์โหลดรายงานสรุป (Excel)</a>
        <a href="{{ route('ewallet_import') }}" class="btn btn-outline-secondary">กลับ</a>
    </div>
</div>

<div class="intro-y box p-5 mt-5">
    <div class="flex items-center mb-3">
        <div class="font-medium text-base mr-auto">ตารางตรวจข้อมูล</div>
        <select id="filter" class="form-select w-auto">
            <option value="">ทั้งหมด</option>
            <option value="error">เฉพาะแถวที่ผิด</option>
            <option value="warn">เฉพาะแถวที่เตือน</option>
            <option value="failed">เฉพาะจ่ายล้มเหลว</option>
        </select>
    </div>
    <div class="overflow-x-auto">
        <table class="table table-bordered table-sm" id="items">
            <thead>
                <tr class="bg-slate-100">
                    <th>แถว</th><th>รหัสสมาชิก</th><th>ชื่อในไฟล์</th><th>ชื่อในระบบ</th>
                    <th class="text-right">ยอดในไฟล์</th><th class="text-right">ภาษี</th><th class="text-right">สุทธิ</th><th>รายละเอียด</th><th>ผลตรวจ</th>
                    @if ($batch->status != 'draft' && $batch->status != 'cancelled')
                        <th>ผลจ่าย</th><th>เลขรายการ</th><th class="text-right">ยอดก่อน</th><th class="text-right">ยอดหลัง</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $i)
                    @php $warn = $i->check_status == 'ok' && $i->check_message; @endphp
                    <tr data-error="{{ $i->check_status == 'error' ? 1 : 0 }}" data-warn="{{ $warn ? 1 : 0 }}" data-failed="{{ $i->status == 'failed' ? 1 : 0 }}"
                        class="{{ $i->check_status == 'error' ? 'bg-red-50' : ($warn ? 'bg-yellow-50' : '') }}">
                        <td>{{ $i->row_no }}</td>
                        <td>{{ $i->user_name ?: $i->raw_user_name }}</td>
                        <td>{{ $i->file_member_name }}</td>
                        <td>{{ $i->customer_name }}</td>
                        <td class="text-right">{{ $i->amount !== null ? number_format($i->amount, 2) : $i->raw_amount }}</td>
                        <td class="text-right">{{ $i->tax_amount !== null ? number_format($i->tax_amount, 2) : '' }}</td>
                        <td class="text-right">{{ $i->net_amount !== null ? number_format($i->net_amount, 2) : '' }}</td>
                        <td>{{ $i->note }}</td>
                        <td>
                            @if ($i->check_status == 'error')<span class="text-danger">ผิด</span>
                            @elseif ($warn)<span class="text-warning">เตือน</span>
                            @else<span class="text-success">ผ่าน</span>@endif
                            @if ($i->check_message)<div class="text-xs">{{ $i->check_message }}</div>@endif
                        </td>
                        @if ($batch->status != 'draft' && $batch->status != 'cancelled')
                            <td>
                                @if ($i->status == 'success')<span class="text-success">สำเร็จ</span>
                                @elseif ($i->status == 'failed')<span class="text-danger">ล้มเหลว</span><div class="text-xs">{{ $i->error }}</div>
                                @elseif ($i->check_status == 'ok')รอจ่าย
                                @else-@endif
                            </td>
                            <td>{{ $i->transaction_code }}</td>
                            <td class="text-right">{{ $i->old_balance !== null ? number_format($i->old_balance, 2) : '' }}</td>
                            <td class="text-right">{{ $i->new_balance !== null ? number_format($i->new_balance, 2) : '' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
@section('script')
<script>
    document.getElementById('filter').addEventListener('change', function () {
        var f = this.value;
        document.querySelectorAll('#items tbody tr').forEach(function (tr) {
            tr.style.display = (!f || tr.dataset[f] === '1') ? '' : 'none';
        });
    });
</script>
@endsection
