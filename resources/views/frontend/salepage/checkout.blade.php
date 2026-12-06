<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>สั่งซื้อ {{ $page['name'] }}</title>
@include('frontend.salepage._theme')
<style>
  .steps { display:flex; justify-content:center; gap:.4rem; padding:.9rem 1rem .2rem; font-size:.75rem; color:#9a8fb3; }
  .steps span { display:flex; align-items:center; gap:.35rem; } .steps i { width:20px; height:20px; border-radius:50%; background:#e3dcf0; color:#6b5f84; font-style:normal; font-weight:700; display:inline-flex; align-items:center; justify-content:center; }
  .steps .on { color:var(--pu); font-weight:700; } .steps .on i { background:var(--pu); color:#fff; } .steps em { color:#d0c7e0; font-style:normal; }
  .card { background:#fff; border:1px solid #ece6f6; border-radius:1rem; margin:.9rem 1rem 0; padding:1rem; }
  .card h3 { font-size:1rem; font-weight:800; color:var(--pu); margin-bottom:.7rem; display:flex; justify-content:space-between; align-items:center; }
  .card h3 a { font-size:.78rem; font-weight:600; color:#7a4fc0; text-decoration:none; }
  .row { display:flex; justify-content:space-between; font-size:.92rem; padding:.2rem 0; }
  .row.total { border-top:1px dashed #d9d0ea; margin-top:.5rem; padding-top:.7rem; font-weight:800; font-size:1.15rem; color:var(--pu); }
  .row .free { color:#15803d; font-weight:700; } .row s { color:#9ca3af; }
  label { display:block; font-size:.8rem; font-weight:600; color:#4a3f63; margin:.7rem 0 .25rem; }
  input, select { width:100%; font:inherit; font-size:.95rem; padding:.65rem .75rem; border:1px solid #d9d0ea; border-radius:.65rem; background:#fff; color:var(--ink); }
  input:focus, select:focus { outline:2px solid #c9b3ee; border-color:#a07ad8; }
  .g2 { display:grid; grid-template-columns:1fr 1fr; gap:.6rem; }
  .pay { display:flex; gap:.7rem; align-items:flex-start; border:2px solid #e8e2f3; border-radius:.9rem; padding:.8rem; margin-top:.6rem; cursor:pointer; }
  .pay input { width:auto; margin-top:.25rem; accent-color:var(--pu); }
  .pay.on { border-color:var(--pu2); background:#f6f0ff; } .pay b { display:block; font-size:.95rem; } .pay small { color:#7a6b95; font-size:.78rem; }
  .slip { display:none; margin-top:.7rem; background:#faf7ff; border:1px dashed #c9b3ee; border-radius:.8rem; padding:.8rem; }
  .slip.show { display:block; } .bank { background:#fff; border:1px solid #ece6f6; border-radius:.6rem; padding:.6rem .75rem; font-size:.85rem; margin-bottom:.4rem; }
  .bank b { color:var(--pu); }
  .bk { padding:.8rem .9rem; } .bk-h { font-weight:800; color:var(--pu); margin-bottom:.4rem; display:flex; align-items:center; gap:.6rem; } .bk-logo { width:44px; height:44px; border-radius:.5rem; flex-shrink:0; }
  .bk-r { display:flex; align-items:center; gap:.6rem; padding:.28rem 0; border-bottom:1px dashed #ece6f6; } .bk-r span { color:#7a6a94; font-size:.8rem; min-width:5.2rem; } .bk-r b { flex:1; word-break:break-all; }
  #bkNo { font-size:1.05rem; letter-spacing:.04em; }
  .rq { color:#dc2626; font-weight:800; }
  .bk-copy { border:0; background:var(--pu); color:#fff; border-radius:.5rem; padding:.25rem .7rem; font-size:.78rem; font-weight:700; cursor:pointer; }
  .bk-amt { border-bottom:0; } .bk-amt b { font-size:1.15rem; color:#b45309; } .bk-n { color:#7a6a94; font-size:.78rem; margin-top:.3rem; }
  .bar { position:sticky; bottom:0; background:#fff; border-top:1px solid #ece6f6; padding:.8rem 1rem; margin-top:1.2rem; }
  .note { text-align:center; font-size:.72rem; color:#9a8fb3; margin-top:.5rem; }
</style></head>
<body><div class="wrap">
  <div class="top"><b>{{ $page['name'] }}</b><a href="{{ route('salepage.show', $page['slug']) }}{{ $preview ? '?preview=1' : '' }}">← กลับ</a></div>
  <div class="steps"><span class="on"><i>1</i>ข้อมูลจัดส่ง</span><em>—</em><span class="on"><i>2</i>ชำระเงิน</span><em>—</em><span><i>3</i>เสร็จสิ้น</span></div>

  <form method="post" action="{{ route('salepage.order', $page['slug']) }}" id="f" enctype="multipart/form-data" novalidate>
    @csrf
    <input type="hidden" name="offer" value="{{ $offer['id'] }}">
    @if($preview)<input type="hidden" name="preview" value="1">@endif
    @php $total = $offer['price'] + ($offer['ship'] === 'free' ? 0 : $offer['ship_fee']); @endphp

    <div class="card">
      <h3>รายการสั่งซื้อ <a href="{{ route('salepage.show', $page['slug']) }}{{ $preview ? '?preview=1' : '' }}#offers">เปลี่ยนเซต</a></h3>
      @if(!empty($offer['image']))<img src="{{ $offer['image'] }}" alt="" style="width:100%;max-height:180px;object-fit:cover;border-radius:.8rem;margin-bottom:.6rem">@endif
      <div class="row"><span>{{ $page['name'] }} — <b>{{ $offer['name'] }}</b> ({{ $offer['qty'] }} ชิ้น)</span><span>฿{{ number_format($offer['price']) }}</span></div>
      @if($offer['retail'] > $offer['price'])<div class="row" style="font-size:.8rem"><span>ราคาปกติ</span><s>฿{{ number_format($offer['retail']) }}</s></div>@endif
      <div class="row"><span>ค่าจัดส่ง</span>@if($offer['ship'] === 'free')<span class="free">ส่งฟรี</span>@else<span>฿{{ number_format($offer['ship_fee']) }}</span>@endif</div>
      <div class="row total"><span>ยอดชำระ</span><span>฿{{ number_format($total) }}</span></div>
    </div>

    <div class="card">
      <h3>ข้อมูลผู้สั่งซื้อและที่อยู่จัดส่ง</h3>
      <label>ชื่อ-นามสกุล <span class="rq">*</span></label><input required name="name" placeholder="เช่น สมชาย ใจดี">
      <div class="g2"><div><label>เบอร์โทร <span class="rq">*</span></label><input required name="tel" inputmode="tel" placeholder="08x-xxx-xxxx"></div>
        <div><label>อีเมล (ถ้ามี)</label><input type="email" name="email" placeholder="name@mail.com"></div></div>
      <label>บ้านเลขที่ / อาคาร <span class="rq">*</span></label><input required name="house_no">
      <div class="g2"><div><label>หมู่</label><input name="moo"></div><div><label>ซอย / ถนน</label><input name="road"></div></div>
      <label>จังหวัด <span class="rq">*</span></label>
      <select required name="province_id" id="prov"><option value="">กำลังโหลด...</option></select>
      <div class="g2"><div><label>อำเภอ/เขต <span class="rq">*</span></label><select required name="district_id" id="dist" disabled><option value="">เลือกจังหวัดก่อน</option></select></div>
        <div><label>ตำบล/แขวง <span class="rq">*</span></label><select required name="tambon_id" id="tamb" disabled><option value="">เลือกอำเภอก่อน</option></select></div></div>
      <label>รหัสไปรษณีย์</label><input id="zip" readonly placeholder="เลือกตำบลแล้วระบบเติมให้">
    </div>

    <div class="card">
      <h3>วิธีชำระเงิน</h3>
      <label class="pay on" id="p1"><input type="radio" name="method" value="payso" checked><div><b>ชำระออนไลน์ผ่าน PaySo</b><small>บัตรเครดิต / QR / Mobile Banking — ตัดยอดอัตโนมัติ</small></div></label>
      <label class="pay" id="p2"><input type="radio" name="method" value="slip"><div><b>โอนเงินและแนบสลิป</b><small>ระบบตรวจสลิปให้ทันที หากตรวจไม่ผ่านแอดมินจะตรวจสอบต่อ</small></div></label>
      <div class="slip" id="slipbox">
        @if(config('salepage.bank.number'))
        <div class="bank bk">
          <div class="bk-h"><img src="{{ asset('frontend/images/kbank.png') }}" alt="ธนาคารกสิกรไทย" class="bk-logo">โอนเงินเข้าบัญชีบริษัท</div>
          <div class="bk-r"><span>ธนาคาร</span><b>{!! implode('<br>', array_map('e', preg_split('/\s+(?=\()/u', (string) config('salepage.bank.name'), 2))) !!}</b></div>
          <div class="bk-r"><span>เลขที่บัญชี</span><b id="bkNo">{{ config('salepage.bank.number') }}</b><button type="button" id="bkCopy" class="bk-copy">คัดลอก</button></div>
          <div class="bk-r"><span>ชื่อบัญชี</span><b>{{ config('salepage.bank.holder') }}</b></div>
          <div class="bk-r bk-amt"><span>ยอดที่ต้องโอน</span><b>฿{{ number_format($total, 2) }}</b></div>
          <div class="bk-n">โอนตามยอดนี้แล้วแนบสลิป ระบบจะตรวจสลิปให้ทันที หากตรวจไม่ผ่านจะส่งให้แอดมินตรวจสอบและยืนยันออเดอร์</div>
        </div>
        @else<div class="bank">กรุณาติดต่อผู้ขายเพื่อขอเลขที่บัญชีสำหรับโอนเงิน</div>@endif
        <label>แนบสลิป <span class="rq">*</span></label><input type="file" name="file_slip" id="slipfile" accept="image/jpeg,image/png">
        <label>วันเวลาที่โอน <span class="rq">*</span></label><input type="datetime-local" name="transfer_at" id="slipdt" max="{{ now()->format('Y-m-d\TH:i') }}">
      </div>
    </div>

    <div class="bar"><div id="err" style="display:none;background:#fee2e2;color:#b91c1c;border-radius:.6rem;padding:.55rem .75rem;font-size:.85rem;margin-bottom:.6rem"></div><button class="btn gold" type="submit" id="go"@if($preview) disabled @endif>ยืนยันสั่งซื้อ ฿{{ number_format($total) }}</button>
      <div class="note">@if($preview)โหมด preview สั่งซื้อไม่ได้ @else การสั่งซื้อนี้ไม่ต้องสมัครสมาชิก @endif</div></div>
  </form>
</div>
<script>
  const $ = id => document.getElementById(id);
  const fill = (el, rows, ph, v, t) => { el.innerHTML = '<option value="">' + ph + '</option>' + rows.map(r => '<option value="' + r[v] + '" data-zip="' + (r.zipcode || '') + '">' + r[t] + '</option>').join(''); el.disabled = !rows.length; };
  fetch('/getProvince').then(r => r.json()).then(rows => fill($('prov'), rows, 'เลือกจังหวัด', 'province_id', 'province_name'));
  $('prov').addEventListener('change', e => { $('zip').value = ''; fill($('tamb'), [], 'เลือกอำเภอก่อน'); if (!e.target.value) return fill($('dist'), [], 'เลือกจังหวัดก่อน');
    fetch('/getDistrict?province_id=' + e.target.value).then(r => r.json()).then(rows => fill($('dist'), rows, 'เลือกอำเภอ/เขต', 'district_id', 'district_name')); });
  $('dist').addEventListener('change', e => { $('zip').value = ''; if (!e.target.value) return fill($('tamb'), [], 'เลือกอำเภอก่อน');
    fetch('/getTambon?district_id=' + e.target.value).then(r => r.json()).then(rows => fill($('tamb'), rows, 'เลือกตำบล/แขวง', 'tambon_id', 'tambon_name')); });
  $('tamb').addEventListener('change', e => { $('zip').value = e.target.selectedOptions[0] ? e.target.selectedOptions[0].dataset.zip : ''; });
  document.querySelectorAll('input[name=method]').forEach(r => r.addEventListener('change', () => {
    const slip = document.querySelector('input[name=method]:checked').value === 'slip';
    document.getElementById('p1').classList.toggle('on', !slip); document.getElementById('p2').classList.toggle('on', slip);
    document.getElementById('slipbox').classList.toggle('show', slip);
    document.getElementById('slipfile').required = slip; document.getElementById('slipdt').required = slip;
  }));
  $('f').addEventListener('submit', async e => {
    e.preventDefault();
    const err = $('err'), btn = $('go'); err.style.display = 'none';
    const f = $('f'); if (!f.checkValidity()) { f.reportValidity(); return; }
    btn.disabled = true; const label = btn.textContent; btn.textContent = 'กำลังสร้างคำสั่งซื้อ...';
    try {
      const res = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'Accept': 'application/json' } });
      const r = await res.json().catch(() => ({}));
      if (!res.ok || r.status !== 'success') throw new Error(r.message || 'ไม่สามารถสั่งซื้อได้ กรุณาลองใหม่');
      if (r.method === 'slip') { location.href = r.redirect; return; }
      const pf = document.createElement('form'); pf.method = 'POST'; pf.action = r.payment_url;
      Object.entries(r.payload).forEach(([k, v]) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; pf.appendChild(i); });
      document.body.appendChild(pf); pf.submit();
    } catch (x) { err.textContent = x.message; err.style.display = 'block'; btn.disabled = false; btn.textContent = label; err.scrollIntoView({ block: 'center' }); }
  });
  (function () { var b = document.getElementById('bkCopy'); if (!b) return;
    b.addEventListener('click', function () { var t = document.getElementById('bkNo').textContent.trim();
      (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.resolve()).then(function () { b.textContent = 'คัดลอกแล้ว'; setTimeout(function () { b.textContent = 'คัดลอก'; }, 1800); }); }); })();
</script></body></html>
