@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .st-tab { padding: .45rem .95rem; border-radius: 999px; border: 1px solid #e2e8f0; background: #fff; color: #475569; cursor: pointer; font-size: .875rem; }
    .st-tab.on { background: rgb(var(--color-primary)); color: #fff; border-color: rgb(var(--color-primary)); }
    .st-tab small { opacity: .75; margin-left: .25rem; }
    .sp-row { display: grid; grid-template-columns: 72px minmax(0, 1fr) auto; gap: 1rem; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9; }
    .sp-row:last-child { border-bottom: 0; }
    .sp-thumb { width: 72px; height: 72px; border-radius: .75rem; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 1.4rem; }
    .sp-meta { display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; font-size: .8rem; color: #64748b; margin-top: .35rem; }
    .sp-meta span { display: inline-flex; align-items: center; gap: .3rem; }
    .sp-badge { font-size: .72rem; padding: .15rem .6rem; border-radius: 999px; font-weight: 600; }
    .sp-badge.active { background: #dcfce7; color: #15803d; } .sp-badge.draft { background: #f1f5f9; color: #475569; } .sp-badge.ended { background: #fee2e2; color: #b91c1c; }
    .sp-actions { display: flex; gap: .4rem; }
    @media (max-width: 720px) { .sp-row { grid-template-columns: 56px minmax(0,1fr); } .sp-actions { grid-column: 1 / -1; } .sp-thumb { width: 56px; height: 56px; } }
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
    $label = ['active' => 'เปิดใช้งาน', 'draft' => 'ฉบับร่าง', 'ended' => 'สิ้นสุดแล้ว'];
    $grad = ['active' => 'linear-gradient(135deg,#4b2a7a,#2a1740)', 'draft' => 'linear-gradient(135deg,#94a3b8,#64748b)', 'ended' => 'linear-gradient(135deg,#f87171,#b91c1c)'];
    $count = collect($pages)->countBy('status');
@endphp
<div class="alert alert-warning-soft show flex items-center mb-4 mt-4" role="alert">
    <i data-lucide="alert-triangle" class="w-5 h-5 mr-2"></i>
    MOCKUP — ข้อมูลตัวอย่าง ยังไม่ได้เชื่อมฐานข้อมูล
</div>

<div class="intro-y flex flex-wrap items-center justify-between gap-3 mt-2">
    <h2 class="text-lg font-medium">รายการ SalePage</h2>
    <a href="{{ route('salepage_setting.create') }}" class="btn btn-primary shadow-md"><i data-lucide="plus" class="w-4 h-4 mr-2"></i> เพิ่ม SalePage</a>
</div>

<div class="grid grid-cols-12 gap-4 mt-4">
    @foreach ([['SalePage ทั้งหมด', count($pages), 'layout-template'], ['เปิดใช้งานอยู่', $count['active'] ?? 0, 'check-circle'], ['ออเดอร์จากลิงก์ (รวม)', collect($pages)->sum('orders'), 'shopping-cart'], ['เข้าชม (รวม)', number_format(collect($pages)->sum('visits')), 'eye']] as $c)
    <div class="col-span-6 xl:col-span-3 intro-y">
        <div class="box p-4 flex items-center">
            <div class="w-11 h-11 rounded-lg bg-primary/10 flex items-center justify-center mr-3"><i data-lucide="{{ $c[2] }}" class="w-6 h-6 text-primary"></i></div>
            <div><div class="text-2xl font-medium leading-none">{{ $c[1] }}</div><div class="text-slate-500 text-sm mt-1">{{ $c[0] }}</div></div>
        </div>
    </div>
    @endforeach
</div>

<div class="intro-y box mt-5">
    <div class="p-4 flex flex-wrap gap-3 items-center justify-between border-b border-slate-200/60">
        <div class="flex flex-wrap gap-2" id="stTabs">
            <button type="button" class="st-tab on" data-s="all">ทั้งหมด<small>{{ count($pages) }}</small></button>
            @foreach ($label as $k => $v)
            <button type="button" class="st-tab" data-s="{{ $k }}">{{ $v }}<small>{{ $count[$k] ?? 0 }}</small></button>
            @endforeach
        </div>
        <input type="text" id="q" class="form-control w-64" placeholder="ค้นหาชื่อ / slug...">
    </div>
    <div id="list">
        @foreach ($pages as $p)
        <div class="sp-row" data-s="{{ $p['status'] }}" data-text="{{ mb_strtolower($p['name'] . ' ' . $p['slug']) }}">
            <div class="sp-thumb" style="background: {{ $grad[$p['status']] }}">{{ mb_substr($p['name'], 0, 1) }}</div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('salepage_setting.edit', $p['id']) }}" class="font-medium text-base hover:text-primary">{{ $p['name'] }}</a>
                    <span class="sp-badge {{ $p['status'] }}">{{ $label[$p['status']] }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1"><code>/sp/{{ $p['slug'] }}</code></div>
                <div class="sp-meta">
                    <span><i data-lucide="tag" class="w-3.5 h-3.5"></i>{{ $p['offers'] }} เซตโปร</span>
                    <span><i data-lucide="calendar" class="w-3.5 h-3.5"></i>{{ $p['start'] }} – {{ $p['end'] }}</span>
                    <span><i data-lucide="eye" class="w-3.5 h-3.5"></i>{{ number_format($p['visits']) }} เข้าชม</span>
                    <span><i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>{{ number_format($p['orders']) }} ออเดอร์</span>
                    <span><i data-lucide="clock" class="w-3.5 h-3.5"></i>แก้ไข {{ $p['updated'] }}</span>
                </div>
            </div>
            <div class="sp-actions">
                <a href="{{ route('salepage_setting.edit', $p['id']) }}" class="btn btn-sm btn-outline-primary"><i data-lucide="edit" class="w-4 h-4 mr-1"></i>แก้ไข</a>
                <button type="button" class="btn btn-sm btn-outline-secondary" title="คัดลอกลิงก์"><i data-lucide="link" class="w-4 h-4"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" title="{{ $p['status'] === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}"><i data-lucide="power" class="w-4 h-4"></i></button>
            </div>
        </div>
        @endforeach
        <div id="empty" class="p-10 text-center text-slate-400" style="display:none">ไม่พบ SalePage ที่ตรงเงื่อนไข</div>
    </div>
</div>
@endsection
@section('script')
<script>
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
})();
</script>
@endsection
