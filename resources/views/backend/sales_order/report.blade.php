@extends('layouts.backend.app_new')

@section('css')
@include('backend.sales_order._style')
<style>
    .sum-num { font-size: 22px; font-weight: 700; }
    .sum-lbl { font-size: 12px; color: #64748b; }
</style>
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('sales_orders') }}">ใบสั่งขาย (SO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">รายงานการขายส่ง</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">
    <form method="get" class="col-span-12 flex flex-wrap items-end gap-2">
        <div>
            <label class="form-label">วันที่สั่ง ตั้งแต่</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ถึง</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">สถานะ</label>
            <select name="status" class="form-select box">
                <option value="">ทั้งหมด</option>
                @foreach (\App\Services\SalesOrderService::REPORT_STATUSES as $st)
                    <option value="{{ $st }}" {{ ($filters["status"] ?? "") === $st ? "selected" : "" }}>{{ \App\Services\SalesOrderService::label($st) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">ลูกค้า</label>
            <input type="text" name="customer" value="{{ $filters['customer'] }}" class="form-control w-56 box" placeholder="ทั้งหมด">
        </div>
        <button class="btn btn-primary">แสดงรายงาน</button>
        <a href="{{ route('sales_orders_report') }}" class="btn btn-outline-secondary">ล้าง</a>
        <a href="{{ route('sales_orders_report_excel', request()->query()) }}" class="btn btn-success text-white">Export Excel</a>
    </form>

    <div class="col-span-12 text-slate-500 text-sm -mt-2">ช่วงวันที่ {{ date('d/m/Y', strtotime($filters['date_from'])) }} - {{ date('d/m/Y', strtotime($filters['date_to'])) }}</div>

    <div class="col-span-6 md:col-span-3 so-card"><div class="sum-num">{{ number_format($report['cards']['count']) }}</div><div class="sum-lbl">จำนวนใบสั่งขาย</div></div>
    <div class="col-span-6 md:col-span-3 so-card"><div class="sum-num text-primary">{{ number_format($report['cards']['sales'], 2) }}</div><div class="sum-lbl">ยอดขายรวม</div></div>
    <div class="col-span-6 md:col-span-3 so-card"><div class="sum-num text-success">{{ number_format($report['cards']['delivered_value'], 2) }}</div><div class="sum-lbl">มูลค่าส่งแล้ว</div></div>
    <div class="col-span-6 md:col-span-3 so-card">
        <div class="sum-num text-warning">{{ number_format($report['cards']['outstanding_value'], 2) }}</div>
        <div class="sum-lbl">มูลค่าค้างส่ง · รออนุมัติ {{ number_format($report['cards']['pending_count']) }} ใบ</div>
    </div>

    <div class="col-span-12 lg:col-span-5 so-card overflow-auto">
        <h3>สรุปตามลูกค้า</h3>
        <table class="so-table">
            <thead><tr><th>ลูกค้า</th><th class="num">จำนวนใบ</th><th class="num">ยอดขาย</th><th class="num">ส่งแล้ว</th><th class="num">ค้างส่ง</th></tr></thead>
            <tbody>
                @forelse ($report['by_customer'] as $c)
                    <tr><td>{{ $c['customer_name'] }}</td><td class="num">{{ number_format($c['count']) }}</td><td class="num">{{ number_format($c['sales'], 2) }}</td><td class="num">{{ number_format($c['delivered_value'], 2) }}</td><td class="num">{{ number_format($c['outstanding_value'], 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-500">ไม่มีข้อมูล</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="col-span-12 lg:col-span-7 so-card overflow-auto">
        <h3>สรุปตามสินค้า (SKU)</h3>
        <table class="so-table">
            <thead><tr><th>รหัส</th><th>สินค้า</th><th class="num">สั่ง</th><th class="num">ส่งแล้ว</th><th class="num">ค้างส่ง</th><th class="num">ยอดขาย</th></tr></thead>
            <tbody>
                @forelse ($report['by_sku'] as $s)
                    <tr>
                        <td>{{ $s['sku_code'] ?: '-' }}</td>
                        <td>{{ $s['name'] }}</td>
                        <td class="num">{{ number_format($s['qty']) }} {{ $s['unit_name'] }}</td>
                        <td class="num">{{ number_format($s['delivered_qty']) }}</td>
                        <td class="num {{ $s['outstanding_qty'] > 0 ? 'text-warning' : '' }}">{{ number_format($s['outstanding_qty']) }}</td>
                        <td class="num">{{ number_format($s['sales'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-500">ไม่มีข้อมูล</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="col-span-12 so-card overflow-auto">
        <h3>ใบสั่งขายค้างส่ง</h3>
        <table class="so-table">
            <thead><tr><th>เลขที่ SO</th><th>วันที่สั่ง</th><th>กำหนดส่ง</th><th>ลูกค้า</th><th class="num">ยอดรวม</th><th class="num">มูลค่าค้างส่ง</th></tr></thead>
            <tbody>
                @forelse ($report['outstanding'] as $o)
                    @php $late = $o['delivery_date'] && $o['delivery_date'] < now()->toDateString(); @endphp
                    <tr>
                        <td>{{ $o['so_no'] }}</td>
                        <td>{{ date('d/m/Y', strtotime($o['order_date'])) }}</td>
                        <td class="{{ $late ? 'text-danger font-medium' : '' }}">{{ $o['delivery_date'] ? date('d/m/Y', strtotime($o['delivery_date'])) : '-' }}{{ $late ? ' (เลยกำหนด)' : '' }}</td>
                        <td>{{ $o['customer_name'] }}</td>
                        <td class="num">{{ number_format($o['total'], 2) }}</td>
                        <td class="num">{{ number_format($o['outstanding_value'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-500">ไม่มีใบค้างส่ง</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
