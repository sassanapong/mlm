@extends('layouts.backend.app_new')
@php $PO = \App\Services\PurchaseOrderService::class; @endphp

@section('css')
@include('backend.purchase_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">จัดซื้อ</a></li>
        <li class="breadcrumb-item active" aria-current="page">ใบสั่งซื้อ (PO)</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">
    <div class="col-span-12 flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-medium mr-auto">ใบสั่งซื้อ (PO)</h2>
        @adminCan('po.report')
            <a href="{{ route('purchase_orders_report') }}" class="btn btn-outline-secondary">รายงานสรุปการสั่งซื้อ</a>
        @endadminCan
        @if (\App\Services\AdminPermission::isSuper())
            <a href="{{ route('purchase_orders_company') }}" class="btn btn-outline-secondary">ตั้งค่าหัวเอกสาร</a>
        @endif
        @adminCan('po.create')
            <a href="{{ route('purchase_orders_create') }}" class="btn btn-primary">+ สร้างใบสั่งซื้อ</a>
        @endadminCan
    </div>

    <div class="col-span-12 po-tabs">
        @php $all = array_sum($counts->all()); @endphp
        <a href="{{ route('purchase_orders', request()->except(['status', 'page'])) }}" class="{{ request('status') ? '' : 'active' }}">ทั้งหมด ({{ $all }})</a>
        @foreach ($PO::STATUSES as $key => [$label])
            <a href="{{ route('purchase_orders', ['status' => $key] + request()->except(['status', 'page'])) }}" class="{{ request('status') === $key ? 'active' : '' }}">
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <form method="get" class="col-span-12 flex flex-wrap items-end gap-2">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <div>
            <label class="form-label">ค้นหา</label>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control w-56 box" placeholder="เลขที่ PO / ผู้ขาย">
        </div>
        <div>
            <label class="form-label">วันที่สั่งซื้อ ตั้งแต่</label>
            <input type="date" name="date_start" value="{{ request('date_start') }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ถึง</label>
            <input type="date" name="date_end" value="{{ request('date_end') }}" class="form-control box">
        </div>
        <button class="btn btn-primary">ค้นหา</button>
        <a href="{{ route('purchase_orders') }}" class="btn btn-outline-secondary">ล้าง</a>
    </form>

    <div class="col-span-12 po-card overflow-auto">
        <table class="po-table">
            <thead>
                <tr>
                    <th>เลขที่ PO</th>
                    <th>วันที่สั่ง</th>
                    <th>กำหนดรับ</th>
                    <th>ผู้ขาย</th>
                    <th class="num">ยอดรวม (บาท)</th>
                    <th>สถานะ</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pos as $p)
                    <tr>
                        <td class="font-medium"><a href="{{ route('purchase_orders_show', $p->id) }}" class="text-primary">{{ $p->po_no }}</a></td>
                        <td>{{ date('d/m/Y', strtotime($p->order_date)) }}</td>
                        <td>{{ $p->expected_date ? date('d/m/Y', strtotime($p->expected_date)) : '-' }}</td>
                        <td>{{ $p->supplier_name }}</td>
                        <td class="num">{{ number_format($p->total, 2) }}</td>
                        <td><span class="po-badge {{ $p->status }}">{{ $PO::label($p->status) }}</span></td>
                        <td class="num">
                            <a href="{{ route('purchase_orders_show', $p->id) }}" class="btn btn-sm btn-outline-secondary">ดู</a>
                            <a href="{{ route('purchase_orders_pdf', $p->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-500" style="padding:24px">ยังไม่มีใบสั่งซื้อ</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $pos->links() }}</div>
    </div>
</div>
@endsection

@section('script')
@include('backend.admin_role._flash')
@endsection
