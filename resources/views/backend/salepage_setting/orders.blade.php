@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .pg-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; margin-top:.5rem; }
    .pg-head h2 { font-size:1.35rem; font-weight:700; color:#0f172a; } .pg-head p { color:#64748b; font-size:.85rem; margin-top:.15rem; }
    .panel { background:#fff; border-radius:.9rem; margin-top:1.1rem; border:1px solid #eef2f6; box-shadow:0 1px 2px rgba(15,23,42,.05); overflow:hidden; }
    .toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:.75rem; padding:1rem 1.25rem; border-bottom:1px solid #eef2f6; }
    .seg2 { display:inline-flex; flex-wrap:wrap; background:#f1f5f9; border-radius:.7rem; padding:.25rem; gap:.15rem; }
    .seg2 a { padding:.4rem .9rem; border-radius:.5rem; color:#475569; font-size:.85rem; font-weight:500; text-decoration:none; }
    .seg2 a.on { background:#fff; color:rgb(var(--color-primary)); box-shadow:0 1px 3px rgba(15,23,42,.12); font-weight:600; }
    .seg2 a i { font-style:normal; margin-left:.3rem; font-size:.72rem; background:#e2e8f0; border-radius:999px; padding:0 .45rem; }
    .otable { width:100%; border-collapse:collapse; font-size:.86rem; }
    .otable th { background:#f8fafc; color:#64748b; font-weight:600; font-size:.74rem; text-align:center; padding:.7rem .6rem; border-bottom:1px solid #eef2f6; white-space:nowrap; }
    .otable td { padding:.8rem .6rem; border-bottom:1px solid #f1f5f9; text-align:center; white-space:nowrap; vertical-align:middle; }
    .otable td.l { text-align:left; } .otable td.r { text-align:right; }
    .stt { display:inline-block; padding:.12rem .65rem; border-radius:.4rem; font-size:.74rem; font-weight:600; }
    .stt.wait { background:#fff1d6; color:#b45309; } .stt.paid { background:#dbeafe; color:#1d4ed8; } .stt.sent { background:#dcfce7; color:#15803d; } .stt.bad { background:#fee2e2; color:#b91c1c; }
    .ref { display:block; font-size:.72rem; color:#7c3aed; margin-top:.15rem; }
    .abtn { display:inline-flex; align-items:center; gap:.3rem; padding:.3rem .65rem; border-radius:.5rem; font-size:.78rem; font-weight:600; border:1px solid #cbd5e1; background:#fff; color:#334155; cursor:pointer; text-decoration:none; }
    .abtn.warn { background:#f59e0b; border-color:#f59e0b; color:#fff; }
    .empty { padding:2.5rem 1rem; text-align:center; color:#94a3b8; }
    .modal2 { position:fixed; inset:0; background:rgba(15,23,42,.6); z-index:9999; display:none; align-items:center; justify-content:center; padding:1rem; }
    .modal2.show { display:flex; }
    .modal2 .box { background:#fff; border-radius:1rem; max-width:520px; width:100%; max-height:92vh; overflow:auto; padding:1.2rem; }
    .modal2 img { width:100%; max-height:60vh; object-fit:contain; background:#f1f5f9; border-radius:.6rem; }
    .modal2 .meta { font-size:.88rem; color:#475569; margin:.7rem 0; line-height:1.7; }
    .modal2 .acts { display:flex; gap:.6rem; justify-content:flex-end; flex-wrap:wrap; }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('salepage_setting') }}">SalePage Setting</a></li>
        <li class="breadcrumb-item active" aria-current="page">ออเดอร์ SalePage</li>
    </ol>
</nav>
@endsection
@section('content')
@php
    $pl = ['payso' => 'PaySo', 'transfer' => 'โอน/สลิป'];
    $stText = function ($o) {
        $s = (int) $o->order_status_id_fk;
        if ($s === 1) return $o->pay_type === 'transfer' ? ['รอตรวจสอบสลิป', 'wait'] : ['รอชำระ (PaySo)', 'bad'];
        if ($s === 5) return ['ชำระแล้ว · รอจัดส่ง', 'paid'];
        if ($s === 6) return ['กำลังจัดส่ง', 'sent'];
        if ($s === 7) return ['ส่งเรียบร้อย', 'sent'];
        if ($s === 3) return ['สลิปไม่ผ่าน', 'bad'];
        if ($s === 8) return ['ยกเลิก', 'bad'];
        return ['ชำระไม่สำเร็จ', 'bad'];
    };
    $tabs = ['all' => 'ทั้งหมด', 'slip' => 'รอตรวจสลิป', 'paid' => 'รอจัดส่ง', 'sent' => 'จัดส่งแล้ว', 'bad' => 'ไม่สำเร็จ/ค้างชำระ'];
@endphp

@if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">{{ session('error') }}</div>@endif

<div class="pg-head"><div><h2>ออเดอร์ SalePage</h2><p>คำสั่งซื้อจากผู้ซื้อที่ไม่ใช่สมาชิก — เมื่อชำระแล้ว (PaySo หรือแอดมินอนุมัติสลิป) จะไปแสดงในหน้า "รายการ คำสั่งซื้อ" เดิม Type = SalePage</p></div>
    <a href="{{ route('orders_list') }}" class="btn btn-outline-secondary"><i data-lucide="list" class="w-4 h-4 mr-2"></i> รายการ คำสั่งซื้อ (เดิม)</a></div>

<div class="panel">
    <div class="toolbar">
        <div class="seg2">
            @foreach($tabs as $k => $label)
                <a href="{{ route('salepage_setting.orders', ['tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $label }}<i>{{ $count[$k] }}</i></a>
            @endforeach
        </div>
    </div>
    <div class="overflow-x-auto">
        @if($orders->isEmpty())
            <div class="empty">ยังไม่มีออเดอร์ในหมวดนี้</div>
        @else
        <table class="otable">
            <thead><tr><th>รหัส</th><th>ผู้สั่งซื้อ</th><th>เซต / ผู้แชร์</th><th>ชำระ</th><th>จำนวนเงิน</th><th>วันที่สั่งซื้อ</th><th>สถานะ</th><th></th></tr></thead>
            <tbody>
                @foreach($orders as $o)
                @php [$stLabel, $stCls] = $stText($o); @endphp
                <tr>
                    <td><b>{{ $o->code_order }}</b></td>
                    <td class="l">{{ $o->name }}<span class="ref" style="color:#64748b">{{ $o->tel }}</span></td>
                    <td class="l">{{ $o->offer_name }}<span class="ref">{{ $o->page_name }}@if($o->ref_user_name) · ผู้แชร์ {{ $o->ref_user_name }}@endif</span></td>
                    <td>{{ $pl[$o->pay_type] ?? $o->pay_type }}</td>
                    <td class="r">{{ number_format($o->total_price, 2) }}</td>
                    <td>{{ date('d/m/Y H:i', strtotime($o->created_at)) }}</td>
                    <td><span class="stt {{ $stCls }}">{{ $stLabel }}</span></td>
                    <td>
                        @if($o->pay_type === 'transfer' && (int) $o->order_status_id_fk === 1 && $o->file_slip)
                            <button type="button" class="abtn warn js-slip"
                                data-code="{{ $o->code_order }}" data-img="{{ asset($o->file_slip) }}" data-name="{{ $o->name }}"
                                data-total="{{ number_format($o->total_price, 2) }}" data-at="{{ $o->transfer_money_datetime ? date('d/m/Y H:i', strtotime($o->transfer_money_datetime)) : '-' }}">
                                <i data-lucide="image" class="w-4 h-4"></i> ตรวจสลิป</button>
                        @else
                            <a class="abtn" href="{{ route('view_detail_oeder', $o->code_order) }}"><i data-lucide="eye" class="w-4 h-4"></i> รายละเอียด</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<div class="modal2" id="slipModal">
    <div class="box">
        <h3 class="font-bold text-lg" id="sm-title">ตรวจสอบสลิป</h3>
        <img id="sm-img" src="" alt="สลิป">
        <div class="meta" id="sm-meta"></div>
        <form method="post" id="sm-form" class="acts">
            @csrf
            <input type="hidden" name="note" id="sm-note">
            <button type="button" class="abtn" id="sm-close">ปิด</button>
            <button type="button" class="abtn" style="color:#b91c1c;border-color:#fca5a5" id="sm-reject">ไม่ผ่าน</button>
            <button type="button" class="abtn warn" id="sm-approve">ยอดตรง อนุมัติ</button>
        </form>
    </div>
</div>
@endsection
@section('script')
<script>
const base = @json(url('admin/salepage_setting/orders'));
const modal = document.getElementById('slipModal'), form = document.getElementById('sm-form');
let current = null;
document.querySelectorAll('.js-slip').forEach(b => b.addEventListener('click', () => {
  current = b.dataset.code;
  document.getElementById('sm-title').textContent = 'ตรวจสอบสลิป ' + current;
  document.getElementById('sm-img').src = b.dataset.img;
  document.getElementById('sm-meta').innerHTML = '';
  const m = document.getElementById('sm-meta');
  [['ผู้สั่งซื้อ', b.dataset.name], ['ยอดที่ต้องได้รับ', '฿' + b.dataset.total], ['วันเวลาที่ผู้ซื้อแจ้งโอน', b.dataset.at]].forEach(r => {
    const d = document.createElement('div'); d.textContent = r[0] + ': ' + r[1]; m.appendChild(d); });
  modal.classList.add('show');
}));
document.getElementById('sm-close').onclick = () => modal.classList.remove('show');
modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('show'); });
document.getElementById('sm-approve').onclick = () => {
  Swal.fire({ icon: 'question', title: 'อนุมัติสลิป?', text: 'ออเดอร์จะเข้ารายการคำสั่งซื้อรอจัดส่ง', showCancelButton: true, confirmButtonText: 'อนุมัติ', cancelButtonText: 'ยกเลิก' })
    .then(r => { if (r.isConfirmed) { form.action = base + '/' + current + '/approve'; form.submit(); } });
};
document.getElementById('sm-reject').onclick = () => {
  Swal.fire({ title: 'ไม่ผ่านการตรวจสลิป', input: 'text', inputPlaceholder: 'เหตุผล (ถ้ามี)', showCancelButton: true, confirmButtonText: 'ยืนยัน', cancelButtonText: 'ยกเลิก' })
    .then(r => { if (r.isConfirmed) { document.getElementById('sm-note').value = r.value || ''; form.action = base + '/' + current + '/reject'; form.submit(); } });
};
</script>
@endsection
