<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>เช็คสถานะพัสดุ</title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Noto+Serif+Thai:wght@700;800&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box} body{margin:0;font-family:'IBM Plex Sans Thai',sans-serif;background:#f6f1fb;color:#2a1747}
  .wrap{max-width:560px;margin:0 auto;padding:1rem}
  .hero{border-radius:20px;color:#fff;padding:1.6rem 1.4rem;background:radial-gradient(120% 140% at 100% 0%,#5b2a96 0%,#3b1f63 45%,#1b0f2e 100%);box-shadow:0 14px 34px -14px rgba(59,31,99,.65)}
  .hero h1{font-family:'Noto Serif Thai',serif;font-size:1.45rem;margin:0 0 .3rem} .hero p{color:#d9cdee;font-size:.88rem;margin:0 0 1rem}
  label{display:block;font-size:.78rem;color:#e8b85a;font-weight:600;margin:.6rem 0 .25rem}
  input.f{width:100%;border:1px solid rgba(255,255,255,.25);background:rgba(0,0,0,.3);color:#fff;border-radius:10px;padding:.7rem .9rem;font-size:1rem;font-family:inherit}
  input.f::placeholder{color:#b9aad3} input.f:focus{outline:2px solid #e8b85a;outline-offset:1px}
  .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
  button.go{width:100%;margin-top:1rem;border:0;border-radius:10px;padding:.8rem;font-weight:800;font-size:1rem;font-family:inherit;background:linear-gradient(135deg,#f3cd7a,#e8b85a);color:#2a1747;cursor:pointer}
  button.go:disabled{opacity:.6;cursor:wait}
  .msg{margin-top:.7rem;font-size:.86rem;color:#f3cd7a} .msg:empty{display:none}
  .card{background:#fff;border:1px solid #eadff7;border-radius:16px;padding:1.1rem 1.2rem;margin-top:1rem;box-shadow:0 6px 16px -12px rgba(59,31,99,.5)}
  .pill{display:inline-block;border-radius:999px;padding:.12rem .7rem;font-size:.76rem;font-weight:700}
  .paid{background:#dbeafe;color:#1d4ed8}.ship{background:#ede9fe;color:#6d28d9}.ok{background:#dcfce7;color:#15803d}.wait{background:#fff1d6;color:#b45309}.bad{background:#fee2e2;color:#b91c1c}
  .tl{display:flex;margin:1rem 0}.st{flex:1;text-align:center;position:relative;font-size:.76rem;color:#9a8db3}
  .st::before{content:"";position:absolute;top:13px;left:-50%;width:100%;height:3px;background:#e6dcf3}.st:first-child::before{display:none}
  .st i{position:relative;z-index:1;display:inline-flex;width:28px;height:28px;border-radius:50%;align-items:center;justify-content:center;background:#e6dcf3;color:#fff;font-style:normal;font-weight:800;font-size:.8rem;margin-bottom:.25rem}
  .st.on{color:#3b1f63;font-weight:700}.st.on i{background:#3b1f63}.st.on::before{background:#3b1f63}.st.cur i{background:#e8b85a;color:#2a1747;box-shadow:0 0 0 4px rgba(232,184,90,.3)}
  .row{display:flex;justify-content:space-between;gap:1rem;padding:.45rem 0;border-bottom:1px solid #f4effa;font-size:.88rem}.row span:first-child{color:#7a6a94}
  .trk{display:flex;align-items:center;gap:.6rem;background:#faf7ff;border:1px dashed #cdb8ec;border-radius:12px;padding:.7rem .9rem;margin-top:.6rem}
  .trk small{display:block;color:#7a6a94;font-size:.74rem}.trk b{font-size:1.05rem;color:#3b1f63;letter-spacing:.03em;word-break:break-all}
  .trk button{margin-left:auto;border:1px solid #3b1f63;background:#fff;color:#3b1f63;border-radius:8px;padding:.3rem .8rem;font-weight:700;cursor:pointer;font-family:inherit}
  .lk{display:inline-block;background:#3b1f63;color:#fff;text-decoration:none;border-radius:8px;padding:.3rem .8rem;font-size:.8rem;font-weight:700}
  .note{font-size:.76rem;color:#8d7fa6;text-align:center;margin-top:1rem}
</style></head><body>
<div class="wrap">
  <div class="hero">
    <h1>เช็คสถานะพัสดุ</h1>
    <p>กรอกเลขออเดอร์ หรือเบอร์โทรที่ใช้สั่งซื้อ อย่างใดอย่างหนึ่ง</p>
    <form id="f" autocomplete="off" novalidate>
      <label for="q">เลขออเดอร์ หรือ เบอร์โทร</label>
      <input class="f" id="q" name="q" maxlength="13" placeholder="SP2612060001 หรือ 0812345678" autocapitalize="characters" spellcheck="false" required>
      <div class="hp" aria-hidden="true"><label>เว็บไซต์</label><input class="f" type="text" name="website" id="website" tabindex="-1" autocomplete="off"></div>
      <button class="go" id="go">ตรวจสอบ</button>
      <div class="msg" id="msg" role="alert"></div>
    </form>
  </div>
  <div id="res"></div>
  <div class="note">ข้อมูลของคุณใช้เพื่อตรวจสอบสถานะเท่านั้น</div>
</div>
<script>
(function () {
  var f = document.getElementById('f'), msg = document.getElementById('msg'), res = document.getElementById('res'), go = document.getElementById('go');
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };
  var steps = ['ชำระเงินแล้ว', 'กำลังจัดส่ง', 'จัดส่งเรียบร้อย'];
  document.getElementById('q').addEventListener('input', function () { this.value = this.value.toUpperCase().replace(/[^A-Z0-9\-\s]/g, '').slice(0, 13); });
  function render(o) {
    var h = '<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap"><div><b>' + esc(o.code) + '</b><div style="font-size:.76rem;color:#7a6a94">สั่งซื้อเมื่อ ' + esc(o.date) + '</div></div><span class="pill ' + o.cls + '">' + esc(o.status) + '</span></div>';
    if (o.step !== null) h += '<div class="tl">' + steps.map(function (s, i) { return '<div class="st ' + (i <= o.step ? 'on' : '') + (i === o.step ? ' cur' : '') + '"><i>' + (i + 1) + '</i><div>' + s + '</div></div>'; }).join('') + '</div>';
    if (o.tracking_list && o.tracking_list.length) {
      h += '<div class="trk" style="display:block"><small>จัดส่งโดย</small><b style="font-size:1rem">' + esc(o.carrier || 'ไม่ระบุขนส่ง') + '</b>';
      o.tracking_list.forEach(function (t) {
        h += '<div style="display:flex;align-items:center;gap:.5rem;margin-top:.5rem;flex-wrap:wrap"><div><small style="display:inline">เลขพัสดุ</small> <b>' + esc(t.no) + '</b></div>'
          + '<button type="button" class="cp" data-no="' + esc(t.no) + '" style="margin-left:auto">คัดลอก</button>'
          + (t.url ? '<a href="' + esc(t.url) + '" target="_blank" rel="noopener noreferrer" class="lk">ติดตามพัสดุ</a>' : '') + '</div>';
      });
      h += '</div>';
    } else if (o.step !== null) h += '<div class="trk"><div><small>จัดส่งโดย / เลขพัสดุ</small><b style="font-size:.9rem">ยังไม่มีเลขพัสดุ รอร้านค้าอัปเดต</b></div></div>';
    h += '<div style="margin-top:.7rem"><div class="row"><span>เซตที่สั่งซื้อ</span><span>' + esc(o.offer) + '</span></div>';
    o.lines.forEach(function (l) { h += '<div class="row"><span>' + esc(l.name) + '</span><span>x ' + esc(l.qty) + '</span></div>'; });
    h += '<div class="row"><span>ราคาเซต</span><span>฿' + Number(o.sum).toLocaleString('th-TH') + '</span></div>'
      + '<div class="row"><span>ค่าจัดส่ง</span><span>' + (o.ship > 0 ? '฿' + Number(o.ship).toLocaleString('th-TH') : 'ส่งฟรี') + '</span></div>'
      + '<div class="row"><span>ยอดชำระ</span><span><b>฿' + Number(o.total).toLocaleString('th-TH') + '</b></span></div></div></div>';
    return h;
  }
  function renderAll(list) {
    res.innerHTML = (list.length > 1 ? '<div class="note" style="margin:.8rem 0 0">พบ ' + list.length + ' รายการ</div>' : '') + list.map(render).join('');
    res.querySelectorAll('.cp').forEach(function (b) { b.onclick = function () { navigator.clipboard.writeText(b.dataset.no).then(function () { b.textContent = 'คัดลอกแล้ว'; setTimeout(function () { b.textContent = 'คัดลอก'; }, 1500); }); }; });
  }
  f.addEventListener('submit', function (e) {
    e.preventDefault(); res.innerHTML = ''; msg.textContent = '';
    f.q.value = f.q.value.toUpperCase(); var v = f.q.value.replace(/[\s-]/g, ''); if (!/^SP\d{10}$/.test(v) && !/^\d{9,10}$/.test(v)) { msg.textContent = 'กรุณากรอกเลขออเดอร์ (เช่น SP2612060001) หรือเบอร์โทร 9-10 หลักให้ถูกต้อง'; return; }
    go.disabled = true; go.textContent = 'กำลังตรวจสอบ...';
    fetch(@json(route('salepage.track.check')), { method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ q: f.q.value, website: f.website.value }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) { if (x.ok) renderAll(x.j.orders); else msg.textContent = x.j.message || 'ตรวจสอบไม่สำเร็จ กรุณาลองใหม่'; })
      .catch(function () { msg.textContent = 'เชื่อมต่อไม่สำเร็จ กรุณาลองใหม่'; })
      .then(function () { go.disabled = false; go.textContent = 'ตรวจสอบ'; });
  });
})();
</script></body></html>
