@extends('layouts.backend.app_new')

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">รายงาน</a></li>
        <li class="breadcrumb-item active" aria-current="page"> รายงานสรุป PV</li>
    </ol>
</nav>
@endsection

@section('css')
<style>
    .pvs-cards { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:.75rem; }
    .pvs-card { background:#fff; border-radius:.75rem; padding:.9rem 1rem; }
    .pvs-card small { display:block; color:#64748b; }
    .pvs-card b { font-size:1.35rem; font-variant-numeric:tabular-nums; }
    .pvs-card.total { background:#14532d; color:#fff; } .pvs-card.total small { color:#d1fae5; }
    .pvs-filter { display:flex; flex-wrap:wrap; gap:.75rem; align-items:flex-end; }
    .pvs-filter [data-mode] { display:none; }
    .pvs-table td, .pvs-table th { white-space:nowrap; }
    .pvs-table .num { text-align:right; font-variant-numeric:tabular-nums; }
    .pvs-table th a.on { text-decoration:underline; }
    .pvs-table .grp { text-align:center; }
    .pvs-table .sep { border-left:2px solid #cbd5e1; }
</style>
@endsection

@section('content')
@php
    $fmt = function ($v) { return number_format($v, fmod($v, 1) == 0 ? 0 : 2); };
    $sources = \App\Support\PvSummary::SOURCES;
    $groups = \App\Support\PvSummary::GROUPS;
    $columns = \App\Support\PvSummary::columns();
    $months = $period['month'];
@endphp

<div class="intro-y flex items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">รายงานสรุป PV <span class="text-slate-500 text-sm font-normal">{{ $period['label'] }}</span></h2>
    <a href="{{ route('report_pv_summary_excel', request()->query()) }}" class="btn btn-primary">ดาวน์โหลด Excel</a>
</div>

<form method="get" action="{{ route('report_pv_summary') }}" class="intro-y box p-5 mt-4 pvs-filter">
    <div>
        <label class="form-label" for="pvs-mode">ดูตาม</label>
        <select name="mode" id="pvs-mode" class="form-select">
            <option value="month" {{ $period['mode'] === 'month' ? 'selected' : '' }}>เดือน</option>
            <option value="year" {{ $period['mode'] === 'year' ? 'selected' : '' }}>ปี</option>
            <option value="range" {{ $period['mode'] === 'range' ? 'selected' : '' }}>ช่วงวันที่</option>
        </select>
    </div>
    <div data-mode="month"><label class="form-label">เดือน</label><input type="month" name="month" class="form-control" value="{{ $months }}"></div>
    <div data-mode="year"><label class="form-label">ปี</label>
        <select name="year" class="form-select">
            @foreach ($years as $y)<option value="{{ $y }}" {{ $period['year'] === $y ? 'selected' : '' }}>{{ $y }}</option>@endforeach
        </select>
    </div>
    <div data-mode="range"><label class="form-label">ตั้งแต่</label><input type="date" name="from" class="form-control" value="{{ $period['from'] }}"></div>
    <div data-mode="range"><label class="form-label">ถึง</label><input type="date" name="to" class="form-control" value="{{ $period['to'] }}"></div>
    <div><label class="form-label">สมาชิก</label><input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="รหัส หรือ ชื่อ"></div>
    <input type="hidden" name="sort" value="{{ $sort }}">
    <button type="submit" class="btn btn-primary">ค้นหา</button>
</form>

<div class="pvs-cards mt-4">
    <div class="pvs-card total"><small>PV ที่ใช้รวม</small><b>{{ $fmt($data['totals']['total']) }}</b></div>
    @foreach ($sources as $k => $label)
        <div class="pvs-card box"><small>{{ $label }}</small><b>{{ $fmt($data['totals'][$k]) }}</b></div>
    @endforeach
    <div class="pvs-card box"><small>จำนวนสมาชิก</small><b>{{ number_format($data['totals']['people']) }}</b></div>
</div>
<p class="text-slate-500 text-xs mt-2">
    ไม่นับในยอดรวม:
    @foreach (\App\Support\PvSummary::EXCLUDED as $type => $label) {{ $label }} {{ $fmt((float) ($data['excluded'][$type] ?? 0)) }} PV{{ $loop->last ? '' : ' และ' }} @endforeach
    · นับเฉพาะรายการที่สำเร็จ · ช่อง "ใช้" นับที่ผู้ทำรายการ (SalePage คือเจ้าของลิงก์) · แจ้งให้คนอื่นทั้งหมด {{ $fmt($data['totals']['recv']) }} PV
</p>

<div class="intro-y box p-5 mt-4">
    <div class="overflow-x-auto">
        <table class="table table-striped pvs-table">
            <thead>
                <tr>
                    <th rowspan="2">#</th><th rowspan="2">รหัสสมาชิก</th><th rowspan="2">ชื่อ-สกุล</th>
                    @foreach ($groups as $group => $cols)
                        <th class="grp sep" colspan="{{ count($cols) }}">{{ $group }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($groups as $cols)
                        @foreach ($cols as $k => $label)
                            <th class="num {{ $loop->first ? 'sep' : '' }}"><a class="{{ $sort === $k ? 'on' : '' }}" href="{{ route('report_pv_summary', array_merge(request()->except('page'), ['sort' => $k])) }}">{{ $label }}</a></th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $i => $r)
                    <tr>
                        <td>{{ $rows->firstItem() + $i }}</td><td>{{ $r['username'] }}</td><td>{{ $r['name'] }}</td>
                        @foreach ($groups as $cols)
                            @foreach ($cols as $k => $label)
                                <td class="num {{ $loop->first ? 'sep' : '' }} {{ $k === 'total' || $k === 'recv' ? 'font-medium' : '' }} {{ $r[$k] == 0 ? 'text-slate-400' : '' }}">{{ $fmt($r[$k]) }}</td>
                            @endforeach
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 3 }}" class="text-center text-slate-500">ไม่มีรายการ PV ในช่วงเวลานี้ ลองเลือกเดือนหรือช่วงวันที่อื่น</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
</div>

<script>
    (function () {
        var mode = document.getElementById('pvs-mode');
        function show() {
            document.querySelectorAll('.pvs-filter [data-mode]').forEach(function (el) {
                el.style.display = el.dataset.mode === mode.value ? 'block' : 'none';
            });
        }
        mode.addEventListener('change', show);
        show();
    })();
</script>
@endsection
