@extends('layouts.backend.app_new')
@php $PO = \App\Services\PurchaseOrderService::class; @endphp

@section('css')
@include('backend.purchase_order._style')
<style>
    .sum-num { font-size: 22px; font-weight: 700; }
    .sum-lbl { font-size: 12px; color: #64748b; }
</style>
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('purchase_orders') }}">ใบสั่งซื้อ (PO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">รายงานสรุปการสั่งซื้อ</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">
    <form method="get" class="col-span-12 flex flex-wrap items-end gap-2">
        <div>
            <label class="form-label">วันที่สั่งซื้อ ตั้งแต่</label>
            <input type="date" name="date_start" value="{{ $dateStart }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ถึง</label>
            <input type="date" name="date_end" value="{{ $dateEnd }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ผู้ขาย</label>
            <input type="text" name="supplier" value="{{ request('supplier') }}" class="form-control w-56 box" placeholder="ทั้งหมด">
        </div>
        <button class="btn btn-primary">แสดงรายงาน</button>
        <a href="{{ route('purchase_orders_report') }}" class="btn btn-outline-secondary">ล้าง</a>
    </form>

    <div class="col-span-12 text-slate-500 text-sm -mt-2">ไม่รวม PO ที่ยกเลิก · ช่วงวันที่ {{ date('d/m/Y', strtotime($dateStart)) }} - {{ date('d/m/Y', strtotime($dateEnd)) }}</div>

    <div class="col-span-6 md:col-span-3 po-card"><div class="sum-num">{{ number_format($summary['po_count']) }}</div><div class="sum-lbl">จำนวนใบสั่งซื้อ</div></div>
    <div class="col-span-6 md:col-span-3 po-card"><div class="sum-num text-primary">{{ number_format($summary['total'], 2) }}</div><div class="sum-lbl">มูลค่าสั่งซื้อรวม (รวม VAT)</div></div>
    <div class="col-span-6 md:col-span-3 po-card">
        <div class="sum-num text-success">{{ number_format($summary['received_amount'], 2) }}</div>
        <div class="sum-lbl">มูลค่ารับของแล้ว (ก่อน VAT) จาก {{ number_format($summary['ordered_amount'], 2) }}</div>
    </div>
    <div class="col-span-6 md:col-span-3 po-card">
        <div class="sum-num text-warning">{{ number_format($summary['outstanding_count']) }}</div>
        <div class="sum-lbl">PO ค้างรับของ · รออนุมัติ/ร่าง {{ number_format($summary['pending_approval']) }}</div>
    </div>

    <div class="col-span-12 lg:col-span-5 po-card overflow-auto">
        <h3>สรุปตามผู้ขาย</h3>
        <table class="po-table">
            <thead><tr><th>ผู้ขาย</th><th class="num">จำนวน PO</th><th class="num">มูลค่า (บาท)</th></tr></thead>
            <tbody>
                @forelse ($bySupplier as $s)
                    <tr><td>{{ $s->supplier_name }}</td><td class="num">{{ number_format($s->po_count) }}</td><td class="num">{{ number_format($s->total, 2) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center text-slate-500">ไม่มีข้อมูล</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="col-span-12 lg:col-span-7 po-card overflow-auto">
        <h3>สรุปตามสินค้า (SKU)</h3>
        <table class="po-table">
            <thead><tr><th>รหัส</th><th>รายการ</th><th class="num">สั่ง</th><th class="num">รับแล้ว</th><th class="num">ราคาเฉลี่ย</th><th class="num">มูลค่า (ก่อน VAT)</th></tr></thead>
            <tbody>
                @forelse ($bySku as $s)
                    <tr>
                        <td>{{ $s->sku_code ?: '-' }}</td>
                        <td>{{ $s->name }}</td>
                        <td class="num">{{ number_format($s->qty) }} {{ $s->unit_name }}</td>
                        <td class="num {{ $s->received_qty < $s->qty ? 'text-warning' : 'text-success' }}">{{ number_format($s->received_qty) }}</td>
                        <td class="num">{{ number_format($s->avg_price, 2) }}</td>
                        <td class="num">{{ number_format($s->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-500">ไม่มีข้อมูล</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="col-span-12 po-card overflow-auto">
        <h3>PO ค้างรับของ (ทุกช่วงวันที่)</h3>
        <table class="po-table">
            <thead><tr><th>เลขที่ PO</th><th>ผู้ขาย</th><th>วันที่สั่ง</th><th>กำหนดรับ</th><th class="num">รับแล้ว / สั่ง</th><th class="num">มูลค่า</th><th>สถานะ</th></tr></thead>
            <tbody>
                @forelse ($outstanding as $o)
                    @php $late = $o->expected_date && $o->expected_date < now()->toDateString(); @endphp
                    <tr>
                        <td><a href="{{ route('purchase_orders_show', $o->id) }}" class="text-primary font-medium">{{ $o->po_no }}</a></td>
                        <td>{{ $o->supplier_name }}</td>
                        <td>{{ date('d/m/Y', strtotime($o->order_date)) }}</td>
                        <td class="{{ $late ? 'text-danger font-medium' : '' }}">{{ $o->expected_date ? date('d/m/Y', strtotime($o->expected_date)) : '-' }}{{ $late ? ' (เลยกำหนด)' : '' }}</td>
                        <td class="num">{{ number_format($o->received_qty) }} / {{ number_format($o->qty) }}</td>
                        <td class="num">{{ number_format($o->total, 2) }}</td>
                        <td><span class="po-badge {{ $o->status }}">{{ $PO::label($o->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-500">ไม่มี PO ค้างรับ</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
