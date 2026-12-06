@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .pg-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; margin-top:.5rem; }
    .pg-head h2 { font-size:1.35rem; font-weight:700; color:#0f172a; } .pg-head p { color:#64748b; font-size:.85rem; margin-top:.15rem; }
    .panel { background:#fff; border-radius:.9rem; margin-top:1.1rem; border:1px solid #eef2f6; box-shadow:0 1px 2px rgba(15,23,42,.05); overflow:hidden; }
    .toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:.75rem; padding:1rem 1.25rem; border-bottom:1px solid #eef2f6; }
    .seg2 { display:inline-flex; background:#f1f5f9; border-radius:.7rem; padding:.25rem; gap:.15rem; }
    .seg2 button { padding:.4rem .9rem; border-radius:.5rem; color:#475569; font-size:.85rem; font-weight:500; background:transparent; border:0; cursor:pointer; }
    .seg2 button.on { background:#fff; color:rgb(var(--color-primary)); box-shadow:0 1px 3px rgba(15,23,42,.12); font-weight:600; }
    .otable { width:100%; border-collapse:collapse; font-size:.86rem; }
    .otable th { background:#f8fafc; color:#64748b; font-weight:600; font-size:.74rem; text-align:center; padding:.7rem .6rem; border-bottom:1px solid #eef2f6; white-space:nowrap; }
    .otable td { padding:.8rem .6rem; border-bottom:1px solid #f1f5f9; text-align:center; white-space:nowrap; vertical-align:middle; }
    .otable td.l { text-align:left; } .otable td.r { text-align:right; }
    .otable tr.sp { background:#faf7ff; }
    .tp { display:inline-block; padding:.12rem .65rem; border-radius:999px; font-size:.74rem; font-weight:700; }
    .tp.pv { background:#e0edff; color:#1d4ed8; } .tp.hold { background:#fff1d6; color:#b45309; } .tp.salepage { background:#efe3ff; color:#6d28d9; }
    .stt { display:inline-block; padding:.12rem .65rem; border-radius:.4rem; font-size:.74rem; font-weight:600; }
    .stt.wait { background:#fff1d6; color:#b45309; } .stt.paid { background:#dbeafe; color:#1d4ed8; } .stt.sent { background:#dcfce7; color:#15803d; }
    .ref { display:block; font-size:.72rem; color:#7c3aed; margin-top:.15rem; }
    .abtn { display:inline-flex; align-items:center; gap:.3rem; padding:.3rem .65rem; border-radius:.5rem; font-size:.78rem; font-weight:600; border:1px solid #cbd5e1; background:#fff; color:#334155; cursor:pointer; }
    .abtn.warn { background:#f59e0b; border-color:#f59e0b; color:#fff; }
    .chg { margin-top:1.1rem; background:#fff; border:1px solid #eef2f6; border-radius:.9rem; padding:1.1rem 1.25rem; }
    .chg h4 { font-weight:700; margin-bottom:.6rem; } .chg li { font-size:.86rem; color:#475569; margin:.3rem 0 .3rem 1.1rem; list-style:disc; }
    .chg code { background:#f1f5f9; padding:.05rem .35rem; border-radius:.3rem; font-size:.8rem; }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('salepage_setting') }}">SalePage Setting</a></li>
        <li class="breadcrumb-item active" aria-current="page">ตัวอย่างหน้ารายการคำสั่งซื้อ</li>
    </ol>
</nav>
@endsection
@section('content')
@php $tl = ['pv' => 'PV', 'hold' => 'HOLD', 'salepage' => 'SalePage']; $pl = ['e-wallet' => 'e-wallet', 'payso' => 'PaySo', 'transfer' => 'โอน/สลิป']; @endphp
<div class="alert alert-warning-soft show flex items-center mb-2 mt-4" role="alert">
    <i data-lucide="alert-triangle" class="w-5 h-5 mr-2"></i>
    MOCKUP — จำลองหน้า "รายการ คำสั่งซื้อ" เดิม เมื่อมีออเดอร์ Type = SalePage ปนอยู่ (ข้อมูลตัวอย่าง)
</div>
<div class="pg-head"><div><h2>รายการ คำสั่งซื้อ</h2><p>หน้าเดิมของระบบ — เพิ่มค่า Type "SalePage" และตัวกรอง</p></div></div>

<div class="panel">
    <div class="toolbar">
        <span class="text-slate-500 text-sm">Type:</span>
        <div class="seg2" id="tf">
            <button type="button" class="on" data-t="all">ทั้งหมด</button>
            <button type="button" data-t="pv">PV</button>
            <button type="button" data-t="hold">HOLD</button>
            <button type="button" data-t="salepage">SalePage</button>
        </div>
        <input type="text" class="form-control w-56 ml-auto" placeholder="ค้นหา รหัส / ชื่อ...">
    </div>
    <div class="overflow-x-auto">
        <table class="otable">
            <thead><tr><th>ลำดับ</th><th>รหัส</th><th>รหัสผู้สั่งซื้อ</th><th>ผู้สั่งซื้อ</th><th>รูปแบบการชำระเงิน</th><th>จำนวนเงิน</th><th>วันที่สั่งซื้อ</th><th>Type</th><th>System</th><th>สถานะ</th><th></th></tr></thead>
            <tbody id="ob">
                @foreach ($orders as $o)
                <tr class="{{ $o['type'] === 'salepage' ? 'sp' : '' }}" data-t="{{ $o['type'] }}">
                    <td>{{ $o['id'] }}</td>
                    <td><b>{{ $o['code'] }}</b></td>
                    <td>{!! $o['user'] === '-' ? '<span class="text-slate-400">ผู้ซื้อทั่วไป</span>' : $o['user'] !!}</td>
                    <td class="l">{{ $o['name'] }}@if($o['ref'])<span class="ref">{{ $o['offer'] }} · ผู้แชร์ {{ $o['ref'] }}</span>@endif</td>
                    <td>{{ $pl[$o['pay']] }}</td>
                    <td class="r">{{ number_format($o['total'], 2) }}</td>
                    <td>{{ $o['date'] }}</td>
                    <td><span class="tp {{ $o['type'] }}">{{ $tl[$o['type']] }}</span></td>
                    <td>{{ $o['system'] }}</td>
                    <td><span class="stt {{ $o['st'] }}">{{ $o['status'] }}</span></td>
                    <td>@if($o['st'] === 'wait')<button type="button" class="abtn warn"><i data-lucide="image" class="w-4 h-4"></i> ตรวจสลิป</button>@else<button type="button" class="abtn"><i data-lucide="eye" class="w-4 h-4"></i> ดูรายละเอียด</button>@endif</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="chg">
    <h4>สิ่งที่เปลี่ยนจากหน้าเดิม</h4>
    <ul>
        <li>คอลัมน์ <b>Type</b> เดิม (PV / HOLD) เพิ่มค่า <b>SalePage</b> และเพิ่มตัวกรอง Type (เก็บจาก <code>order_source</code>)</li>
        <li>ออเดอร์ SalePage ไม่มีรหัสสมาชิก — แสดง "ผู้ซื้อทั่วไป" และใต้ชื่อมีเซตที่ซื้อ + รหัส <b>ผู้แชร์ (ref)</b></li>
        <li>รูปแบบชำระเพิ่ม <b>โอน/สลิป</b> (เดิมมี e-wallet, PaySo) — ออเดอร์สลิปสถานะ "รอตรวจสอบสลิป" มีปุ่ม <b>ตรวจสลิป</b></li>
        <li>ออเดอร์ SalePage ไม่ผ่านการคำนวณ PV / โบนัส / อัปไลน์ / เลื่อนตำแหน่ง ของ <code>run_payment</code></li>
    </ul>
</div>
@endsection
@section('script')
<script>
document.querySelectorAll('#tf button').forEach(b => b.addEventListener('click', () => {
  document.querySelectorAll('#tf button').forEach(x => x.classList.remove('on')); b.classList.add('on');
  document.querySelectorAll('#ob tr').forEach(r => r.style.display = (b.dataset.t === 'all' || r.dataset.t === b.dataset.t) ? '' : 'none');
}));
</script>
@endsection
