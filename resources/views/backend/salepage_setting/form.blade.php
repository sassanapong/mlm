@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<link rel="stylesheet" href="{{ asset('backend/dist/summernote-0.8.18-dist/summernote-lite.min.css') }}">
<style>
    .pg-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem; margin-top:.5rem; }
    .pg-head h2 { font-size:1.25rem; font-weight:700; color:#0f172a; min-width:0; }
    .pg-actions { display:flex; gap:.5rem; margin-left:auto; flex-shrink:0; }
    .sp-tab { cursor: pointer; padding: .7rem 1.1rem; border-bottom: 2px solid transparent; color: #64748b; white-space: nowrap; }
    .sp-tab.active { border-color: rgb(var(--color-primary)); color: rgb(var(--color-primary)); font-weight: 600; }
    .sp-pane { display: none; } .sp-pane.active { display: block; }

    /* blocks */
    .blk { border: 1px solid #e2e8f0; border-radius: .6rem; background: #fff; transition: box-shadow .15s; }
    .blk.dragging { opacity: .4; }
    .blk.over { box-shadow: 0 -3px 0 0 rgb(var(--color-primary)); }
    .blk-head { display: flex; align-items: center; gap: .5rem; padding: .6rem .75rem; border-bottom: 1px solid #f1f5f9; }
    .blk-handle { cursor: grab; color: #94a3b8; padding: .15rem; }
    .blk-handle:active { cursor: grabbing; }
    .blk-body { padding: .75rem; }
    .blk-type { font-size: .72rem; padding: .1rem .5rem; border-radius: 999px; background: #f1f5f9; color: #475569; }
    .blk.fixed { background: #fffbeb; border-color: #fcd34d; }
    .note-editor.note-frame { border-color: #e2e8f0; }

    /* offer cards */
    .ocard { border: 1px solid #e2e8f0; border-radius: .75rem; background: #fff; }
    .ocard.off { opacity: .55; }
    .ocard-head { display: flex; align-items: center; gap: .75rem; padding: .75rem 1rem; border-bottom: 1px solid #f1f5f9; background: #f8fafc; border-radius: .75rem .75rem 0 0; }
    .ocard-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 1rem; padding: 1rem; }
    .ocard-grid > .c12 { grid-column: span 12 / span 12; } .ocard-grid > .c6 { grid-column: span 6 / span 6; }
    @media (min-width: 1024px) { .ocard-grid > .l6 { grid-column: span 6 / span 6; } .ocard-grid > .l3 { grid-column: span 3 / span 3; } }
    .seg { display: inline-flex; border: 1px solid #cbd5e1; border-radius: .5rem; overflow: hidden; }
    .seg button { padding: .4rem .8rem; font-size: .85rem; background: #fff; color: #475569; border-right: 1px solid #e2e8f0; }
    .seg button:last-child { border-right: 0; }
    .seg button.on { background: rgb(var(--color-primary)); color: #fff; }
    .pill { display: inline-block; padding: .2rem .65rem; border-radius: 999px; font-size: .8rem; font-weight: 600; }
    .pill.ok { background: #dcfce7; color: #15803d; } .pill.bad { background: #fee2e2; color: #b91c1c; } .pill.zero { background: #f1f5f9; color: #64748b; }

    /* phone preview (ธีมเดียวกับต้นแบบลูกค้า: ม่วงเข้ม/ทอง) */
    .phone-wrap { position: sticky; top: 1rem; }
    .phone { width: 320px; margin: 0 auto; border: 9px solid #1e293b; border-radius: 34px; overflow: hidden; background: #fff; box-shadow: 0 20px 40px -12px rgba(0,0,0,.35); }
    .phone-screen { height: 560px; overflow-y: auto; scrollbar-width: thin; background: #fbf8ff; }
    .pv-head { position: sticky; top: 0; z-index: 2; display: flex; justify-content: space-between; align-items: center; background: #2a1740; color: #fff; padding: .55rem .8rem; font-weight: 700; font-size: 13px; }
    .pv-cta { background: #f2c879; color: #3b2300; font-size: 11px; padding: .25rem .6rem; border-radius: .5rem; font-weight: 700; }
    .pv-video { background: linear-gradient(135deg, #2a1740, #4b2a7a); color: #fff; text-align: center; padding: 2.4rem 1rem; font-size: 12px; }
    .pv-play { width: 38px; height: 38px; border-radius: 50%; background: rgba(255,255,255,.2); margin: 0 auto .5rem; display: flex; align-items: center; justify-content: center; }
    .pv-text { padding: .9rem; font-size: 12px; color: #374151; }
    .pv-text h4 { font-size: 15px; font-weight: 800; color: #2a1740; margin-bottom: .4rem; }
    .pv-text .body { background: #fff; border: 1px solid #e6d3a3; border-radius: .6rem; padding: .7rem; }
    .pv-slide { margin: .5rem .9rem; height: 130px; border-radius: .7rem; background: linear-gradient(135deg, #e9d8ff, #fbe9c4); display: flex; align-items: center; justify-content: center; color: #6b5a86; font-size: 12px; position: relative; }
    .pv-dots { position: absolute; bottom: 6px; display: flex; gap: 4px; } .pv-dots i { width: 6px; height: 6px; border-radius: 50%; background: #2a1740; opacity: .25; } .pv-dots i:first-child { opacity: 1; }
    .pv-offers { padding: .9rem; } .pv-offers h4 { font-size: 14px; font-weight: 800; color: #2a1740; margin-bottom: .5rem; }
    .pv-offer { border: 2px solid #e5e7eb; border-radius: .7rem; background: #fff; padding: .55rem .7rem; margin-bottom: .5rem; font-size: 11px; position: relative; }
    .pv-offer.hot { border-color: #f59e0b; background: #fffbeb; }
    .pv-offer .tag { position: absolute; top: -8px; right: 8px; background: #f59e0b; color: #fff; font-size: 10px; padding: .05rem .5rem; border-radius: 999px; font-weight: 700; }
    .pv-price { font-size: 17px; font-weight: 800; color: #2a1740; }
    .pv-buy { display: block; text-align: center; margin-top: .4rem; background: #2a1740; color: #fff; border-radius: .5rem; padding: .35rem; font-weight: 700; }
    .pv-guar { margin: .9rem; padding: .8rem; border-radius: .7rem; background: #2a1740; color: #fff; font-size: 12px; }
    .pv-guar b { color: #f2c879; display: block; margin-bottom: .2rem; font-size: 13px; }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('salepage_setting') }}">SalePage Setting</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $mode === 'create' ? 'เพิ่ม SalePage' : 'แก้ไข SalePage' }}</li>
    </ol>
</nav>
@endsection
@section('content')
<div class="alert alert-warning-soft show flex items-center mb-4 mt-4" role="alert">
    <i data-lucide="alert-triangle" class="w-5 h-5 mr-2"></i>
    MOCKUP — ปุ่มบันทึกยังไม่ทำงาน ข้อมูลทั้งหมดเป็นตัวอย่าง
</div>

<div class="pg-head intro-y">
    <h2>{{ $mode === 'create' ? 'เพิ่ม SalePage ใหม่' : 'แก้ไข: ' . $page['name'] }}</h2>
    <div class="pg-actions">
        <a href="{{ route('salepage_setting') }}" class="btn btn-outline-secondary">ยกเลิก</a>
        <button type="button" class="btn btn-outline-primary" onclick="toast('MOCKUP: บันทึกฉบับร่างแล้ว')">บันทึกฉบับร่าง</button>
        <button type="button" class="btn btn-primary" onclick="toast('MOCKUP: เผยแพร่แล้ว')">บันทึกและเผยแพร่</button>
    </div>
</div>

<div class="grid grid-cols-12 gap-5 mt-5">
    {{-- ซ้าย: ฟอร์ม --}}
    <div class="col-span-12 xl:col-span-8">
        <div class="intro-y box">
            <div class="flex border-b border-slate-200/60 px-3 overflow-x-auto">
                <div class="sp-tab active" data-t="t1">1. ข้อมูลทั่วไป</div>
                <div class="sp-tab" data-t="t2">2. เนื้อหาหน้า</div>
                <div class="sp-tab" data-t="t3">3. เซตโปรโมชัน</div>
                <div class="sp-tab" data-t="t4">4. ลิงก์ &amp; Affiliate</div>
            </div>

            {{-- TAB 1 --}}
            <div class="sp-pane active p-5" id="t1">
                <div class="grid grid-cols-12 gap-5">
                    <div class="col-span-12 lg:col-span-7">
                        <label class="form-label">ชื่อ SalePage (ภายใน)</label>
                        <input type="text" class="form-control" id="f-name" value="{{ $page['name'] ?? '' }}" placeholder="เช่น Peem Coffee Plus 39 in 1">
                        <label class="form-label mt-4">Slug (ลิงก์) <span class="text-slate-400 text-xs">— ตั้งแล้วแก้ไม่ได้หลังเผยแพร่ เพราะลิงก์ถูกแปะใน Line OA</span></label>
                        <div class="flex"><span class="px-3 py-2 bg-slate-100 border rounded-l text-slate-500">/sp/</span>
                            <input type="text" class="form-control rounded-l-none" value="{{ $page['slug'] ?? '' }}" placeholder="peem-coffee-plus"></div>
                        <label class="form-label mt-4">ข้อความบนปุ่ม CTA (มุมขวาบนของหน้า)</label>
                        <input type="text" class="form-control" id="f-cta" value="ดูโปรโมชัน">
                        <div class="grid grid-cols-2 gap-4 mt-4">
                            <div><label class="form-label">เริ่มเผยแพร่</label><input type="date" class="form-control"></div>
                            <div><label class="form-label">สิ้นสุด (ไม่ใส่ = ไม่จำกัด)</label><input type="date" class="form-control"></div>
                        </div>
                        <label class="form-label mt-4">สถานะ</label>
                        <select class="form-select w-56"><option>ฉบับร่าง</option><option {{ ($page['status'] ?? '') === 'active' ? 'selected' : '' }}>เปิดใช้งาน</option><option>ปิดใช้งาน</option></select>
                    </div>
                    <div class="col-span-12 lg:col-span-5">
                        <label class="form-label">รูปแชร์ (og:image) — แสดงตอนแชร์ใน Line/Facebook</label>
                        <div class="border-2 border-dashed rounded-md p-8 text-center text-slate-400"><i data-lucide="image" class="w-8 h-8 mx-auto mb-2"></i>ลากรูปมาวาง หรือคลิกเลือก</div>
                        <div class="text-xs mt-2" style="color:#dc2626">* ขนาดรูปที่แนะนำ 1200 × 630 px (อัตราส่วน 1.91:1) ไฟล์ JPG หรือ PNG ขนาดไม่เกิน 1 MB</div>
                        <label class="form-label mt-4">ข้อความแชร์ (og:title)</label>
                        <input type="text" class="form-control" value="Peem Coffee Plus 39 in 1 โปรพิเศษสั่งวันนี้">
                    </div>
                </div>
            </div>

            {{-- TAB 2 --}}
            <div class="sp-pane p-5" id="t2">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div><div class="font-medium">บล็อกเนื้อหา</div><div class="text-xs text-slate-500">จับที่ไอคอน <i data-lucide="grip-vertical" class="w-3 h-3 inline"></i> แล้วลากเพื่อเรียงลำดับ — ตัวอย่างมือถือด้านขวาอัปเดตทันที</div></div>
                    <div class="flex gap-2">
                        <select id="addBlockType" class="form-select w-40"><option value="text">ข้อความ</option><option value="video">วิดีโอ</option><option value="carousel">สไลด์รูป</option><option value="guarantee">รับประกัน</option></select>
                        <button type="button" class="btn btn-primary" onclick="addBlock($('#addBlockType').val())"><i data-lucide="plus" class="w-4 h-4 mr-1"></i> เพิ่มบล็อก</button>
                    </div>
                </div>
                <div id="blocks" class="space-y-3"></div>
            </div>

            {{-- TAB 3 --}}
            <div class="sp-pane p-5" id="t3">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div><div class="font-medium">เซตโปรโมชัน</div><div class="text-xs text-slate-500">ราคาปลีกดึงจากสินค้าอัตโนมัติ — ราคาเซตตั้งเองได้ ระบบคำนวณส่วนลดให้</div></div>
                    <button type="button" class="btn btn-primary" onclick="addOffer()"><i data-lucide="plus" class="w-4 h-4 mr-1"></i> เพิ่มเซต</button>
                </div>
                <div id="offers" class="space-y-4"></div>
                <div class="mt-4 p-3 bg-slate-50 rounded text-xs text-slate-500">
                    <b>กติกา:</b> ราคาจริงคำนวณฝั่งเซิร์ฟเวอร์จาก offer_id · ตอนสร้างออเดอร์จะเก็บ snapshot (ราคาเซต/ปลีก/ค่าส่ง) ·
                    ตัดสต็อกตามสินค้าในเซต · เซตนี้แยกจากโปร STAR (promo_type) โดยสิ้นเชิง
                </div>
            </div>

            {{-- TAB 4 --}}
            <div class="sp-pane p-5" id="t4">
                <div class="grid grid-cols-12 gap-5">
                    <div class="col-span-12 lg:col-span-7">
                        <label class="form-label">ลิงก์สาธารณะ</label>
                        <div class="flex"><input class="form-control" readonly value="http://localhost:8080/sp/{{ $page['slug'] ?? 'your-slug' }}"><button class="btn btn-outline-secondary ml-2" type="button" onclick="toast('คัดลอกลิงก์แล้ว')">คัดลอก</button></div>
                        <label class="form-label mt-4">รูปแบบลิงก์ Affiliate (สมาชิกแต่ละคน)</label>
                        <div class="p-3 bg-slate-50 rounded text-sm"><code>/sp/{{ $page['slug'] ?? 'your-slug' }}?ref=<span class="text-primary">รหัสสมาชิก</span></code>
                            <div class="text-xs text-slate-500 mt-1">ระบบบันทึกรหัสผู้แชร์ลงออเดอร์ เพื่อใช้คำนวณโบนัส (ขั้นถัดไป)</div></div>
                        <div class="mt-4"><a class="btn btn-outline-primary" target="_blank" href="/sp/{{ $page['slug'] ?? 'peem-coffee-plus' }}?ref=0534768">ดูหน้า SalePage (ตัวอย่าง) <i data-lucide="external-link" class="w-4 h-4 ml-2"></i></a></div>
                        <label class="form-label mt-4">ตัวอย่างลิงก์ของสมาชิก 0534768</label>
                        <input class="form-control" readonly value="http://localhost:8080/sp/{{ $page['slug'] ?? 'your-slug' }}?ref=0534768">
                    </div>
                    <div class="col-span-12 lg:col-span-5">
                        <label class="form-label">QR Code (สำหรับไวนิล/แผ่นพับ)</label>
                        <div class="w-40 h-40 border rounded flex items-center justify-center text-slate-400">QR</div>
                        <div class="text-xs text-slate-500 mt-2">ขั้นแรกใช้ลิงก์กลาง · ขั้นถัดไปสร้าง QR ต่อสมาชิก</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ขวา: ตัวอย่างมือถือ (อยู่ทุกแท็บ) --}}
    <div class="col-span-12 xl:col-span-4 intro-y">
        <div class="phone-wrap">
            <div class="text-center text-slate-500 text-xs mb-2">ตัวอย่างบนมือถือ (อัปเดตสด)</div>
            <div class="phone"><div class="phone-screen" id="pv"></div></div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script src="{{ asset('backend/dist/summernote-0.8.18-dist/summernote-lite.min.js') }}"></script>
<script>
const PRODUCTS = @json($products);
const baht = n => Number(n).toLocaleString('th-TH');
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function refreshIcons(){ if (window.lucide && lucide.icons) lucide.createIcons({icons: lucide.icons, nameAttr: 'data-lucide'}); }
function toast(m){ if (window.Swal) Swal.fire({toast:true, position:'top-end', timer:1800, showConfirmButton:false, icon:'info', title:m}); else alert(m); }

/* ───────── บล็อกเนื้อหา ───────── */
const BLOCK_META = {
  video:{label:'วิดีโอ', icon:'video'}, text:{label:'ข้อความ', icon:'type'},
  carousel:{label:'สไลด์รูป', icon:'image'}, guarantee:{label:'รับประกัน', icon:'shield-check'}
};
function blockBody(type, d){
  if (type==='video') return `<label class="form-label text-xs">ลิงก์วิดีโอ</label><input class="form-control b-url" value="${esc(d.url)}" placeholder="https://youtu.be/...">`;
  if (type==='carousel') return `<div class="text-xs text-slate-500 mb-2">รูปสไลด์ (ลากเรียงได้ในเวอร์ชันจริง)</div><div class="flex gap-2 overflow-x-auto b-thumbs">${Array.from({length:d.n||6},(_,i)=>`<div class="w-16 h-16 bg-slate-200 rounded flex items-center justify-center text-xs text-slate-500 shrink-0">${i+1}</div>`).join('')}<button type="button" class="w-16 h-16 border-2 border-dashed rounded text-slate-400 shrink-0 b-addimg">+</button></div>`;
  return `<label class="form-label text-xs">หัวข้อ</label><input class="form-control b-title mb-2" value="${esc(d.title)}"><textarea class="b-sn">${d.body||''}</textarea>`;
}
function addBlock(type, d){
  d = d || {}; const m = BLOCK_META[type];
  const el = document.createElement('div');
  el.className = 'blk'; el.dataset.type = type;
  el.innerHTML = `<div class="blk-head">
      <span class="blk-handle" draggable="true"><i data-lucide="grip-vertical" class="w-5 h-5"></i></span>
      <i data-lucide="${m.icon}" class="w-4 h-4 text-slate-500"></i><span class="font-medium">${m.label}</span>
      <span class="ml-auto flex items-center gap-1">
        <button type="button" class="p-1 text-slate-400 hover:text-slate-700 b-up" title="ขึ้น"><i data-lucide="chevron-up" class="w-4 h-4"></i></button>
        <button type="button" class="p-1 text-slate-400 hover:text-slate-700 b-down" title="ลง"><i data-lucide="chevron-down" class="w-4 h-4"></i></button>
        <button type="button" class="p-1 text-danger b-del" title="ลบ"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
      </span></div>
    <div class="blk-body">${blockBody(type, d)}</div>`;
  document.getElementById('blocks').appendChild(el);
  const sn = el.querySelector('.b-sn');
  if (sn && $.fn.summernote) $(sn).summernote({height:110, toolbar:[['style',['bold','italic']],['para',['ul','paragraph']],['insert',['link']]], callbacks:{onChange: renderPreview}});
  refreshIcons(); renderPreview();
  return el;
}
$('#blocks').on('click', '.b-del', function(){ $(this).closest('.blk').remove(); renderPreview(); })
  .on('click', '.b-up', function(){ const b=$(this).closest('.blk'); b.prev().before(b); renderPreview(); })
  .on('click', '.b-down', function(){ const b=$(this).closest('.blk'); b.next().after(b); renderPreview(); })
  .on('click', '.b-addimg', function(){ const t=$(this).closest('.b-thumbs'); $(this).before(`<div class="w-16 h-16 bg-slate-200 rounded flex items-center justify-center text-xs text-slate-500 shrink-0">${t.children().length}</div>`); renderPreview(); })
  .on('input', 'input,textarea', renderPreview);

/* ลากเรียงลำดับ (HTML5 drag & drop จับที่ handle) */
let dragEl = null;
document.getElementById('blocks').addEventListener('dragstart', e => {
  const h = e.target.closest('.blk-handle'); if (!h) return;
  dragEl = h.closest('.blk'); dragEl.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move';
  try { e.dataTransfer.setDragImage(dragEl, 20, 20); } catch(_){}
});
document.getElementById('blocks').addEventListener('dragover', e => {
  if (!dragEl) return; e.preventDefault();
  const over = e.target.closest('.blk'); document.querySelectorAll('.blk.over').forEach(x=>x.classList.remove('over'));
  if (over && over !== dragEl) over.classList.add('over');
});
document.getElementById('blocks').addEventListener('drop', e => {
  if (!dragEl) return; e.preventDefault();
  const over = e.target.closest('.blk'); if (over && over !== dragEl) over.before(dragEl);
});
document.getElementById('blocks').addEventListener('dragend', () => {
  document.querySelectorAll('.blk').forEach(x=>x.classList.remove('dragging','over')); dragEl = null; renderPreview();
});

/* ───────── เซตโปรโมชัน (การ์ด) ───────── */
const SEED = [
  {name:'ชุด A', pid:101, qty:1, price:350, ship:'flat', badge:'', on:true},
  {name:'ชุด B', pid:101, qty:2, price:600, ship:'flat', badge:'ขายดี', on:true},
  {name:'ชุดสุดคุ้ม', pid:101, qty:4, price:950, ship:'free', badge:'สุดคุ้ม', on:true},
];
const prodOpts = sel => PRODUCTS.map(p=>`<option value="${p.id}" ${p.id==sel?'selected':''}>${esc(p.name)} (฿${baht(p.retail)})</option>`).join('');
function addOffer(o){
  o = (o && o.name) ? o : {name:'ชุดใหม่', pid:101, qty:1, price:350, ship:'flat', badge:'', on:true};
  const c = document.createElement('div'); c.className = 'ocard'; c.dataset.ship = o.ship;
  c.innerHTML = `
   <div class="ocard-head">
     <label class="flex items-center gap-2 mb-0"><input type="checkbox" class="form-check-input o-on" ${o.on?'checked':''}><span class="text-xs text-slate-500">แสดง</span></label>
     <input class="form-control o-name font-medium" style="max-width:220px" value="${esc(o.name)}" placeholder="ชื่อเซต">
     <input class="form-control o-badge" style="max-width:130px" value="${esc(o.badge)}" placeholder="ป้าย เช่น ขายดี">
     <span class="ml-auto o-pill"></span>
     <button type="button" class="p-1 text-danger o-del" title="ลบเซต"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
   </div>
   <div class="ocard-grid">
     <div class="c12 l6">
       <label class="form-label text-xs">สินค้า</label><select class="form-select o-pid">${prodOpts(o.pid)}</select></div>
     <div class="c6 l3">
       <label class="form-label text-xs">จำนวน (ชิ้น)</label><input type="number" min="1" class="form-control o-qty" value="${o.qty}"></div>
     <div class="c6 l3">
       <label class="form-label text-xs">ราคาปลีกรวม (ดึงจากสินค้า)</label><div class="form-control bg-slate-50 o-retail"></div></div>
     <div class="c6 l3">
       <label class="form-label text-xs">ราคาเซต (฿)</label><input type="number" min="0" class="form-control o-price" value="${o.price}"></div>
     <div class="c6 l3">
       <label class="form-label text-xs">ส่วนลดเทียบปลีก</label><div class="form-control bg-slate-50 o-disc"></div></div>
     <div class="c12 l6">
       <label class="form-label text-xs">ค่าจัดส่งของเซตนี้ (ตั้งตามโปร ไม่ใช้สูตรเดิม)</label>
       <div class="flex items-center gap-3 flex-wrap">
         <div class="seg o-seg"><button type="button" data-v="flat">เก็บค่าส่ง</button><button type="button" data-v="free">ส่งฟรี</button></div>
         <input type="number" min="0" class="form-control o-flat" style="width:110px" value="50" placeholder="฿"><span class="o-flatlbl text-slate-500 text-sm">บาท / ออเดอร์</span>
       </div></div>
   </div>`;
  document.getElementById('offers').appendChild(c);
  refreshIcons(); recalc();
}
$('#offers').on('input change', 'input,select', recalc)
  .on('click', '.o-del', function(){ $(this).closest('.ocard').remove(); recalc(); })
  .on('click', '.o-seg button', function(){ const c=$(this).closest('.ocard'); c[0].dataset.ship=this.dataset.v; recalc(); });

function offersData(){
  return [...document.querySelectorAll('#offers .ocard')].map(c=>{
    const p = PRODUCTS.find(x=>x.id==c.querySelector('.o-pid').value);
    const qty = +c.querySelector('.o-qty').value||0, price = +c.querySelector('.o-price').value||0;
    return {c, p, qty, price, retail:p.retail*qty, name:c.querySelector('.o-name').value, badge:c.querySelector('.o-badge').value,
            on:c.querySelector('.o-on').checked, ship:c.dataset.ship, flat:+c.querySelector('.o-flat').value||0};
  });
}
function shipText(o){ return o.ship==='free' ? 'ส่งฟรี!' : `+ ค่าจัดส่ง ${baht(o.flat)} ฿`; }
function recalc(){
  offersData().forEach(o=>{
    const disc = o.retail - o.price, pct = o.retail ? Math.round(disc/o.retail*100) : 0;
    o.c.classList.toggle('off', !o.on);
    o.c.querySelector('.o-retail').textContent = '฿'+baht(o.retail);
    o.c.querySelector('.o-disc').innerHTML = disc>0 ? `<span class="text-success font-medium">−฿${baht(disc)} (${pct}%)</span>` : disc===0 ? '<span class="text-slate-400">ไม่มีส่วนลด</span>' : '<span class="text-danger font-medium">แพงกว่าปลีก!</span>';
    o.c.querySelector('.o-pill').innerHTML = disc<0 ? '<span class="pill bad">ราคาสูงกว่าปลีก</span>' : disc>0 ? `<span class="pill ok">ลด ${pct}%</span>` : '<span class="pill zero">ราคาปลีก</span>';
    o.c.querySelectorAll('.o-seg button').forEach(b=>b.classList.toggle('on', b.dataset.v===o.ship));
    o.c.querySelector('.o-flat').style.display = o.ship==='flat' ? '' : 'none'; o.c.querySelector('.o-flatlbl').style.display = o.ship==='flat' ? '' : 'none';
  });
  renderPreview();
}

/* ───────── ตัวอย่างมือถือ ───────── */
function renderPreview(){
  const pv = document.getElementById('pv'); if (!pv) return;
  let h = `<div class="pv-head"><span>Peem Coffee Plus</span><span class="pv-cta">${esc(document.getElementById('f-cta').value||'ดูโปรโมชัน')}</span></div>`;
  const list = offersData().filter(o=>o.on);
  const offersHtml = `<div class="pv-offers"><h4>โปรโมชัน Peem Coffee Plus</h4>` + (list.length ? list.map(o=>`<div class="pv-offer ${o.badge?'hot':''}">${o.badge?`<span class="tag">${esc(o.badge)}</span>`:''}<div><b>${esc(o.name)}</b> · ${o.qty} ห่อ</div><div><span class="pv-price">${baht(o.price)} บาท</span> ${o.retail>o.price?`<s class="text-slate-400">${baht(o.retail)}</s>`:''} <span class="text-slate-500">${shipText(o)}</span></div><span class="pv-buy">สั่งซื้อ</span></div>`).join('') : '<div class="text-slate-400 text-xs">ยังไม่มีเซตที่แสดง</div>') + `</div>`;
  let offersDone = false;
  document.querySelectorAll('#blocks .blk').forEach(b=>{
    const t = b.dataset.type;
    if (t==='guarantee' && !offersDone){ h += offersHtml; offersDone = true; }
    if (t==='video') h += `<div class="pv-video"><div class="pv-play">▶</div>${esc(b.querySelector('.b-url')?.value ? 'วิดีโอเปิดหน้า' : 'ยังไม่ได้ใส่ลิงก์วิดีโอ')}</div>`;
    else if (t==='text'){ const sn=b.querySelector('.b-sn'); const body = $.fn.summernote && sn ? $(sn).summernote('code') : (sn?.value||''); h += `<div class="pv-text"><h4>${esc(b.querySelector('.b-title')?.value)}</h4><div class="body">${body}</div></div>`; }
    else if (t==='carousel'){ const n=b.querySelectorAll('.b-thumbs > div').length; h += `<div class="pv-slide">สไลด์รูป 1/${n}<div class="pv-dots">${'<i></i>'.repeat(Math.min(n,6))}</div></div>`; }
    else if (t==='guarantee'){ const sn=b.querySelector('.b-sn'); const body = $.fn.summernote && sn ? $(sn).summernote('code') : (sn?.value||''); h += `<div class="pv-guar"><b>${esc(b.querySelector('.b-title')?.value)}</b>${body}</div>`; }
  });
  if (!offersDone) h += offersHtml;
  pv.innerHTML = h;
}
document.getElementById('f-cta').addEventListener('input', renderPreview);

/* ───────── แท็บ + เริ่มต้น ───────── */
document.querySelectorAll('.sp-tab').forEach(t=>t.addEventListener('click',()=>{
  document.querySelectorAll('.sp-tab,.sp-pane').forEach(e=>e.classList.remove('active'));
  t.classList.add('active'); document.getElementById(t.dataset.t).classList.add('active');
}));

@if ($mode === 'edit')
addBlock('video', {url:'https://youtu.be/xxxxxxxx'});
addBlock('text', {title:'มารู้จักโรคไม่ติดต่อเรื้อรัง (NCDs)', body:'<p>วันนี้คุณอาจรู้สึกสบายดี แต่จำได้ไหมว่าวัดความดันหรือตรวจน้ำตาลในเลือดครั้งล่าสุดเมื่อไหร่?</p>'});
addBlock('carousel', {n:6});
addBlock('guarantee', {title:'ท้าให้ลอง เห็นผลเมื่อใช้อย่างต่อเนื่อง', body:'<p>ยินดีคืนเงินเต็มจำนวน หากใช้แล้วไม่พอใจ</p>'});
SEED.forEach(o => addOffer(o));
@else
addBlock('video', {url:''}); addOffer();
@endif
refreshIcons(); renderPreview();
</script>
@endsection
