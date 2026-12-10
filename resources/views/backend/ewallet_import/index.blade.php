@extends('layouts.backend.app_new')
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">กระเป๋าเงิน</a></li>
        <li class="breadcrumb-item active" aria-current="page">นำเข้า eWallet</li>
    </ol>
</nav>
@endsection
@section('content')
@php
    $statusText = ['draft' => 'รอยืนยัน', 'processing' => 'กำลังจ่าย', 'completed' => 'จ่ายครบแล้ว', 'partial' => 'จ่ายบางส่วน', 'cancelled' => 'ยกเลิก'];
    $statusClass = ['draft' => 'bg-warning text-white', 'processing' => 'bg-primary text-white', 'completed' => 'bg-success text-white', 'partial' => 'bg-danger text-white', 'cancelled' => 'bg-slate-300 text-slate-700'];
@endphp
<h2 class="text-lg font-medium mr-auto mt-2">นำเข้า eWallet จากเอกเซล</h2>

@if (session('error'))
    <div class="alert alert-danger show mt-4" role="alert">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div class="alert alert-success show mt-4" role="alert">{{ session('success') }}</div>
@endif

<div class="intro-y box p-5 mt-5">
    <div class="font-medium text-base mb-3">1. อัปโหลดไฟล์</div>
    <form action="{{ route('ewallet_import_upload') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
        @csrf
        <input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control w-auto" required>
        <button type="submit" class="btn btn-primary">อัปโหลดและตรวจข้อมูล</button>
        <a href="{{ route('ewallet_import_template') }}" class="btn btn-outline-secondary">ดาวน์โหลดไฟล์ตัวอย่าง</a>
    </form>
    <ul class="text-slate-500 text-xs mt-3 list-disc ml-5">
        <li>คอลัมน์ที่ต้องมี: <b>รหัสสมาชิก</b>, <b>ยอด…</b> (เช่น ยอดดั๊มป์เข้าE-Wallet), <b>รายละเอียด</b> (ใช้เป็นหมายเหตุของรายการ) ส่วน <b>ชื่อ-นามสกุล</b> ใช้เทียบเตือนถ้าไม่ตรง</li>
        <li>ยอดในไฟล์คือยอดก่อนหักภาษี ระบบหักภาษี 3% ต่อแถว แล้วจ่ายยอดสุทธิเข้า eWallet เป็นโบนัส (type 1) · ยอดปัดเป็น 2 ตำแหน่ง · ดาวน์โหลดรายงานสรุปยอดได้ในหน้ารายละเอียด</li>
        <li>อัปโหลดแล้วยังไม่จ่ายเงิน ต้องตรวจตารางและกดยืนยันก่อน · ไฟล์เดิมนำเข้าซ้ำไม่ได้ · สมาชิกที่เคยได้ยอดตามรายละเอียดเดียวกันแล้วจะถูกกันไม่ให้จ่ายซ้ำ</li>
    </ul>
</div>

<div class="intro-y box p-5 mt-5">
    <div class="font-medium text-base mb-3">ประวัติการนำเข้า</div>
    <div class="overflow-x-auto">
        <table class="table table-bordered table-hover">
            <thead>
                <tr class="bg-slate-100">
                    <th>#</th><th>วันที่อัปโหลด</th><th>ไฟล์</th><th>ผู้อัปโหลด</th>
                    <th class="text-right">รายการ</th><th class="text-right">ยอดไฟล์</th><th class="text-right">ภาษี</th><th class="text-right">สุทธิ</th><th>สถานะ</th><th>ผู้ยืนยัน</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $b)
                    <tr>
                        <td>{{ $b->id }}</td>
                        <td>{{ $b->created_at }}</td>
                        <td>{{ $b->file_name }}</td>
                        <td>{{ $b->created_by_name }}</td>
                        <td class="text-right">{{ number_format($b->total_rows) }}@if ($b->status != 'draft' && $b->status != 'cancelled') <span class="text-xs text-slate-500">(จ่าย {{ number_format($b->paid_rows) }})</span>@endif</td>
                        <td class="text-right">{{ number_format($b->total_amount, 2) }}</td>
                        <td class="text-right">{{ number_format($b->total_tax, 2) }}</td>
                        <td class="text-right">{{ number_format($b->total_net, 2) }}</td>
                        <td><span class="px-2 py-1 rounded text-xs {{ $statusClass[$b->status] ?? '' }}">{{ $statusText[$b->status] ?? $b->status }}</span></td>
                        <td>{{ $b->confirmed_by_name }}<div class="text-xs text-slate-500">{{ $b->confirmed_at }}</div></td>
                        <td class="whitespace-nowrap"><a href="{{ route('ewallet_import_show', $b->id) }}" class="btn btn-sm btn-outline-primary">ดูรายละเอียด</a> <a href="{{ route('ewallet_import_report', $b->id) }}" class="btn btn-sm btn-outline-success">รายงาน</a></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-slate-500">ยังไม่มีประวัติการนำเข้า</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $batches->links() }}</div>
</div>
@endsection
