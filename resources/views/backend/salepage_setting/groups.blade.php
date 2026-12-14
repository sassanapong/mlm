@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .gp-head h2 { font-size:1.35rem; font-weight:700; color:#0f172a; line-height:1.2; }
    .gp-head p { color:#64748b; font-size:.85rem; margin-top:.2rem; max-width:62ch; }
    .gp-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; margin-top:1.25rem; }
    .gp-kpi { background:#fff; border:1px solid #eef2f6; border-radius:.9rem; padding:1rem 1.2rem; box-shadow:0 1px 2px rgba(15,23,42,.05); }
    .gp-kpi b { display:block; font-size:1.6rem; line-height:1.1; color:#0f172a; } .gp-kpi span { font-size:.8rem; color:#64748b; }
    .gp-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; margin-top:1.25rem; align-items:start; }
    .gp-cat { background:#fff; border:1px solid #eef2f6; border-radius:.9rem; overflow:hidden; box-shadow:0 1px 2px rgba(15,23,42,.05); }
    .gp-cat-h { display:flex; align-items:center; gap:.75rem; padding:.9rem 1.1rem; border-bottom:1px solid #eef2f6; background:linear-gradient(180deg,#faf8ff,#f6f3fc); }
    .gp-cat-ic { width:36px; height:36px; border-radius:.6rem; background:#efe8fb; color:#6d3fc0; display:flex; align-items:center; justify-content:center; flex-shrink:0; } .gp-cat-ic svg { width:18px; height:18px; }
    .gp-cat-h b { font-size:.98rem; color:#0f172a; display:block; line-height:1.25; } .gp-cat-h small { color:#94a3b8; font-size:.75rem; }
    .gp-body { padding:.4rem 1.1rem .2rem; }
    .gp-g { padding:.8rem 0; border-bottom:1px dashed #e8edf3; } .gp-g:last-of-type { border-bottom:0; }
    .gp-row { display:flex; align-items:center; gap:.5rem; }
    .gp-row .ic { color:#94a3b8; flex-shrink:0; width:18px; height:18px; }
    .gp-row input.nm { flex:1; min-width:0; border:1px solid transparent; background:transparent; font-weight:600; color:#0f172a; padding:.3rem .5rem; border-radius:.5rem; }
    .gp-row input.nm:hover { background:#f8fafc; } .gp-row input.nm:focus { background:#fff; border-color:rgb(var(--color-primary)); outline:0; }
    .gp-row input.so { width:56px; text-align:center; padding:.3rem .25rem; font-size:.82rem; }
    .gp-sw { display:inline-flex; align-items:center; gap:.35rem; font-size:.78rem; color:#475569; cursor:pointer; white-space:nowrap; }
    .gp-ib { width:32px; height:32px; border-radius:.5rem; border:1px solid #e2e8f0; background:#fff; color:#475569; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0; }
    .gp-ib svg { width:15px; height:15px; } .gp-ib.save:hover { background:rgb(var(--color-primary)); border-color:rgb(var(--color-primary)); color:#fff; } .gp-ib.del:hover { background:#dc2626; border-color:#dc2626; color:#fff; }
    .gp-pages { display:flex; flex-wrap:wrap; gap:.35rem; margin:.5rem 0 0 1.55rem; }
    .gp-chip { display:inline-flex; align-items:center; gap:.4rem; font-size:.76rem; color:#334155; background:#f1f5f9; border:1px solid #e8edf3; border-radius:999px; padding:.15rem .65rem; }
    .gp-chip:hover { background:#fff; border-color:rgb(var(--color-primary)); color:rgb(var(--color-primary)); }
    .gp-chip i { width:7px; height:7px; border-radius:50%; background:#94a3b8; display:inline-block; } .gp-chip i.active { background:#16a34a; } .gp-chip i.inactive { background:#f59e0b; }
    .gp-none { color:#94a3b8; font-size:.78rem; margin:.45rem 0 0 1.55rem; }
    .gp-empty { color:#94a3b8; font-size:.84rem; text-align:center; padding:1rem 0; }
    .gp-add { display:flex; gap:.5rem; padding:.8rem 1.1rem; border-top:1px solid #eef2f6; background:#fcfcfd; }
    .gp-add input { flex:1; min-width:0; }
    .gp-un { margin-top:1.25rem; background:#fff; border:1px dashed #cbd5e1; border-radius:.9rem; padding:1rem 1.2rem; }
    .gp-un b { color:#0f172a; } .gp-un .gp-pages { margin-left:0; }
    @media (max-width:1100px) { .gp-grid { grid-template-columns:1fr; } .gp-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:560px) { .gp-row { flex-wrap:wrap; } }
    .swal2-container { z-index:20000 !important; } .swal2-container .swal2-actions button { color:#fff !important; opacity:1 !important; border:0 !important; border-radius:.5rem !important; padding:.55rem 1.4rem !important; font-weight:600 !important; box-shadow:none !important; }
    .swal2-container .swal2-actions .sp-danger { background:#dc2626 !important; } .swal2-container .swal2-actions .sp-cancel { background:#64748b !important; }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('salepage_setting') }}">SalePage Setting</a></li>
        <li class="breadcrumb-item active" aria-current="page">กลุ่มย่อย (หมวด &gt; กลุ่ม)</li>
    </ol>
</nav>
@endsection
@section('content')
<div class="gp-head intro-y mt-5">
    <h2>กลุ่มย่อย SalePage</h2>
    <p>จัดหน้าขายเป็นลำดับ <b>หมวดสินค้า &gt; กลุ่มย่อย &gt; SalePage</b> เช่น หมวดสุขภาพ &gt; กาแฟ 39 &gt; Sale 1, Sale 2 · หมวดมาจาก Dataset หมวดสินค้า ส่วนกลุ่มย่อยเพิ่มได้ในแต่ละหมวดด้านล่าง แล้วไปเลือกกลุ่มที่หน้าแก้ไขของแต่ละ SalePage</p>
    @if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">{{ session('error') }}</div>@endif
</div>

<div class="gp-kpis">
    <div class="gp-kpi"><b>{{ count($categories) }}</b><span>หมวดสินค้า</span></div>
    <div class="gp-kpi"><b>{{ $totalGroups }}</b><span>กลุ่มย่อยทั้งหมด</span></div>
    <div class="gp-kpi"><b>{{ $grouped }}</b><span>SalePage ที่จัดกลุ่มแล้ว</span></div>
    <div class="gp-kpi"><b>{{ $ungrouped->count() }}</b><span>ยังไม่จัดกลุ่ม</span></div>
</div>

<div class="gp-grid">
    @foreach($categories as $c)
        @php $gs = $groups[$c['id']] ?? collect(); @endphp
        <div class="gp-cat">
            <div class="gp-cat-h">
                <div class="gp-cat-ic"><i data-lucide="folder"></i></div>
                <div><b>{{ $c['name'] }}</b><small>{{ $gs->count() }} กลุ่มย่อย</small></div>
            </div>
            <div class="gp-body">
                @forelse($gs as $g)
                    @php $ps = $pages[$g->id] ?? collect(); @endphp
                    <div class="gp-g">
                        <form class="gp-row" method="post" action="{{ route('salepage_group.update', $g->id) }}">
                            @csrf
                            <i data-lucide="corner-down-right" class="ic"></i>
                            <input name="name" class="nm" maxlength="100" value="{{ $g->name }}" title="แก้ชื่อกลุ่ม">
                            <input name="sort" class="form-control so" type="number" min="0" value="{{ $g->sort }}" title="ลำดับ">
                            <label class="gp-sw"><input type="checkbox" name="is_active" value="1" {{ $g->is_active ? 'checked' : '' }}> ใช้งาน</label>
                            <button class="gp-ib save" title="บันทึก"><i data-lucide="check"></i></button>
                            <button type="button" class="gp-ib del js-del" title="ลบกลุ่ม" data-name="{{ $g->name }}" data-url="{{ route('salepage_group.delete', $g->id) }}"><i data-lucide="trash-2"></i></button>
                        </form>
                        @if($ps->count())
                            <div class="gp-pages">@foreach($ps as $p)<a class="gp-chip" href="{{ route('salepage_setting.edit', $p->id) }}"><i class="{{ $p->status }}"></i>{{ $p->name }}</a>@endforeach</div>
                        @else
                            <div class="gp-none">ยังไม่มี SalePage ในกลุ่มนี้</div>
                        @endif
                    </div>
                @empty
                    <div class="gp-empty">ยังไม่มีกลุ่มย่อยในหมวดนี้</div>
                @endforelse
            </div>
            <form class="gp-add" method="post" action="{{ route('salepage_group.store') }}">
                @csrf
                <input type="hidden" name="category_id" value="{{ $c['id'] }}">
                <input name="name" class="form-control" maxlength="100" placeholder="เพิ่มกลุ่มย่อยใหม่ เช่น กาแฟ 39" required>
                <button class="btn btn-primary"><i data-lucide="plus" class="w-4 h-4 mr-1"></i> เพิ่ม</button>
            </form>
        </div>
    @endforeach
</div>

@if($ungrouped->count())
<div class="gp-un">
    <b>ยังไม่จัดกลุ่ม ({{ $ungrouped->count() }})</b> <span class="text-slate-500 text-xs">— เปิดเพื่อเลือกหมวดและกลุ่ม</span>
    <div class="gp-pages">@foreach($ungrouped as $p)<a class="gp-chip" href="{{ route('salepage_setting.edit', $p->id) }}"><i class="{{ $p->status }}"></i>{{ $p->name }}</a>@endforeach</div>
</div>
@endif
<form id="delForm" method="post" style="display:none">@csrf</form>
@endsection
@section('script')
<script>
document.querySelectorAll('.js-del').forEach(function (b) { b.addEventListener('click', function () {
    Swal.fire({ icon: 'warning', title: 'ลบกลุ่ม "' + b.dataset.name + '"?', text: 'SalePage ในกลุ่มนี้จะไม่ถูกลบ แค่กลับไปเป็นยังไม่จัดกลุ่ม',
        showCancelButton: true, confirmButtonText: 'ลบกลุ่ม', cancelButtonText: 'ยกเลิก', reverseButtons: true, confirmButtonColor: '#dc2626', cancelButtonColor: '#64748b',
        customClass: { confirmButton: 'sp-danger', cancelButton: 'sp-cancel' } })
      .then(function (r) { if (r.isConfirmed) { var f = document.getElementById('delForm'); f.action = b.dataset.url; f.submit(); } });
}); });
if (window.lucide) lucide.createIcons();
</script>
@endsection
