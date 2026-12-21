@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .ps-head h2 { font-size:1.35rem; font-weight:700; color:#0f172a; line-height:1.2; }
    .ps-head p { color:#64748b; font-size:.85rem; margin-top:.2rem; max-width:66ch; }
    .ps-card { background:#fff; border:1px solid #eef2f6; border-radius:.9rem; margin-top:1rem; box-shadow:0 1px 2px rgba(15,23,42,.05); overflow:hidden; }
    .ps-card > summary { list-style:none; cursor:pointer; display:flex; align-items:center; gap:.75rem; padding:.95rem 1.2rem; }
    .ps-card > summary::-webkit-details-marker { display:none; }
    .ps-card > summary .nm { font-weight:700; color:#0f172a; font-size:1.02rem; }
    .ps-card > summary .chev { margin-left:auto; color:#94a3b8; transition:transform .15s; } .ps-card[open] > summary .chev { transform:rotate(180deg); }
    .ps-chip { font-size:.72rem; border-radius:999px; padding:.1rem .6rem; background:#f1f5f9; color:#475569; white-space:nowrap; } .ps-chip.you { background:#dcfce7; color:#166534; font-weight:700; }
    .ps-body { border-top:1px solid #eef2f6; padding:1.1rem 1.2rem 1.2rem; background:#fcfcfd; }
    .ps-name { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; margin-bottom:.9rem; } .ps-name input[type=text] { max-width:280px; }
    .ps-tools { display:flex; gap:.5rem; align-items:center; margin:0 0 .6rem; font-size:.8rem; } .ps-tools a { color:rgb(var(--color-primary)); cursor:pointer; }
    .ps-tree { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem; }
    .ps-grp { background:#fff; border:1px solid #e8edf3; border-radius:.7rem; padding:.7rem .9rem; }
    .ps-grp-h { display:flex; align-items:center; gap:.5rem; margin-bottom:.45rem; cursor:pointer; } .ps-grp-h small { color:#94a3b8; margin-left:auto; font-size:.7rem; }
    .ps-items { display:grid; grid-template-columns:1fr; gap:.3rem; padding-left:1.45rem; }
    .ps-it { display:flex; align-items:center; gap:.5rem; font-size:.86rem; color:#334155; cursor:pointer; }
    .ps-foot { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem; margin-top:1rem; }
    .ps-new { border:1px dashed #cbd5e1; background:#fff; }
    @media (max-width:900px) { .ps-tree { grid-template-columns:1fr; } }
    .swal2-container { z-index:20000 !important; } .swal2-container .swal2-actions button { color:#fff !important; opacity:1 !important; border:0 !important; border-radius:.5rem !important; padding:.55rem 1.4rem !important; font-weight:600 !important; box-shadow:none !important; }
    .swal2-container .swal2-actions .sp-danger { background:#dc2626 !important; } .swal2-container .swal2-actions .sp-cancel { background:#64748b !important; }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('member') }}">ระบบสมาชิก</a></li>
        <li class="breadcrumb-item active" aria-current="page">ตำแหน่งและสิทธิ์เมนู</li>
    </ol>
</nav>
@endsection
@section('content')
<div class="ps-head intro-y mt-5">
    <h2>ตำแหน่งและสิทธิ์เมนู</h2>
    <p>สร้างตำแหน่งเองได้ แล้วติ๊กว่าตำแหน่งนั้นเห็นและเข้าใช้เมนูไหนได้บ้าง ผู้ดูแลที่อยู่ในตำแหน่งจะเห็นเฉพาะเมนูที่ติ๊กไว้ และเข้าหน้าอื่นผ่านลิงก์ตรงไม่ได้ การกำหนดตำแหน่งให้ผู้ดูแลทำที่หน้า <a href="{{ route('member') }}" class="text-primary">สมาชิก</a></p>
    @if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">{{ session('error') }}</div>@endif
</div>

<details class="ps-card ps-new" {{ $errors->any() || old('name') ? 'open' : '' }}>
    <summary><span class="nm">+ เพิ่มตำแหน่งใหม่</span><span class="chev">▾</span></summary>
    <form class="ps-body" method="post" action="{{ route('admin_position.store') }}">
        @csrf
        <div class="ps-name">
            <input type="text" name="name" class="form-control" maxlength="50" placeholder="ชื่อตำแหน่ง เช่น บัญชี, คลังสินค้า" value="{{ old('name') }}" required>
            <select class="form-select" id="copyFrom" style="max-width:240px"><option value="">คัดลอกสิทธิ์จากตำแหน่งที่มี…</option>@foreach($positions as $p)<option value="{{ $p['id'] }}">{{ $p['name'] }}</option>@endforeach</select>
        </div>
        <div class="ps-tools"><a data-all="1">เลือกทั้งหมด</a> · <a data-all="0">ล้าง</a></div>
        @include('backend/position/_tree', ['selected' => (array) old('menus', []), 'idp' => 'new'])
        <div class="ps-foot"><span class="text-xs text-slate-500">ตำแหน่งใหม่ยังไม่มีผู้ดูแล ไปเลือกให้ผู้ดูแลที่หน้าสมาชิก</span><button class="btn btn-primary">บันทึกตำแหน่งใหม่</button></div>
    </form>
</details>

@foreach($positions as $p)
    <details class="ps-card">
        <summary>
            <span class="nm">{{ $p['name'] }}</span>
            <span class="ps-chip">{{ count($p['keys']) }}/{{ $total }} เมนู</span>
            <span class="ps-chip">{{ $p['members'] }} คน</span>
            @if($p['id'] === $myPositionId)<span class="ps-chip you">ตำแหน่งของคุณ</span>@endif
            <span class="chev">▾</span>
        </summary>
        <form class="ps-body" method="post" action="{{ route('admin_position.update', $p['id']) }}">
            @csrf
            <div class="ps-name"><input type="text" name="name" class="form-control" maxlength="50" value="{{ $p['name'] }}" required></div>
            <div class="ps-tools"><a data-all="1">เลือกทั้งหมด</a> · <a data-all="0">ล้าง</a></div>
            @include('backend/position/_tree', ['selected' => $p['keys'], 'idp' => 'p' . $p['id']])
            <div class="ps-foot">
                <button type="button" class="btn btn-outline-danger js-del" data-name="{{ $p['name'] }}" data-url="{{ route('admin_position.delete', $p['id']) }}" {{ ($p['members'] > 0 || $p['id'] === $myPositionId) ? 'disabled title=ลบไม่ได้ เพราะยังมีผู้ดูแลอยู่ในตำแหน่งนี้' : '' }}>ลบตำแหน่ง</button>
                <button class="btn btn-primary">บันทึก</button>
            </div>
        </form>
    </details>
@endforeach
<form id="delForm" method="post" style="display:none">@csrf</form>
@endsection
@section('script')
<script>
const POS = @json($positions->mapWithKeys(function ($p) { return [$p['id'] => $p['keys']]; }));
document.querySelectorAll('.ps-body').forEach(function (f) {
  function syncGroups() { f.querySelectorAll('[data-grp]').forEach(function (g) { var ms = g.querySelectorAll('.ps-m'); g.querySelector('.ps-all').checked = ms.length && [].every.call(ms, function (x) { return x.checked; }); }); }
  f.addEventListener('change', function (e) {
    if (e.target.classList.contains('ps-all')) e.target.closest('[data-grp]').querySelectorAll('.ps-m').forEach(function (x) { x.checked = e.target.checked; });
    else if (e.target.classList.contains('ps-m')) syncGroups();
  });
  f.querySelectorAll('[data-all]').forEach(function (a) { a.addEventListener('click', function () { f.querySelectorAll('.ps-m').forEach(function (x) { x.checked = a.dataset.all === '1'; }); syncGroups(); }); });
});
var cf = document.getElementById('copyFrom');
if (cf) cf.addEventListener('change', function () {
  var keys = POS[cf.value] || []; var f = cf.closest('.ps-body');
  f.querySelectorAll('.ps-m').forEach(function (x) { x.checked = keys.indexOf(x.value) > -1; });
  f.querySelectorAll('[data-grp]').forEach(function (g) { var ms = g.querySelectorAll('.ps-m'); g.querySelector('.ps-all').checked = ms.length && [].every.call(ms, function (x) { return x.checked; }); });
});
document.querySelectorAll('.js-del').forEach(function (b) { b.addEventListener('click', function () {
  Swal.fire({ icon: 'warning', title: 'ลบตำแหน่ง "' + b.dataset.name + '"?', text: 'ลบแล้วกู้คืนไม่ได้',
    showCancelButton: true, confirmButtonText: 'ลบตำแหน่ง', cancelButtonText: 'ยกเลิก', reverseButtons: true, confirmButtonColor: '#dc2626', cancelButtonColor: '#64748b',
    customClass: { confirmButton: 'sp-danger', cancelButton: 'sp-cancel' } })
  .then(function (r) { if (r.isConfirmed) { var f = document.getElementById('delForm'); f.action = b.dataset.url; f.submit(); } });
}); });
</script>
@endsection
