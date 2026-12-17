@extends('layouts.backend.app_new')

@section('css')
<style>
    .sum-card { background: #fff; border-radius: 10px; padding: 14px 16px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
    .sum-card__num { font-size: 24px; font-weight: 700; }
    .sum-card__label { font-size: 12px; color: #64748b; }
    .st-badge { display: inline-block; font-size: 11px; border-radius: 999px; padding: 2px 10px; white-space: nowrap; }
    .st-badge.ok { background: #dcfce7; color: #166534; }
    .st-badge.low { background: #fef9c3; color: #854d0e; }
    .st-badge.out { background: #fee2e2; color: #991b1b; }
    .used-in { font-size: 11px; color: #64748b; }
</style>
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">คลังสินค้า</a></li>
        <li class="breadcrumb-item active" aria-current="page">สรุปสต็อกสินค้า</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">
    <div class="col-span-6 md:col-span-3 sum-card">
        <div class="sum-card__num">{{ number_format($totals['sku']) }}</div>
        <div class="sum-card__label">SKU ทั้งหมด</div>
    </div>
    <div class="col-span-6 md:col-span-3 sum-card">
        <div class="sum-card__num text-warning">{{ number_format($totals['low']) }}</div>
        <div class="sum-card__label">ใกล้หมด</div>
    </div>
    <div class="col-span-6 md:col-span-3 sum-card">
        <div class="sum-card__num text-danger">{{ number_format($totals['out']) }}</div>
        <div class="sum-card__label">หมด / ไม่พอส่ง</div>
    </div>
    <div class="col-span-6 md:col-span-3 sum-card">
        <div class="sum-card__num text-primary">{{ number_format($totals['sold']) }}</div>
        <div class="sum-card__label">ตัดขาย {{ date('d/m/Y', strtotime($dateStart)) }} - {{ date('d/m/Y', strtotime($dateEnd)) }}</div>
    </div>

    <form method="get" class="col-span-12 flex flex-wrap items-end gap-2">
        <div>
            <label class="form-label">ค้นหา</label>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control w-56 box" placeholder="รหัส SKU / ชื่อ / Barcode">
        </div>
        <div>
            <label class="form-label">สถานะ</label>
            <select name="state" class="form-select w-36 box">
                <option value="">ทั้งหมด</option>
                <option value="ok" {{ request('state') === 'ok' ? 'selected' : '' }}>ปกติ</option>
                <option value="low" {{ request('state') === 'low' ? 'selected' : '' }}>ใกล้หมด</option>
                <option value="out" {{ request('state') === 'out' ? 'selected' : '' }}>หมด</option>
            </select>
        </div>
        <div>
            <label class="form-label">ยอดตัดขาย ตั้งแต่</label>
            <input type="date" name="date_start" value="{{ $dateStart }}" class="form-control box">
        </div>
        <div>
            <label class="form-label">ถึง</label>
            <input type="date" name="date_end" value="{{ $dateEnd }}" class="form-control box">
        </div>
        <button type="submit" class="btn btn-primary">ค้นหา</button>
        <a href="{{ route('stock_summary') }}" class="btn btn-outline-secondary">ล้าง</a>
        <a href="{{ route('receive') }}" class="btn btn-success ml-auto">+ รับเข้าสินค้า</a>
    </form>

    <div class="col-span-12 overflow-auto">
        <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">รหัส SKU</th>
                    <th class="whitespace-nowrap">ชื่อสินค้าย่อย</th>
                    <th class="whitespace-nowrap">Barcode</th>
                    <th class="text-right whitespace-nowrap">คงเหลือจริง</th>
                    <th class="text-right whitespace-nowrap">ยอดสั่ง (จองไว้)</th>
                    <th class="text-right whitespace-nowrap">คงเหลือหักยอดจอง</th>
                    <th class="text-right whitespace-nowrap">Min Stock</th>
                    <th class="text-center whitespace-nowrap">สถานะ</th>
                    <th class="text-right whitespace-nowrap">ตัดขายในช่วง</th>
                    <th class="whitespace-nowrap">ใช้ในสินค้า (จำนวนต่อชุด)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr class="intro-x">
                        <td class="font-medium whitespace-nowrap">{{ $r->sku_code ?: '-' }}</td>
                        <td>{{ $r->name }}</td>
                        <td class="text-slate-500">{{ $r->barcode ?: '-' }}</td>
                        <td class="text-right font-medium {{ $r->on_hand < 0 ? 'text-danger' : '' }}">{{ number_format($r->on_hand) }} {{ $r->unit_name }}</td>
                        <td class="text-right">
                            {{ number_format($r->reserved['total']) }}
                            @if ($r->reserved['total'])
                                <div class="used-in whitespace-nowrap">หน้าบ้าน {{ number_format($r->reserved['order']) }} · SO {{ number_format($r->reserved['so']) }}</div>
                            @endif
                        </td>
                        <td class="text-right {{ $r->on_hand - $r->reserved['total'] < 0 ? 'text-danger' : '' }}">{{ number_format($r->on_hand - $r->reserved['total']) }}
                            @if ($r->on_hand - $r->reserved['total'] < 0)
                                <div class="text-xs whitespace-nowrap">ต้องเติมอีก {{ number_format($r->reserved['total'] - $r->on_hand) }}</div>
                            @endif
                        </td>
                        <td class="text-right">{{ number_format($r->alert_qty) }}</td>
                        <td class="text-center">
                            <span class="st-badge {{ $r->state }}">{{ ['ok' => 'ปกติ', 'low' => 'ใกล้หมด', 'out' => 'หมด'][$r->state] }}</span>
                        </td>
                        <td class="text-right">{{ number_format($r->sold) }}</td>
                        <td class="used-in">
                            @forelse ($r->used_in as $u)
                                <div>{{ $u->product_name }} × {{ $u->matreials_count }}@if (!$u->stock_auto_deduct) <span class="text-slate-400">(ไม่ตัดอัตโนมัติ)</span>@endif</div>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-slate-500">ยังไม่มี SKU — เพิ่มได้ที่หน้า จัดการสินค้า &gt; แก้ไขสินค้า &gt; จัดการ Stock สินค้า</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
