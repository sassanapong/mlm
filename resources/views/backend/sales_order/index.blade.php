@extends('layouts.backend.app_new')
@php $SO = \App\Services\SalesOrderService::class; @endphp

@section('css')
@include('backend.sales_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">ขายส่ง</a></li>
        <li class="breadcrumb-item active" aria-current="page">ใบสั่งขาย (SO)</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">
    <div class="col-span-12 flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-medium mr-auto">ใบสั่งขาย (SO)</h2>
        @adminCan('so.report')
            <a href="{{ route('sales_orders_report') }}" class="btn btn-outline-secondary">รายงานการขายส่ง</a>
        @endadminCan
        @adminCan('so.create')
            <a href="{{ route('sales_orders_create') }}" class="btn btn-primary">+ สร้างใบสั่งขาย</a>
        @endadminCan
    </div>

    <div class="col-span-12 so-tabs">
        @php $all = array_sum($counts->all()); @endphp
        <a href="{{ route('sales_orders', request()->except(['status', 'page'])) }}" class="{{ request('status') ? '' : 'active' }}">ทั้งหมด ({{ $all }})</a>
        @foreach ($SO::STATUSES as $key => [$label])
            <a href="{{ route('sales_orders', ['status' => $key] + request()->except(['status', 'page'])) }}" class="{{ request('status') === $key ? 'active' : '' }}">
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <form method="get" class="col-span-12 flex flex-wrap items-end gap-2">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <div>
            <label class="form-label">ค้นหา</label>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control w-56 box" placeholder="เลขที่ SO / ลูกค้า">
        </div>
        <div>
            <label class="form-label">วันที่สั่งขาย ตั้งแต่</label>
            <input type="date" name="date_start" value="{{ request('date_start') }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ถึง</label>
            <input type="date" name="date_end" value="{{ request('date_end') }}" class="form-control box">
        </div>
        <button class="btn btn-primary">ค้นหา</button>
        <a href="{{ route('sales_orders') }}" class="btn btn-outline-secondary">ล้าง</a>
    </form>

    <div class="col-span-12 so-card overflow-auto">
        <table class="so-table">
            <thead>
                <tr>
                    <th>เลขที่ SO</th>
                    <th>วันที่สั่ง</th>
                    <th>กำหนดส่ง</th>
                    <th>ลูกค้า</th>
                    <th class="num">ยอดรวม (บาท)</th>
                    <th>สถานะ</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sos as $s)
                    <tr>
                        <td class="font-medium"><a href="{{ route('sales_orders_show', $s->id) }}" class="text-primary">{{ $s->so_no }}</a></td>
                        <td>{{ date('d/m/Y', strtotime($s->order_date)) }}</td>
                        <td>{{ $s->delivery_date ? date('d/m/Y', strtotime($s->delivery_date)) : '-' }}</td>
                        <td>{{ $s->customer_name }}</td>
                        <td class="num">{{ number_format($s->total, 2) }}</td>
                        <td><span class="so-badge {{ $s->status }}">{{ $SO::label($s->status) }}</span></td>
                        <td class="num">
                            <a href="{{ route('sales_orders_show', $s->id) }}" class="btn btn-sm btn-outline-secondary">ดู</a>
                            <a href="{{ route('sales_orders_pdf', $s->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-slate-500" style="padding:24px">ยังไม่มีใบสั่งขาย</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $sos->links() }}</div>
    </div>
</div>
@endsection

@section('script')
@include('backend.admin_role._flash')
@endsection
