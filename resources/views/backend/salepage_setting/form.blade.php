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
    .thumbs { display:flex; flex-wrap:wrap; gap:.5rem; }
    .thumb { position:relative; width:72px; height:72px; border-radius:.5rem; overflow:hidden; border:1px solid #e2e8f0; background:#f1f5f9; }
    .thumb img { width:100%; height:100%; object-fit:cover; display:block; }
    .thumb button { position:absolute; top:2px; right:2px; width:20px; height:20px; border-radius:50%; background:rgba(15,23,42,.75); color:#fff; font-size:12px; line-height:1; }
    .thumb-add { width:72px; height:72px; border:2px dashed #cbd5e1; border-radius:.5rem; display:flex; align-items:center; justify-content:center; color:#94a3b8; cursor:pointer; font-size:1.4rem; }
    .oimg { width:84px; height:84px; border-radius:.6rem; border:1px dashed #cbd5e1; background:#f8fafc; display:flex; align-items:center; justify-content:center; overflow:hidden; color:#94a3b8; flex-shrink:0; font-size:.7rem; text-align:center; }
    .oimg img { width:100%; height:100%; object-fit:cover; display:block; }
    .pv-offer .pv-row { display:flex; gap:.6rem; } .pv-offer .pv-row img { width:56px; height:56px; border-radius:.5rem; object-fit:cover; flex-shrink:0; }
    .pill { display: inline-block; padding: .2rem .65rem; border-radius: 999px; font-size: .8rem; font-weight: 600; }
    .pill.ok { background: #dcfce7; color: #15803d; } .pill.bad { background: #fee2e2; color: #b91c1c; } .pill.zero { background: #f1f5f9; color: #64748b; }

    /* phone preview (ธีมเดียวกับต้นแบบลูกค้า: ม่วงเข้ม/ทอง) */
    .phone-wrap { position: sticky; top: 1rem; }
    .phone { width: 320px; margin: 0 0 0 auto; border: 9px solid #1e293b; border-radius: 34px; overflow: hidden; background: #fff; box-shadow: 0 20px 40px -12px rgba(0,0,0,.35); }
    .phone-screen { height: 560px; overflow-y: auto; scrollbar-width: thin; background: #fbf8ff; }
    .pv-head { position: sticky; top: 0; z-index: 2; display: flex; justify-content: space-between; align-items: center; background: #2a1740; color: #fff; padding: .55rem .8rem; font-weight: 700; font-size: 13px; }
    .pv-cta { background: #f2c879; color: #3b2300; font-size: 11px; padding: .25rem .6rem; border-radius: .5rem; font-weight: 700; }
    .pv-video { background: linear-gradient(135deg, #2a1740, #4b2a7a); color: #fff; text-align: center; padding: 2.4rem 1rem; font-size: 12px; }
    .pv-play { width: 38px; height: 38px; border-radius: 50%; background: rgba(255,255,255,.2); margin: 0 auto .5rem; display: flex; align-items: center; justify-content: center; }
    .pv-text { padding: .9rem; font-size: 12px; color: #374151; }
    .pv-text h4 { font-size: 15px; font-weight: 800; color: #2a1740; margin-bottom: .4rem; }
    .pv-text .body { background: #fff; border: 1px solid #e6d3a3; border-radius: .6rem; padding: .7rem; }
    .pv-slide { margin: .5rem .9rem; height: 130px; border-radius: .7rem; background: linear-gradient(135deg, #e9d8ff, #fbe9c4); display: flex; align-items: center; justify-content: center; color: #6b5a86; font-size: 12px; position: relative; }
    .pv-slide img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; border-radius:.7rem; }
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
<div class="pg-head intro-y" style="margin-top:1.25rem">
    <h2>{{ $mode === 'create' ? 'เพิ่ม SalePage ใหม่' : 'แก้ไข: ' . $page['name'] }}</h2>
    <div class="pg-actions">
        <a href="{{ route('salepage_setting') }}" class="btn btn-outline-secondary">ยกเลิก</a>
        <button type="button" class="btn btn-outline-primary" id="btnDraft" onclick="saveForm('draft')">บันทึกฉบับร่าง</button>
        <button type="button" class="btn btn-primary" id="btnPub" onclick="saveForm('active')">บันทึกและเผยแพร่</button>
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
                        <input type="text" class="form-control" id="f-name" maxlength="150" placeholder="เช่น Peem Coffee Plus 39 in 1">
                        <label class="form-label mt-4">Slug (ลิงก์) <span class="text-slate-400 text-xs">— ตั้งแล้วแก้ไม่ได้หลังเผยแพร่ เพราะลิงก์ถูกแปะใน Line OA</span></label>
                        <div class="flex"><span class="px-3 py-2 bg-slate-100 border rounded-l text-slate-500">/sp/</span>
                            <input type="text" class="form-control rounded-l-none" id="f-slug" maxlength="100" placeholder="peem-coffee-plus"></div>
                        <div class="text-xs text-slate-500 mt-1" id="slugNote">ใช้ได้เฉพาะ a-z 0-9 และขีดกลาง (-)</div>
                        <div class="grid grid-cols-2 gap-4 mt-4">
                            <div><label class="form-label">หมวดสินค้า <span class="text-slate-400 text-xs">(จาก Dataset)</span></label>
                                <select class="form-select" id="f-cat"><option value="">— ไม่ระบุ —</option>@foreach($categories as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select></div>
                            <div><label class="form-label">กลุ่มย่อย <span class="text-slate-400 text-xs">(sub lv 2)</span></label>
                                <select class="form-select" id="f-grp"><option value="">— ไม่ระบุ —</option></select></div>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">เพิ่ม/แก้กลุ่มย่อยได้ที่เมนู SalePage Setting &gt; กลุ่มย่อย</div>
                        <label class="form-label mt-4">ข้อความบนปุ่ม CTA (มุมขวาบนของหน้า)</label>
                        <input type="text" class="form-control" id="f-cta" maxlength="50" value="ดูโปรโมชัน">
                        <div class="grid grid-cols-2 gap-4 mt-4">
                            <div><label class="form-label">เริ่มเผยแพร่</label><input type="date" class="form-control" id="f-start"></div>
                            <div><label class="form-label">สิ้นสุด (ไม่ใส่ = ไม่จำกัด)</label><input type="date" class="form-control" id="f-end"></div>
                        </div>
                        <label class="form-label mt-4">สถานะ</label>
                        <div><span class="pill zero" id="f-status">ฉบับร่าง</span> <span class="text-xs text-slate-500 ml-2">เปลี่ยนด้วยปุ่ม "บันทึกฉบับร่าง" / "บันทึกและเผยแพร่" ด้านบน</span></div>
                    </div>
                    <div class="col-span-12 lg:col-span-5">
                        <label class="form-label">รูปแชร์ (og:image) — แสดงตอนแชร์ใน Line/Facebook</label>
                        <label class="block border-2 border-dashed rounded-md p-4 text-center text-slate-400 cursor-pointer" id="ogDrop" style="min-height:120px">
                            <div id="ogEmpty"><i data-lucide="image" class="w-8 h-8 mx-auto mb-2"></i>คลิกเพื่อเลือกรูป</div>
                            <img id="ogPrev" style="display:none; max-height:160px; margin:0 auto; border-radius:.5rem">
                            <input type="file" id="ogFile" accept="image/jpeg,image/png,image/webp" style="display:none">
                        </label>
                        <button type="button" class="text-xs text-danger mt-1" id="ogClear" style="display:none">ลบรูป</button>
                        <div class="text-xs mt-2" style="color:#dc2626">* ขนาดรูปที่แนะนำ 1200 × 630 px (อัตราส่วน 1.91:1) ไฟล์ JPG หรือ PNG ขนาดไม่เกิน 2 MB</div>
                        <label class="form-label mt-4">ข้อความแชร์ (og:title)</label>
                        <input type="text" class="form-control" id="f-ogtitle" maxlength="150" placeholder="ข้อความที่แสดงตอนแชร์ลิงก์">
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
                <div class="text-xs text-slate-500 mb-3" style="background:#f8fafc;border-radius:.5rem;padding:.5rem .75rem">ไม่จำเป็นต้องมีเนื้อหา — จะใส่เฉพาะเซตสินค้า (แท็บเซตโปรโมชัน) อย่างเดียวก็ได้ บล็อกที่ยังว่างจะไม่ถูกบันทึก</div>
                <div id="blocks" class="space-y-3"></div>
            </div>

            {{-- TAB 3 --}}
            <div class="sp-pane p-5" id="t3">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div><div class="font-medium">เซตโปรโมชัน</div><div class="text-xs text-slate-500">ราคาปลีกดึงจากสินค้าอัตโนมัติ — ราคาเซตตั้งเองได้ ระบบคำนวณส่วนลดให้</div></div>
                    <button type="button" class="btn btn-primary" onclick="addOffer()"><i data-lucide="plus" class="w-4 h-4 mr-1"></i> เพิ่มเซต</button>
                </div>
                <div id="offers" class="space-y-4"></div>
            </div>

            {{-- TAB 4 --}}
            <div class="sp-pane p-5" id="t4">
                <div class="grid grid-cols-12 gap-5">
                    <div class="col-span-12 lg:col-span-7">
                        <label class="form-label">ลิงก์สาธารณะ</label>
                        <div class="flex"><input class="form-control" readonly id="pubLink" value=""><button class="btn btn-outline-secondary ml-2" type="button" onclick="copyLink()">คัดลอก</button></div>
                        <label class="form-label mt-4">รูปแบบลิงก์ Affiliate (สมาชิกแต่ละคน)</label>
                        <div class="p-3 bg-slate-50 rounded text-sm"><code>/sp/<span id="slugEcho">your-slug</span>?ref=<span class="text-primary">รหัสสมาชิก</span></code>
                            <div class="text-xs text-slate-500 mt-1">ระบบบันทึกรหัสผู้แชร์ลงออเดอร์ เพื่อใช้คำนวณโบนัส (ขั้นถัดไป)</div></div>
                        <div class="mt-4" id="previewWrap" style="display:none"><a class="btn btn-outline-primary" target="_blank" id="previewBtn" href="#">ดูหน้า SalePage <i data-lucide="external-link" class="w-4 h-4 ml-2"></i></a><span class="text-xs text-slate-500 ml-2">ฉบับร่าง/ปิดใช้งานดูได้เฉพาะแอดมิน (preview)</span></div>
                        <label class="form-label mt-4">ตัวอย่างลิงก์ของสมาชิก 0534768</label>
                        <input class="form-control" readonly id="refLink" value="">
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ขวา: ตัวอย่างมือถือ (อยู่ทุกแท็บ) --}}
    <div class="col-span-12 xl:col-span-4 intro-y">
        <div class="phone-wrap">
            <div class="text-right text-slate-500 text-xs mb-2" style="width:320px;margin-left:auto">ตัวอย่างบนมือถือ (อัปเดตสด)</div>
            <div class="phone"><div class="phone-screen" id="pv"></div></div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script src="{{ asset('backend/dist/summernote-0.8.18-dist/summernote-lite.min.js') }}"></script>
<script>
const PRODUCTS = @json($products);
const INITIAL = @json($initial);
const GROUPS = @json($groups);
function fillGroups(sel){
  const cat = parseInt(document.getElementById('f-cat').value) || 0, el = document.getElementById('f-grp');
  el.innerHTML = '<option value="">— ไม่ระบุ —</option>' + GROUPS.filter(g => g.category_id === cat).map(g => `<option value="${g.id}">${esc(g.name)}</option>`).join('');
  el.disabled = !cat; el.value = sel && GROUPS.some(g => g.id === sel && g.category_id === cat) ? sel : '';
}
document.getElementById('f-cat').addEventListener('change', () => fillGroups(null));
const SAVE_URL = @json($mode === 'create' ? route('salepage_setting.store') : route('salepage_setting.update', $page['id']));
const UPLOAD_URL = @json(route('salepage_setting.upload'));
const UPLOAD_VIDEO_URL = @json(route('salepage_setting.upload_video'));
const DELETE_VIDEO_URL = @json(route('salepage_setting.delete_video'));
const CSRF = @json(csrf_token());
const ORIGIN = location.origin;
const baht = n => Number(n).toLocaleString('th-TH');
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function refreshIcons(){ if (window.lucide && lucide.icons) lucide.createIcons({icons: lucide.icons, nameAttr: 'data-lucide'}); }
function toast(m, icon){ if (window.Swal) Swal.fire({toast:true, position:'top-end', timer:2200, showConfirmButton:false, icon: icon||'info', title:m}); else alert(m); }
function fail(msg){ if (window.Swal) Swal.fire({icon:'error', title:'บันทึกไม่สำเร็จ', html: esc(msg).replace(/\n/g,'<br>')}); else alert(msg); }

const STATUS_LABEL = {draft:['ฉบับร่าง','zero'], active:['เปิดใช้งาน','ok'], inactive:['ปิดใช้งาน','bad']};
let STATUS = INITIAL ? INITIAL.status : 'draft';
let PUBLISHED = INITIAL ? INITIAL.published : false;
let OG = INITIAL ? INITIAL.og_image : null;

/* ───────── อัปโหลดรูป ───────── */
async function uploadVideo(file){
  const fd = new FormData(); fd.append('file', file);
  const r = await fetch(UPLOAD_VIDEO_URL, {method:'POST', headers:{'X-CSRF-TOKEN':CSRF, 'Accept':'application/json'}, body: fd});
  const j = await r.json().catch(()=>({ok:false, message: r.status===413 ? 'ไฟล์ใหญ่เกินที่เซิร์ฟเวอร์รับได้' : 'อัปโหลดไม่สำเร็จ'}));
  if (!r.ok || !j.ok) throw new Error(j.message || 'อัปโหลดไม่สำเร็จ');
  return j.url;
}
const isUpVideo = u => /^\/salepage\/videos\/[A-Za-z0-9._-]+\.(mp4|webm)$/i.test(u || '');
function syncVdel(box){ const b = box.querySelector('.b-vdel'); if (b) b.style.display = isUpVideo(box.querySelector('.b-url').value.trim()) ? '' : 'none'; }
// ลบไฟล์จริงที่เซิร์ฟเวอร์ (ถ้าไฟล์เคยบันทึกลงหน้าแล้ว จะถูกลบตอนกดบันทึกหน้า)
function dropVideoFile(u){ if (!isUpVideo(u)) return; fetch(DELETE_VIDEO_URL, {method:'POST', headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json','Content-Type':'application/json'}, body: JSON.stringify({url:u})}).catch(()=>{}); }
$(document).on('click', '.b-vdel', function(){
  const box = this.closest('.blk-body'), url = box.querySelector('.b-url'), msg = box.querySelector('.b-vmsg');
  dropVideoFile(url.value.trim()); url.value = ''; syncVdel(box);
  msg.className = 'text-xs text-slate-500 b-vmsg'; msg.textContent = 'ลบวิดีโอแล้ว (ไฟล์จะถูกลบจริงเมื่อกดบันทึกหน้านี้ ถ้าเคยบันทึกไว้แล้ว)'; renderPreview();
});
$(document).on('input', '.b-url', function(){ syncVdel(this.closest('.blk-body')); });
$(document).on('change', '.b-vfile', async function(){
  const f = this.files[0]; if (!f) return;
  const box = this.closest('.blk-body'), msg = box.querySelector('.b-vmsg'), url = box.querySelector('.b-url');
  msg.className = 'text-xs text-slate-500 b-vmsg'; msg.textContent = 'กำลังอัปโหลด ' + f.name + ' …';
  const prev = url.value.trim();
  try { const nu = await uploadVideo(f); if (prev !== nu) dropVideoFile(prev); url.value = nu; syncVdel(box); msg.className = 'text-xs text-success b-vmsg'; msg.textContent = 'อัปโหลดแล้ว: ' + f.name; renderPreview(); }
  catch (err) { msg.className = 'text-xs text-danger b-vmsg'; msg.textContent = err.message; }
  this.value = '';
});
async function uploadImage(file){
  const fd = new FormData(); fd.append('file', file);
  const r = await fetch(UPLOAD_URL, {method:'POST', headers:{'X-CSRF-TOKEN':CSRF, 'Accept':'application/json'}, body: fd});
  const j = await r.json().catch(()=>({ok:false, message:'อัปโหลดไม่สำเร็จ'}));
  if (!r.ok || !j.ok) throw new Error(j.message || 'อัปโหลดไม่สำเร็จ');
  return j.url;
}
function setOg(url){
  OG = url || null;
  document.getElementById('ogPrev').style.display = OG ? '' : 'none';
  document.getElementById('ogPrev').src = OG || '';
  document.getElementById('ogEmpty').style.display = OG ? 'none' : '';
  document.getElementById('ogClear').style.display = OG ? '' : 'none';
}
document.getElementById('ogFile').addEventListener('change', async e => {
  const f = e.target.files[0]; if (!f) return;
  try { setOg(await uploadImage(f)); } catch (err) { fail(err.message); }
  e.target.value = '';
});
document.getElementById('ogClear').addEventListener('click', () => setOg(null));

/* ───────── บล็อกเนื้อหา ───────── */
const BLOCK_META = {
  video:{label:'วิดีโอ', icon:'video'}, text:{label:'ข้อความ', icon:'type'},
  carousel:{label:'สไลด์รูป', icon:'image'}, guarantee:{label:'รับประกัน', icon:'shield-check'}
};
const thumbHtml = u => `<div class="thumb" data-url="${esc(u)}"><img src="${esc(u)}"><button type="button" class="thumb-x" title="ลบรูป">×</button></div>`;
function blockBody(type, d){
  if (type==='video') return `<label class="form-label text-xs">ลิงก์วิดีโอ (YouTube หรือไฟล์ .mp4) หรืออัปโหลดไฟล์</label><input class="form-control b-url" value="${esc(d.url)}" placeholder="https://youtu.be/... หรืออัปโหลดไฟล์ด้านล่าง">
    <div class="mt-2 flex items-center gap-2"><label class="btn btn-outline-secondary btn-sm mb-0" style="cursor:pointer">อัปโหลดวิดีโอ (.mp4 / .webm ไม่เกิน 50 MB)<input type="file" class="b-vfile" accept="video/mp4,video/webm,.mp4,.webm" style="display:none"></label><button type="button" class="btn btn-outline-danger btn-sm b-vdel" style="display:none">ลบวิดีโอ</button><span class="text-xs text-slate-500 b-vmsg"></span></div>`;
  if (type==='carousel') return `<div class="text-xs text-slate-500 mb-2">รูปสไลด์ (JPG/PNG/WebP ไม่เกิน 2 MB ต่อรูป) — ใช้ปุ่ม ขึ้น/ลง ที่รูปไม่ได้ ให้ลบแล้วอัปโหลดตามลำดับ</div><div class="thumbs b-thumbs">${(d.images||[]).map(thumbHtml).join('')}<label class="thumb-add" title="เพิ่มรูป">+<input type="file" class="b-file" accept="image/jpeg,image/png,image/webp" multiple style="display:none"></label></div>`;
  return `<label class="form-label text-xs">หัวข้อ</label><input class="form-control b-title mb-2" maxlength="150" value="${esc(d.title)}"><textarea class="b-sn">${d.body||''}</textarea>`;
}
function addBlock(type, d){
  d = d || {}; const m = BLOCK_META[type];
  const el = document.createElement('div'); el.className = 'blk'; el.dataset.type = type;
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
  if (sn && $.fn.summernote) $(sn).summernote({height:110, toolbar:[['style',['bold','italic']],['para',['ul','paragraph']]], callbacks:{onChange: renderPreview}});
  syncVdel(el.querySelector('.blk-body')); refreshIcons(); renderPreview();
  return el;
}
$('#blocks').on('click', '.b-del', function(){ const u = this.closest('.blk').querySelector('.b-url'); if (u) dropVideoFile(u.value.trim()); $(this).closest('.blk').remove(); renderPreview(); })
  .on('click', '.b-up', function(){ const b=$(this).closest('.blk'); b.prev().before(b); renderPreview(); })
  .on('click', '.b-down', function(){ const b=$(this).closest('.blk'); b.next().after(b); renderPreview(); })
  .on('click', '.thumb-x', function(){ $(this).closest('.thumb').remove(); renderPreview(); })
  .on('input', 'input,textarea', renderPreview)
  .on('change', '.b-file', async function(){
    const box = $(this).closest('.b-thumbs'), add = $(this).closest('.thumb-add');
    for (const f of this.files) {
      try { add.before(thumbHtml(await uploadImage(f))); } catch (err) { fail(f.name + ': ' + err.message); }
    }
    this.value = ''; renderPreview();
  });

/* ลากเรียงลำดับ (HTML5 drag & drop จับที่ handle) */
let dragEl = null;
const blocksEl = document.getElementById('blocks');
blocksEl.addEventListener('dragstart', e => {
  const h = e.target.closest('.blk-handle'); if (!h) return;
  dragEl = h.closest('.blk'); dragEl.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move';
  try { e.dataTransfer.setDragImage(dragEl, 20, 20); } catch(_){}
});
blocksEl.addEventListener('dragover', e => {
  if (!dragEl) return; e.preventDefault();
  const over = e.target.closest('.blk'); document.querySelectorAll('.blk.over').forEach(x=>x.classList.remove('over'));
  if (over && over !== dragEl) over.classList.add('over');
});
blocksEl.addEventListener('drop', e => {
  if (!dragEl) return; e.preventDefault();
  const over = e.target.closest('.blk'); if (over && over !== dragEl) over.before(dragEl);
});
blocksEl.addEventListener('dragend', () => {
  document.querySelectorAll('.blk').forEach(x=>x.classList.remove('dragging','over')); dragEl = null; renderPreview();
});

// ทำความสะอาด HTML ก่อนแสดงในตัวอย่าง (ตัด script/iframe และ on* attribute) — ฝั่งเซิร์ฟเวอร์ strip_tags ซ้ำอีกชั้นตอนบันทึก
function safeHtml(html){
  const doc = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html');
  doc.querySelectorAll('script,style,iframe,object,embed,link,meta').forEach(n => n.remove());
  doc.body.querySelectorAll('*').forEach(n => [...n.attributes].forEach(a => { if (/^on/i.test(a.name) || /^\s*javascript:/i.test(a.value)) n.removeAttribute(a.name); }));
  return doc.body.innerHTML;
}
function snCode(b){ const sn=b.querySelector('.b-sn'); return safeHtml($.fn.summernote && sn ? $(sn).summernote('code') : (sn?.value||'')); }
function blocksData(){
  return [...document.querySelectorAll('#blocks .blk')].map(b => {
    const t = b.dataset.type;
    if (t==='video') return {type:t, url:b.querySelector('.b-url').value.trim()};
    if (t==='carousel') return {type:t, images:[...b.querySelectorAll('.thumb')].map(x=>x.dataset.url)};
    return {type:t, title:b.querySelector('.b-title').value.trim(), body:snCode(b)};
  });
}

/* ───────── เซตโปรโมชัน (การ์ด) ───────── */
const prodOpts = sel => PRODUCTS.map(p=>`<option value="${p.id}" ${p.id==sel?'selected':''}>${esc(p.name)} (฿${baht(p.retail)})</option>`).join('');
function addOffer(o){
  if (!PRODUCTS.length) { fail('ยังไม่มีสินค้าที่เปิดขายและตั้งราคาปลีก จึงสร้างเซตไม่ได้'); return; }
  o = (o && o.name !== undefined) ? o : {id:null, name:'ชุดใหม่', pid:PRODUCTS[0].id, qty:1, price:PRODUCTS[0].retail, ship:'flat', flat:50, badge:'', on:true};
  const c = document.createElement('div'); c.className = 'ocard'; c.dataset.ship = o.ship; c.dataset.id = o.id || ''; c.dataset.image = o.image || '';
  c.innerHTML = `
   <div class="ocard-head">
     <label class="flex items-center gap-2 mb-0"><input type="checkbox" class="form-check-input o-on" ${o.on?'checked':''}><span class="text-xs text-slate-500">แสดง</span></label>
     <input class="form-control o-name font-medium" style="max-width:220px" maxlength="100" value="${esc(o.name)}" placeholder="ชื่อเซต">
     <input class="form-control o-badge" style="max-width:130px" maxlength="30" value="${esc(o.badge)}" placeholder="ป้าย เช่น ขายดี">
     <span class="ml-auto o-pill"></span>
     <button type="button" class="p-1 text-danger o-del" title="ลบเซต"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
   </div>
   <div class="ocard-grid">
     <div class="c12 l6" style="display:flex; gap:.9rem; align-items:center">
       <div class="oimg o-imgprev">ยังไม่มีรูป</div>
       <div><div class="text-xs font-medium mb-1">รูปสินค้าของเซต</div>
         <label class="btn btn-outline-secondary btn-sm" style="cursor:pointer">อัปโหลดรูป<input type="file" class="o-file" accept="image/jpeg,image/png,image/webp" style="display:none"></label>
         <button type="button" class="text-xs text-danger ml-2 o-imgdel" style="display:none">ลบรูป</button>
         <div class="text-xs text-slate-500 mt-1">JPG/PNG/WebP ไม่เกิน 2 MB · แนะนำภาพจัตุรัส</div></div>
     </div>
     <div class="c12 l6"><label class="form-label text-xs">สินค้า</label><select class="form-select o-pid">${prodOpts(o.pid)}</select></div>
     <div class="c6 l3"><label class="form-label text-xs">จำนวน (ชิ้น)</label><input type="number" min="1" max="99" class="form-control o-qty" value="${o.qty}"></div>
     <div class="c6 l3"><label class="form-label text-xs">ราคาปลีกรวม (ดึงจากสินค้า)</label><div class="form-control bg-slate-50 o-retail"></div></div>
     <div class="c6 l3"><label class="form-label text-xs">ราคาเซต (฿)</label><input type="number" min="0" class="form-control o-price" value="${o.price}"></div>
     <div class="c6 l3"><label class="form-label text-xs">PV ของเซต (ใช้คิดโบนัส)</label><input type="number" min="0" step="1" class="form-control o-pv" value="${o.pv ?? ''}"><div class="text-xs mt-1 o-pvnote"></div></div>
     <div class="c6 l3"><label class="form-label text-xs">ส่วนลดเทียบปลีก</label><div class="form-control bg-slate-50 o-disc"></div></div>
     <div class="c12 l6">
       <label class="form-label text-xs">ค่าจัดส่งของเซตนี้ (ตั้งตามโปร ไม่ใช้สูตรเดิม)</label>
       <div class="flex items-center gap-3 flex-wrap">
         <div class="seg o-seg"><button type="button" data-v="flat">เก็บค่าส่ง</button><button type="button" data-v="free">ส่งฟรี</button></div>
         <input type="number" min="0" max="10000" class="form-control o-flat" style="width:110px" value="${o.flat ?? 50}" placeholder="฿"><span class="o-flatlbl text-slate-500 text-sm">บาท / ออเดอร์</span>
       </div></div>
   </div>`;
  document.getElementById('offers').appendChild(c);
  setOfferImage(c, o.image);
  refreshIcons(); recalc();
}
function setOfferImage(c, url){
  c.dataset.image = url || '';
  const box = c.querySelector('.o-imgprev');
  box.innerHTML = url ? `<img src="${esc(url)}" alt="">` : 'ยังไม่มีรูป';
  c.querySelector('.o-imgdel').style.display = url ? '' : 'none';
}
$('#offers').on('change', '.o-file', async function(){
  const c = this.closest('.ocard'); const f = this.files[0]; this.value = ''; if (!f) return;
  try { setOfferImage(c, await uploadImage(f)); renderPreview(); } catch (err) { fail(err.message); }
}).on('click', '.o-imgdel', function(){ setOfferImage(this.closest('.ocard'), null); renderPreview(); });
$('#offers').on('input change', 'input:not(.o-file),select', recalc)
  .on('click', '.o-del', function(){ $(this).closest('.ocard').remove(); recalc(); })
  .on('click', '.o-seg button', function(){ const c=$(this).closest('.ocard'); c[0].dataset.ship=this.dataset.v; recalc(); });

function offersData(){
  return [...document.querySelectorAll('#offers .ocard')].map(c=>{
    const p = PRODUCTS.find(x=>x.id==c.querySelector('.o-pid').value) || {retail:0, pv:0};
    const qty = +c.querySelector('.o-qty').value||0, price = +c.querySelector('.o-price').value||0;
    return {c, id: c.dataset.id ? +c.dataset.id : null, image: c.dataset.image || null, pid:+c.querySelector('.o-pid').value, qty, price, retail:p.retail*qty, pv: c.querySelector('.o-pv').value.trim(), pvProducts:(p.pv||0)*qty,
            name:c.querySelector('.o-name').value.trim(), badge:c.querySelector('.o-badge').value.trim(),
            on:c.querySelector('.o-on').checked, ship:c.dataset.ship, flat:+c.querySelector('.o-flat').value||0};
  });
}
function shipText(o){ return o.ship==='free' ? 'ส่งฟรี!' : `+ ค่าจัดส่ง ${baht(o.flat)} ฿`; }
function recalc(){
  offersData().forEach(o=>{
    const disc = o.retail - o.price, pct = o.retail ? Math.round(disc/o.retail*100) : 0;
    o.c.classList.toggle('off', !o.on);
    o.c.querySelector('.o-retail').textContent = '฿'+baht(o.retail);
    o.c.querySelector('.o-pv').placeholder = 'ตามสินค้า ' + o.pvProducts;
    const note = o.c.querySelector('.o-pvnote');
    if (o.pv === '') { note.className = 'text-xs mt-1 o-pvnote text-slate-500'; note.textContent = 'เว้นว่าง = ' + o.pvProducts + ' PV ตามสินค้า'; }
    else { const over = +o.pv > o.pvProducts; note.className = 'text-xs mt-1 o-pvnote ' + (over ? 'text-danger font-medium' : 'text-slate-500');
      note.textContent = (+o.pv === 0 ? 'ไม่มี PV — ไม่จ่ายโบนัส' : (over ? 'สูงกว่า PV ตามสินค้า (' + o.pvProducts + ') โบนัสจ่ายเพิ่ม' : 'PV ตามสินค้า ' + o.pvProducts)); }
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
  const nm = document.getElementById('f-name').value.trim() || 'SalePage';
  let h = `<div class="pv-head"><span>${esc(nm)}</span><span class="pv-cta">${esc(document.getElementById('f-cta').value||'ดูโปรโมชัน')}</span></div>`;
  const list = offersData().filter(o=>o.on);
  const offersHtml = `<div class="pv-offers"><h4>โปรโมชัน</h4>` + (list.length ? list.map(o=>`<div class="pv-offer ${o.badge?'hot':''}">${o.badge?`<span class="tag">${esc(o.badge)}</span>`:''}<div class="pv-row">${o.image?`<img src="${esc(o.image)}" alt="">`:''}<div><div><b>${esc(o.name)}</b> · ${o.qty} ชิ้น</div><div><span class="pv-price">${baht(o.price)} บาท</span> ${o.retail>o.price?`<s class="text-slate-400">${baht(o.retail)}</s>`:''} <span class="text-slate-500">${shipText(o)}</span></div></div></div><span class="pv-buy">สั่งซื้อ</span></div>`).join('') : '<div class="text-slate-400 text-xs">ยังไม่มีเซตที่แสดง</div>') + `</div>`;
  let offersDone = false;
  document.querySelectorAll('#blocks .blk').forEach(b=>{
    const t = b.dataset.type;
    if (t==='guarantee' && !offersDone){ h += offersHtml; offersDone = true; }
    if (t==='video') h += `<div class="pv-video"><div class="pv-play">▶</div>${b.querySelector('.b-url')?.value ? 'วิดีโอเปิดหน้า' : 'ยังไม่ได้ใส่ลิงก์วิดีโอ'}</div>`;
    else if (t==='text') h += `<div class="pv-text"><h4>${esc(b.querySelector('.b-title')?.value)}</h4><div class="body">${snCode(b)}</div></div>`;
    else if (t==='carousel'){ const th=[...b.querySelectorAll('.thumb')]; h += `<div class="pv-slide">${th.length ? `<img src="${esc(th[0].dataset.url)}">` : 'ยังไม่มีรูป'}<div class="pv-dots">${'<i></i>'.repeat(Math.min(th.length,6))}</div></div>`; }
    else if (t==='guarantee') h += `<div class="pv-guar"><b>${esc(b.querySelector('.b-title')?.value)}</b>${snCode(b)}</div>`;
  });
  if (!offersDone) h += offersHtml;
  pv.innerHTML = h;
}
document.getElementById('f-cta').addEventListener('input', renderPreview);
document.getElementById('f-name').addEventListener('input', renderPreview);

/* ───────── ลิงก์ / สถานะ ───────── */
function syncLinks(){
  const slug = document.getElementById('f-slug').value.trim() || 'your-slug';
  document.getElementById('slugEcho').textContent = slug;
  document.getElementById('pubLink').value = `${ORIGIN}/sp/${slug}`;
  document.getElementById('refLink').value = `${ORIGIN}/sp/${slug}?ref=0534768`;
  if (INITIAL) { document.getElementById('previewWrap').style.display = ''; document.getElementById('previewBtn').href = `/sp/${INITIAL.slug}?preview=1&ref=0534768`; }
}
function copyLink(){ const i = document.getElementById('pubLink'); i.select(); document.execCommand('copy'); toast('คัดลอกลิงก์แล้ว', 'success'); }
function showStatus(){ const [t,c] = STATUS_LABEL[STATUS]; const el = document.getElementById('f-status'); el.textContent = t; el.className = 'pill ' + c; }
document.getElementById('f-slug').addEventListener('input', syncLinks);

/* ───────── บันทึก ───────── */
let saving = false;
async function saveForm(kind){
  if (saving) return;
  const status = kind === 'active' ? 'active' : (PUBLISHED ? 'inactive' : 'draft');
  const body = {
    name: document.getElementById('f-name').value.trim(), slug: document.getElementById('f-slug').value.trim(), status,
    category_id: document.getElementById('f-cat').value || null, group_id: document.getElementById('f-grp').value || null,
    cta: document.getElementById('f-cta').value.trim(), og_title: document.getElementById('f-ogtitle').value.trim(), og_image: OG,
    start_at: document.getElementById('f-start').value || null, end_at: document.getElementById('f-end').value || null,
    blocks: blocksData(),
    offers: offersData().map(o => ({id:o.id, image:o.image, name:o.name, badge:o.badge, pid:o.pid, qty:o.qty, price:o.price, pv:o.pv, ship:o.ship, flat:o.flat, on:o.on})),
  };
  saving = true; document.getElementById('btnDraft').disabled = document.getElementById('btnPub').disabled = true;
  try {
    const r = await fetch(SAVE_URL, {method:'POST', headers:{'Content-Type':'application/json', 'X-CSRF-TOKEN':CSRF, 'Accept':'application/json'}, body: JSON.stringify(body)});
    const j = await r.json().catch(()=>({ok:false, message:'เซิร์ฟเวอร์ตอบกลับผิดปกติ (' + r.status + ')'}));
    if (!r.ok || !j.ok) { fail(j.message || 'บันทึกไม่สำเร็จ'); return; }
    toast(kind === 'active' ? 'เผยแพร่เรียบร้อย' : 'บันทึกเรียบร้อย', 'success');
    setTimeout(() => { location.href = j.redirect; }, 700);
  } catch (err) { fail(err.message); }
  finally { saving = false; document.getElementById('btnDraft').disabled = document.getElementById('btnPub').disabled = false; }
}

/* ───────── แท็บ + เริ่มต้น ───────── */
document.querySelectorAll('.sp-tab').forEach(t=>t.addEventListener('click',()=>{
  document.querySelectorAll('.sp-tab,.sp-pane').forEach(e=>e.classList.remove('active'));
  t.classList.add('active'); document.getElementById(t.dataset.t).classList.add('active');
}));

if (INITIAL) {
  document.getElementById('f-name').value = INITIAL.name;
  document.getElementById('f-slug').value = INITIAL.slug;
  document.getElementById('f-cat').value = INITIAL.category_id || ''; fillGroups(INITIAL.group_id);
  document.getElementById('f-cta').value = INITIAL.cta || 'ดูโปรโมชัน';
  document.getElementById('f-ogtitle').value = INITIAL.og_title || '';
  document.getElementById('f-start').value = INITIAL.start_at || '';
  document.getElementById('f-end').value = INITIAL.end_at || '';
  if (INITIAL.published) { document.getElementById('f-slug').disabled = true; document.getElementById('slugNote').textContent = 'เผยแพร่แล้ว — แก้ slug ไม่ได้ เพราะลิงก์ถูกแชร์ไปแล้ว'; }
  setOg(INITIAL.og_image);
  INITIAL.blocks.forEach(b => addBlock(b.type, b));
  INITIAL.offers.forEach(o => addOffer(o));
} else {
  fillGroups(null);
  // หน้าใหม่เริ่มจากเซตสินค้าอย่างเดียวได้ — เนื้อหา (วิดีโอ/ข้อความ/สไลด์) เพิ่มเองเมื่อต้องการ
  if (PRODUCTS.length) addOffer();
}
showStatus(); syncLinks(); refreshIcons(); renderPreview();
</script>
@endsection
