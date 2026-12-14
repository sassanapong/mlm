@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .gp-cat { background:#fff; border:1px solid #eef2f6; border-radius:.9rem; margin-top:1rem; overflow:hidden; box-shadow:0 1px 2px rgba(15,23,42,.05); }
    .gp-cat > .h { display:flex; align-items:center; justify-content:space-between; padding:.8rem 1.1rem; background:#f8fafc; border-bottom:1px solid #eef2f6; font-weight:700; color:#0f172a; }
    .gp-cat > .h small { color:#94a3b8; font-weight:500; }
    .gp-g { padding:.8rem 1.1rem; border-bottom:1px solid #f1f5f9; } .gp-g:last-child { border-bottom:0; }
    .gp-g form.edit { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
    .gp-g .nm { flex:1; min-width:180px; } .gp-g .so { width:70px; }
    .gp-pages { margin:.55rem 0 0 1.2rem; padding-left:.9rem; border-left:2px solid #e2e8f0; display:flex; flex-direction:column; gap:.25rem; font-size:.85rem; }
    .gp-pages a { color:#334155; } .gp-pages a:hover { color:rgb(var(--color-primary)); }
    .gp-badge { font-size:.68rem; padding:.05rem .5rem; border-radius:999px; background:#f1f5f9; color:#64748b; margin-left:.4rem; }
    .gp-empty { color:#94a3b8; font-size:.85rem; padding:.8rem 1.1rem; }
    .swal2-container { z-index:20000 !important; } .swal2-container .swal2-actions button { color:#fff !important; opacity:1 !important; border:0 !important; border-radius:.5rem !important; padding:.55rem 1.4rem !important; font-weight:600 !important; box-shadow:none !important; }
    .swal2-container .swal2-actions .sp-danger { background:#dc2626 !important; } .swal2-container .swal2-actions .sp-cancel { background:#64748b !important; }
</style>
@endsection
@section('head_text')
<h2 class="intro-y text-lg font-medium mt-0">กลุ่มย่อย SalePage</h2>
@endsection
@section('content')
<div class="intro-y mt-4">
    <h2 class="text-lg font-bold">หมวดสินค้า &gt; กลุ่มย่อย &gt; SalePage</h2>
    <p class="text-slate-500 text-sm mt-1">หมวดมาจาก Dataset หมวดสินค้าที่มีอยู่ ส่วนกลุ่มย่อย (sub lv 2) เพิ่มเองได้ เช่น หมวดสุขภาพ &gt; กาแฟ 39 &gt; Sale 1, Sale 2 — เลือกหมวดและกลุ่มของแต่ละ SalePage ที่หน้าแก้ไข SalePage</p>
    @if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">{{ session('error') }}</div>@endif

    <form method="post" action="{{ route('salepage_group.store') }}" class="box p-4 mt-4 flex flex-wrap gap-3 items-end">
        @csrf
        <div style="min-width:240px"><label class="form-label">หมวดสินค้า</label>
            <select name="category_id" class="form-select" required>
                <option value="">— เลือกหมวด —</option>
                @foreach($categories as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach
            </select></div>
        <div style="min-width:240px;flex:1"><label class="form-label">ชื่อกลุ่มย่อย (sub lv 2)</label><input name="name" class="form-control" maxlength="100" placeholder="เช่น กาแฟ 39" required></div>
        <button class="btn btn-primary">เพิ่มกลุ่มย่อย</button>
    </form>

    @foreach($categories as $c)
        @php $gs = $groups[$c['id']] ?? collect(); @endphp
        <div class="gp-cat">
            <div class="h"><span>{{ $c['name'] }}</span><small>{{ $gs->count() }} กลุ่ม</small></div>
            @forelse($gs as $g)
                <div class="gp-g">
                    <form class="edit" method="post" action="{{ route('salepage_group.update', $g->id) }}">
                        @csrf
                        <input name="name" class="form-control nm" maxlength="100" value="{{ $g->name }}">
                        <input name="sort" class="form-control so" type="number" min="0" value="{{ $g->sort }}" title="ลำดับ">
                        <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" {{ $g->is_active ? 'checked' : '' }}> ใช้งาน</label>
                        <button class="btn btn-outline-primary btn-sm">บันทึก</button>
                        <button type="button" class="btn btn-outline-danger btn-sm js-del" data-name="{{ $g->name }}" data-url="{{ route('salepage_group.delete', $g->id) }}">ลบ</button>
                    </form>
                    @php $ps = $pages[$g->id] ?? collect(); @endphp
                    <div class="gp-pages">
                        @forelse($ps as $p)<a href="{{ route('salepage_setting.edit', $p->id) }}">{{ $p->name }} <span class="gp-badge">{{ $p->status }}</span></a>@empty<span class="text-slate-400">ยังไม่มี SalePage ในกลุ่มนี้</span>@endforelse
                    </div>
                </div>
            @empty
                <div class="gp-empty">ยังไม่มีกลุ่มย่อยในหมวดนี้</div>
            @endforelse
        </div>
    @endforeach
    <form id="delForm" method="post" style="display:none">@csrf</form>
</div>
@endsection
@section('script')
<script>
document.querySelectorAll('.js-del').forEach(function (b) { b.addEventListener('click', function () {
    Swal.fire({ icon: 'warning', title: 'ลบกลุ่ม "' + b.dataset.name + '"?', text: 'SalePage ในกลุ่มนี้จะไม่ถูกลบ แค่กลับไปเป็นยังไม่จัดกลุ่ม',
        showCancelButton: true, confirmButtonText: 'ลบกลุ่ม', cancelButtonText: 'ยกเลิก', reverseButtons: true, confirmButtonColor: '#dc2626', cancelButtonColor: '#64748b',
        customClass: { confirmButton: 'sp-danger', cancelButton: 'sp-cancel' } })
      .then(function (r) { if (r.isConfirmed) { var f = document.getElementById('delForm'); f.action = b.dataset.url; f.submit(); } });
}); });
</script>
@endsection
