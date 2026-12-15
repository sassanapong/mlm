@extends('layouts.backend.app_new')
@section('head')
@endsection
@section('css')
<style>
    .in-head h2 { font-size:1.35rem; font-weight:700; color:#0f172a; line-height:1.2; }
    .in-head p { color:#64748b; font-size:.85rem; margin-top:.2rem; max-width:64ch; }
    .in-grid { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); gap:1rem; margin-top:1.25rem; align-items:start; }
    .in-box { background:#fff; border:1px solid #eef2f6; border-radius:.9rem; padding:1.2rem 1.3rem; box-shadow:0 1px 2px rgba(15,23,42,.05); }
    .in-box h3 { font-size:1rem; font-weight:700; color:#0f172a; margin-bottom:.15rem; } .in-box .sub { color:#94a3b8; font-size:.78rem; margin-bottom:.9rem; }
    .in-box label.lb { display:block; font-size:.8rem; font-weight:600; color:#334155; margin:.85rem 0 .25rem; } .in-box label.lb:first-of-type { margin-top:0; }
    .in-hint { font-size:.72rem; color:#94a3b8; margin-top:.2rem; }
    .in-vrow { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; margin-top:.5rem; }
    .in-sw { display:inline-flex; align-items:center; gap:.5rem; font-weight:600; font-size:.9rem; color:#0f172a; cursor:pointer; }
    .in-actions { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; margin-top:1.25rem; }
    .in-actions a { font-size:.85rem; color:rgb(var(--color-primary)); }
    @media (max-width:1000px) { .in-grid { grid-template-columns:1fr; } }
</style>
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('salepage_setting') }}">SalePage Setting</a></li>
        <li class="breadcrumb-item active" aria-current="page">หน้า Affiliate (ส่วนแรก)</li>
    </ol>
</nav>
@endsection
@section('content')
<div class="in-head intro-y mt-5">
    <h2>ส่วนแรกของหน้า Affiliate</h2>
    <p>ข้อความต้อนรับและวิดีโออธิบาย ที่สมาชิกเห็นเป็นอย่างแรกเมื่อเปิด <b>/salepage_affiliate</b> ก่อนส่วนแชร์ลิงก์ ปล่อยช่องว่างไว้ = ใช้ข้อความเริ่มต้น</p>
    @if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">{{ session('error') }}</div>@endif
</div>

<form method="post" action="{{ route('salepage_intro.save') }}">
    @csrf
    <div class="in-grid">
        <div class="in-box">
            <h3>ข้อความ</h3><div class="sub">แสดงด้านซ้ายของส่วนแรก</div>
            <label class="lb">บรรทัดต้อนรับ</label>
            <input class="form-control" name="lead" maxlength="60" value="{{ old('lead', $v['lead']) }}" placeholder="{{ $defaults['lead'] }}">
            <label class="lb">หัวข้อใหญ่</label>
            <textarea class="form-control" name="title" rows="2" maxlength="120" required placeholder="{{ $defaults['title'] }}">{{ old('title', $v['title']) }}</textarea>
            <div class="in-hint">ขึ้นบรรทัดใหม่ได้ (กด Enter) ไม่เกิน 120 ตัวอักษร</div>
            <label class="lb">ข้อความใต้หัวข้อ</label>
            <input class="form-control" name="sub" maxlength="200" value="{{ old('sub', $v['sub']) }}" placeholder="{{ $defaults['sub'] }}">
            <div class="in-hint">เว้นว่างได้ ถ้าไม่ต้องการแสดงบรรทัดนี้</div>
        </div>

        <div class="in-box">
            <h3>วิดีโออธิบาย</h3><div class="sub">แสดงด้านขวา กดเล่นในกรอบได้เลย</div>
            <label class="lb">ลิงก์วิดีโอ</label>
            <input class="form-control" name="video" id="inUrl" maxlength="255" value="{{ old('video', $v['video']) }}" placeholder="ลิงก์ YouTube หรือไฟล์ .mp4 / .webm">
            <div class="in-vrow">
                <input type="file" id="inFile" accept="video/mp4,video/webm" style="display:none">
                <button type="button" class="btn btn-outline-primary btn-sm" id="inUp">อัปโหลดวิดีโอ (.mp4 / .webm ไม่เกิน 50 MB)</button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="inDel" style="display:none">ลบวิดีโอ</button>
                <span class="text-xs text-slate-500" id="inMsg"></span>
            </div>
            <label class="lb">หัวข้อใต้วิดีโอ</label>
            <input class="form-control" name="video_title" maxlength="80" value="{{ old('video_title', $v['video_title']) }}" placeholder="{{ $defaults['video_title'] }}">
            <label class="lb">คำอธิบายสั้น</label>
            <input class="form-control" name="video_caption" maxlength="120" value="{{ old('video_caption', $v['video_caption']) }}" placeholder="{{ $defaults['video_caption'] }}">
            <div class="in-hint">ถ้ายังไม่ใส่วิดีโอ หน้าสมาชิกจะแสดงกรอบ "วิดีโออธิบายจะแสดงที่นี่"</div>
        </div>
    </div>

    <div class="in-box mt-4" style="margin-top:1rem">
        <label class="in-sw"><input type="checkbox" name="on" value="1" {{ old('on', $v['on']) ? 'checked' : '' }}> แสดงส่วนแรกนี้ในหน้า Affiliate</label>
        <div class="in-hint">ปิด = หน้า Affiliate เริ่มที่ส่วนแชร์ลิงก์เลย</div>
    </div>
    <div class="in-actions">
        <a href="{{ url('/salepage_affiliate') }}" target="_blank" rel="noopener">เปิดดูหน้า Affiliate ของสมาชิก</a>
        <button class="btn btn-primary w-32">บันทึก</button>
    </div>
</form>
@endsection
@section('script')
<script>
const UPLOAD_VIDEO_URL = @json(route('salepage_setting.upload_video'));
const DELETE_VIDEO_URL = @json(route('salepage_setting.delete_video'));
const CSRF = @json(csrf_token());
const url = document.getElementById('inUrl'), msg = document.getElementById('inMsg'), del = document.getElementById('inDel');
const isUp = u => /^\/salepage\/videos\/[A-Za-z0-9._-]+\.(mp4|webm)$/i.test(u || '');
function sync(){ del.style.display = isUp(url.value.trim()) ? '' : 'none'; }
function say(t, cls){ msg.className = 'text-xs ' + cls; msg.textContent = t; }
// ลบไฟล์จริง: ไฟล์ที่เคยบันทึกแล้วจะถูกลบตอนกดบันทึกหน้านี้ ส่วนไฟล์ที่เพิ่งอัปโหลดยังไม่บันทึกจะถูกลบทันที
function drop(u){ if (!isUp(u)) return; fetch(DELETE_VIDEO_URL, {method:'POST', headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json','Content-Type':'application/json'}, body: JSON.stringify({url:u})}).catch(()=>{}); }
document.getElementById('inUp').addEventListener('click', () => document.getElementById('inFile').click());
document.getElementById('inFile').addEventListener('change', async function(){
  const f = this.files[0]; if (!f) return;
  say('กำลังอัปโหลด ' + f.name + ' …', 'text-slate-500');
  const prev = url.value.trim(), fd = new FormData(); fd.append('file', f);
  try {
    const r = await fetch(UPLOAD_VIDEO_URL, {method:'POST', headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}, body: fd});
    const j = await r.json().catch(() => ({ok:false, message: r.status === 413 ? 'ไฟล์ใหญ่เกินที่เซิร์ฟเวอร์รับได้' : 'อัปโหลดไม่สำเร็จ'}));
    if (!r.ok || !j.ok) throw new Error(j.message || 'อัปโหลดไม่สำเร็จ');
    if (prev !== j.url) drop(prev);
    url.value = j.url; sync(); say('อัปโหลดแล้ว: ' + f.name + ' — กดบันทึกเพื่อใช้งาน', 'text-success');
  } catch (e) { say(e.message, 'text-danger'); }
  this.value = '';
});
del.addEventListener('click', () => { drop(url.value.trim()); url.value = ''; sync(); say('ลบวิดีโอแล้ว — กดบันทึกเพื่อยืนยัน (ไฟล์ที่บันทึกไว้แล้วจะถูกลบจริงตอนบันทึก)', 'text-slate-500'); });
url.addEventListener('input', sync);
sync();
</script>
@endsection
