@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .pg-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; margin-top:.5rem; }
    .pg-head h2 { font-size:1.35rem; font-weight:700; color:#0f172a; line-height:1.2; }
    .sys-chip { font-size:.78rem; font-weight:700; border-radius:999px; padding:.25rem .75rem; } .sys-chip.on { background:#dcfce7; color:#15803d; } .sys-chip.off { background:#fee2e2; color:#b91c1c; }
    .swal2-container { z-index:20000 !important; } .swal2-container .swal2-actions button { color:#fff !important; opacity:1 !important; border:0 !important; border-radius:.5rem !important; padding:.55rem 1.4rem !important; font-weight:600 !important; box-shadow:none !important; }
    .swal2-container .swal2-actions .sp-ok { background:#16a34a !important; } .swal2-container .swal2-actions .sp-danger { background:#dc2626 !important; } .swal2-container .swal2-actions .sp-cancel { background:#64748b !important; }
    .pg-head p { color:#64748b; font-size:.85rem; margin-top:.15rem; }

    .kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; margin-top:1.25rem; }
    .kpi { background:#fff; border-radius:.9rem; padding:1.1rem 1.25rem; display:flex; align-items:center; gap:1rem; box-shadow:0 1px 2px rgba(15,23,42,.05); border:1px solid #eef2f6; }
    .kpi-ic { width:48px; height:48px; border-radius:.8rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .kpi-ic svg { width:24px; height:24px; }
    .kpi-ic.g { background:#e7f5ee; color:#0f7a4d; } .kpi-ic.v { background:#efe8fb; color:#6d3fc0; } .kpi-ic.a { background:#fdf1d9; color:#b86e00; } .kpi-ic.b { background:#e3effd; color:#1d63c7; }
    .kpi-n { font-size:1.65rem; font-weight:700; line-height:1.1; color:#0f172a; }
    .kpi-l { font-size:.8rem; color:#64748b; margin-top:.2rem; }

    .panel { background:#fff; border-radius:.9rem; margin-top:1.25rem; border:1px solid #eef2f6; box-shadow:0 1px 2px rgba(15,23,42,.05); overflow:hidden; }
    .toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem 1.25rem; border-bottom:1px solid #eef2f6; }
    .st-tabs { display:inline-flex; background:#f1f5f9; border-radius:.7rem; padding:.25rem; gap:.15rem; }
    .st-tab { padding:.4rem .95rem; border-radius:.5rem; color:#475569; font-size:.85rem; font-weight:500; cursor:pointer; background:transparent; border:0; }
    .st-tab small { margin-left:.35rem; background:#e2e8f0; border-radius:999px; padding:.05rem .45rem; font-size:.7rem; }
    .st-tab.on { background:#fff; color:rgb(var(--color-primary)); box-shadow:0 1px 3px rgba(15,23,42,.12); font-weight:600; }
    .st-tab.on small { background:rgb(var(--color-primary)); color:#fff; }
    .search { position:relative; width:280px; max-width:100%; }
    .search svg { position:absolute; left:.8rem; top:50%; transform:translateY(-50%); width:16px; height:16px; color:#94a3b8; }
    .search input { width:100%; padding-left:2.4rem; }

    .cols { display:grid; grid-template-columns:minmax(0,1fr) 360px 190px; gap:1rem; padding:.6rem 1.25rem; font-size:.72rem; letter-spacing:.03em; color:#94a3b8; background:#f8fafc; border-bottom:1px solid #eef2f6; }
    .cols .nums, .sp-nums { display:grid; grid-template-columns:repeat(4,1fr); text-align:center; }
    .sp-row { display:grid; grid-template-columns:minmax(0,1fr) 360px 190px; gap:1rem; align-items:center; padding:1rem 1.25rem; border-bottom:1px solid #f1f5f9; transition:background .12s; }
    .sp-row:last-of-type { border-bottom:0; }
    .sp-row:hover { background:#fafbfd; }
    .sp-main { display:flex; align-items:center; gap:1rem; min-width:0; }
    .sp-thumb { overflow:hidden; width:64px; height:64px; border-radius:.9rem; display:flex; align-items:center; justify-content:center; color:#fff; flex-shrink:0; position:relative; }
    .sp-thumb svg { width:28px; height:28px; opacity:.95; }
    .sp-title { font-weight:600; font-size:1rem; color:#0f172a; }
    .sp-cat { font-size:.76rem; color:#6d3fc0; margin-top:.25rem; font-weight:500; }
    .sp-title:hover { color:rgb(var(--color-primary)); }
    .sp-slug { display:inline-flex; align-items:center; gap:.3rem; margin-top:.3rem; font-size:.78rem; color:#64748b; background:#f1f5f9; border-radius:.4rem; padding:.1rem .5rem; font-family:ui-monospace,monospace; }
    .sp-sub { font-size:.76rem; color:#94a3b8; margin-top:.35rem; display:flex; gap:.9rem; flex-wrap:wrap; }
    .sp-sub span { display:inline-flex; align-items:center; gap:.3rem; } .sp-sub svg { width:13px; height:13px; }
    .sp-badge { display:inline-flex; align-items:center; gap:.3rem; font-size:.72rem; padding:.15rem .6rem; border-radius:999px; font-weight:600; margin-left:.5rem; vertical-align:middle; }
    .sp-badge::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .sp-badge.active { background:#dcfce7; color:#15803d; } .sp-badge.draft { background:#f1f5f9; color:#64748b; } .sp-badge.inactive { background:#fef3c7; color:#b45309; } .sp-badge.ended { background:#fee2e2; color:#b91c1c; }
    .sp-nums > div { border-left:1px solid #f1f5f9; } .sp-nums > div:first-child { border-left:0; }
    .sp-nums b { display:block; font-size:1.1rem; font-weight:700; color:#0f172a; } .sp-nums span { font-size:.7rem; color:#94a3b8; }
    .sp-nums .dim b { color:#cbd5e1; }
    .sp-actions { display:flex; gap:.4rem; justify-content:flex-end; }
    .ibtn { width:36px; height:36px; display:inline-flex; align-items:center; justify-content:center; border-radius:.6rem; border:1px solid #e2e8f0; background:#fff; color:#475569; cursor:pointer; transition:all .12s; }
    .ibtn:hover { border-color:rgb(var(--color-primary)); color:rgb(var(--color-primary)); background:#f3faf6; }
    .ibtn.main { background:rgb(var(--color-primary)); color:#fff; border-color:rgb(var(--color-primary)); } .ibtn.main:hover { filter:brightness(1.1); color:#fff; background:rgb(var(--color-primary)); }
    .ibtn svg { width:16px; height:16px; }
    @media (max-width:1180px) { .cols { display:none; } .sp-row { grid-template-columns:minmax(0,1fr) auto; } .sp-nums { display:none; } .kpis { grid-template-columns:repeat(2,1fr); } }
    @media (max-width:640px) { .sp-row { grid-template-columns:1fr; } .sp-actions { justify-content:flex-start; } .kpis { grid-template-columns:1fr; } }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">SalePage Setting</a></li>
        <li class="breadcrumb-item active" aria-current="page">รายการ SalePage</li>
    </ol>
</nav>
@endsection
@section('content')
@php
    $label = ['active' => 'เปิดใช้งาน', 'draft' => 'ฉบับร่าง', 'inactive' => 'ปิดใช้งาน', 'ended' => 'สิ้นสุดแล้ว'];
    $grad = ['active' => 'linear-gradient(135deg,#6d3fc0,#2a1740)', 'draft' => 'linear-gradient(135deg,#a8b3c4,#6b7a90)', 'inactive' => 'linear-gradient(135deg,#c4b5a0,#8a7a60)', 'ended' => 'linear-gradient(135deg,#f08a8a,#b91c1c)'];
    $count = collect($pages)->countBy('status');
@endphp
<div class="pg-head" style="margin-top:1.25rem">
    <div><h2>รายการ SalePage</h2><p>จัดการหน้าขายสำหรับแชร์ผ่าน Line OA / Affiliate และตั้งเซตโปรโมชันของแต่ละหน้า</p></div>
    <div class="flex gap-2 items-center">
        <form method="post" action="{{ route('salepage_setting.system') }}" id="sysForm" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="state" id="sysState" value="{{ $systemOn ? 'off' : 'on' }}">
            <span class="sys-chip {{ $systemOn ? 'on' : 'off' }}">{{ $systemOn ? 'ระบบเปิดอยู่' : 'ระบบปิดอยู่' }}</span>
            <button type="button" id="sysBtn" class="btn {{ $systemOn ? 'btn-outline-danger' : 'btn-success' }}">{{ $systemOn ? 'ปิดระบบ SalePage' : 'เปิดระบบ SalePage' }}</button>
        </form>
        <a href="{{ route('salepage_setting.create') }}" class="btn btn-primary shadow-md"><i data-lucide="plus" class="w-4 h-4 mr-2"></i> เพิ่ม SalePage</a></div>
</div>

@if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
@unless($systemOn)<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">ระบบ SalePage ปิดอยู่ — หน้าขาย /sp/*, หน้าเช็คพัสดุ, หน้า Affiliate ของสมาชิก และแบนเนอร์ในหน้าสมาชิกถูกซ่อนทั้งหมด (หลังบ้าน การอนุมัติสลิป และโบนัสของออเดอร์เดิมยังทำงานปกติ)</div>@endunless

<div class="kpis">
    @foreach ([['SalePage ทั้งหมด', count($pages), 'layout-template', 'v'], ['เปิดใช้งานอยู่', $count['active'] ?? 0, 'check-circle', 'g'], ['ออเดอร์จากลิงก์ (รวม)', number_format(collect($pages)->sum('orders')), 'shopping-cart', 'a'], ['เข้าชม (รวม)', number_format(collect($pages)->sum('visits')), 'eye', 'b']] as $c)
    <div class="kpi">
        <div class="kpi-ic {{ $c[3] }}"><i data-lucide="{{ $c[2] }}"></i></div>
        <div><div class="kpi-n">{{ $c[1] }}</div><div class="kpi-l">{{ $c[0] }}</div></div>
    </div>
    @endforeach
</div>

<div class="panel" style="padding:1rem 1.25rem">
    <div style="font-weight:700;color:#0f172a">ลิงก์สำหรับนำไปแปะเว็บหลัก</div>
    <div style="color:#64748b;font-size:.82rem;margin:.1rem 0 .7rem">คัดลอกลิงก์ไปวางเป็นเมนูหรือปุ่มบนเว็บไซต์หลักของบริษัท</div>
    @foreach ([['เช็คพัสดุ (ลูกค้ากรอกเลขออเดอร์หรือเบอร์โทร ไม่ต้องล็อกอิน)', route('salepage.track'), 'package']] as $l)
    <div class="flex items-center gap-2" style="padding:.5rem 0;border-top:1px solid #eef2f6">
        <i data-lucide="{{ $l[2] }}" class="w-4 h-4" style="color:#7c3aed"></i>
        <div style="flex:1;min-width:0"><div style="font-size:.85rem;font-weight:600;color:#334155">{{ $l[0] }}</div>
            <input class="form-control" readonly value="{{ $l[1] }}" style="margin-top:.25rem;font-size:.82rem" onclick="this.select()"></div>
        <button type="button" class="btn btn-outline-secondary js-copy-url" data-url="{{ $l[1] }}"><i data-lucide="copy" class="w-4 h-4 mr-1"></i> คัดลอก</button>
        <a class="btn btn-outline-secondary" href="{{ $l[1] }}" target="_blank" rel="noopener"><i data-lucide="external-link" class="w-4 h-4"></i></a>
    </div>
    @endforeach
</div>

<div class="panel">
    <div class="toolbar">
        <div class="st-tabs" id="stTabs">
            <button type="button" class="st-tab on" data-s="all">ทั้งหมด<small>{{ count($pages) }}</small></button>
            @foreach ($label as $k => $v)
            <button type="button" class="st-tab" data-s="{{ $k }}">{{ $v }}<small>{{ $count[$k] ?? 0 }}</small></button>
            @endforeach
        </div>
        <div class="search"><i data-lucide="search"></i><input type="text" id="q" class="form-control" placeholder="ค้นหาชื่อ slug หมวด หรือกลุ่ม..."></div>
    </div>
    <div class="cols"><div>SalePage</div><div class="nums"><div>เซตโปร</div><div>เข้าชม</div><div>ออเดอร์</div><div>Conv.</div></div><div></div></div>
    <div id="list">
        @foreach ($pages as $p)
        @php
            $noRange = $p['start'] === '-' && $p['end'] === '-';
            $range = $noRange ? 'ไม่กำหนดช่วงเวลา' : ($p['start'] === '-' ? 'ถึง ' . $p['end'] : $p['start'] . ' – ' . ($p['end'] === '-' ? 'ไม่จำกัด' : $p['end']));
            $conv = $p['visits'] > 0 ? round($p['orders'] / $p['visits'] * 100, 1) . '%' : '–';
            $dim = $p['visits'] == 0 ? 'dim' : '';
        @endphp
        <div class="sp-row" data-s="{{ $p['status'] }}" data-text="{{ mb_strtolower($p['name'] . ' ' . $p['slug'] . ' ' . ($p['cat'] ?? '') . ' ' . ($p['grp'] ?? '')) }}">
            <div class="sp-main">
                <div class="sp-thumb" style="background: {{ $grad[$p['status']] }}">@if (!empty($p['og_image']))<img src="{{ $p['og_image'] }}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:inherit">@else<i data-lucide="layout-template"></i>@endif</div>
                <div class="min-w-0">
                    <div><a href="{{ route('salepage_setting.edit', $p['id']) }}" class="sp-title">{{ $p['name'] }}</a><span class="sp-badge {{ $p['status'] }}">{{ $label[$p['status']] }}</span></div>
                    @if($p['cat'] || $p['grp'])<div class="sp-cat">{{ $p['cat'] ?: '' }}@if($p['cat'] && $p['grp']) › @endif{{ $p['grp'] ?: '' }}</div>@endif
                    <div class="sp-slug"><i data-lucide="link" style="width:12px;height:12px"></i>/sp/{{ $p['slug'] }}</div>
                    <div class="sp-sub"><span><i data-lucide="calendar"></i>{{ $range }}</span><span><i data-lucide="clock"></i>แก้ไข {{ $p['updated'] }}</span></div>
                </div>
            </div>
            <div class="sp-nums {{ $dim }}">
                <div><b>{{ $p['offers'] }}</b><span>เซต</span></div>
                <div><b>{{ number_format($p['visits']) }}</b><span>ครั้ง</span></div>
                <div><b>{{ number_format($p['orders']) }}</b><span>ออเดอร์</span></div>
                <div><b>{{ $conv }}</b><span>ปิดการขาย</span></div>
            </div>
            <div class="sp-actions">
                <a class="ibtn" target="_blank" href="/sp/{{ $p['slug'] }}?preview=1" title="เปิดหน้า SalePage"><i data-lucide="external-link"></i></a>
                <button type="button" class="ibtn js-copy" data-slug="{{ $p['slug'] }}" title="คัดลอกลิงก์"><i data-lucide="copy"></i></button>
                <button type="button" class="ibtn js-toggle" data-id="{{ $p['id'] }}" data-on="{{ $p['status'] === 'active' ? 1 : 0 }}" title="{{ $p['status'] === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}"><i data-lucide="power"></i></button>
                <a href="{{ route('salepage_setting.edit', $p['id']) }}" class="ibtn main" title="แก้ไข"><i data-lucide="pencil"></i></a>
            </div>
        </div>
        @endforeach
        <div id="empty" class="p-10 text-center text-slate-400" style="{{ count($pages) ? 'display:none' : '' }}">{{ count($pages) ? 'ไม่พบ SalePage ที่ตรงเงื่อนไข' : 'ยังไม่มี SalePage — กด "เพิ่ม SalePage" เพื่อสร้างหน้าแรก' }}</div>
    </div>
</div>
@endsection
@section('script')
<script>
document.getElementById('sysBtn').addEventListener('click', function () {
    var turningOff = document.getElementById('sysState').value === 'off';
    Swal.fire({
        icon: turningOff ? 'warning' : 'question',
        title: turningOff ? 'ปิดระบบ SalePage ทั้งหมด?' : 'เปิดระบบ SalePage?',
        text: turningOff ? 'หน้าบ้านจะไม่แสดงหน้าขาย หน้าเช็คพัสดุ หน้า Affiliate และแบนเนอร์ในหน้าสมาชิก' : 'หน้าบ้านจะกลับมาแสดงผลตามปกติ',
        showCancelButton: true, confirmButtonText: turningOff ? 'ปิดระบบ' : 'เปิดระบบ', cancelButtonText: 'ยกเลิก', reverseButtons: true,
        confirmButtonColor: turningOff ? '#dc2626' : '#16a34a', cancelButtonColor: '#64748b',
        customClass: { confirmButton: turningOff ? 'sp-danger' : 'sp-ok', cancelButton: 'sp-cancel' }
    }).then(function (r) { if (r.isConfirmed) document.getElementById('sysForm').submit(); });
});
(function(){
  let st = 'all';
  function apply(){
    const q = document.getElementById('q').value.trim().toLowerCase(); let n = 0;
    document.querySelectorAll('#list .sp-row').forEach(r=>{
      const ok = (st==='all' || r.dataset.s===st) && (!q || r.dataset.text.includes(q));
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('empty').style.display = n ? 'none' : '';
  }
  document.querySelectorAll('#stTabs .st-tab').forEach(b=>b.addEventListener('click',()=>{
    document.querySelectorAll('#stTabs .st-tab').forEach(x=>x.classList.remove('on')); b.classList.add('on'); st = b.dataset.s; apply();
  }));
  document.getElementById('q').addEventListener('input', apply);

  const toast = (m, icon) => window.Swal ? Swal.fire({toast:true, position:'top-end', timer:2200, showConfirmButton:false, icon: icon||'info', title:m}) : alert(m);
  document.querySelectorAll('.js-copy').forEach(b => b.addEventListener('click', () => {
    const url = location.origin + '/sp/' + b.dataset.slug;
    (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(() => toast('คัดลอกลิงก์แล้ว', 'success'), () => prompt('คัดลอกลิงก์', url));
  }));
  document.querySelectorAll('.js-copy-url').forEach(b => b.addEventListener('click', () => {
    (navigator.clipboard ? navigator.clipboard.writeText(b.dataset.url) : Promise.reject()).then(() => toast('คัดลอกลิงก์แล้ว', 'success'), () => toast('คัดลอกไม่สำเร็จ กรุณาคัดลอกจากช่องด้านซ้าย', 'error'));
  }));
  document.querySelectorAll('.js-toggle').forEach(b => b.addEventListener('click', async () => {
    const on = b.dataset.on === '1';
    if (window.Swal) { const r = await Swal.fire({title: on ? 'ปิดใช้งาน SalePage นี้?' : 'เปิดใช้งาน SalePage นี้?', text: on ? 'ผู้ซื้อจะเปิดลิงก์นี้ไม่ได้' : 'ผู้ซื้อจะเห็นหน้านี้ทันที', icon:'question', showCancelButton:true, confirmButtonText:'ยืนยัน', cancelButtonText:'ยกเลิก'}); if (!r.isConfirmed) return; }
    const res = await fetch(@json(url('admin/salepage_setting')) + '/' + b.dataset.id + '/toggle', {method:'POST', headers:{'X-CSRF-TOKEN':@json(csrf_token()), 'Accept':'application/json'}});
    const j = await res.json().catch(() => ({ok:false, message:'เซิร์ฟเวอร์ตอบกลับผิดปกติ'}));
    if (!res.ok || !j.ok) { window.Swal ? Swal.fire({icon:'error', title:'ทำรายการไม่สำเร็จ', text:j.message||''}) : alert(j.message); return; }
    location.reload();
  }));
})();
</script>
@endsection
