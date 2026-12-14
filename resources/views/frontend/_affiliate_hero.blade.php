@php
    $afMe = Auth::guard('c_user')->user();
    $afRef = $afMe->user_name;
    // หมวดสินค้า (Dataset) > กลุ่มย่อย ของแต่ละ SalePage ไว้กรองตอนเลือกแชร์ (กลุ่มที่ปิดใช้งาน = ไม่จัดกลุ่ม)
    $afCatNames = collect(\App\Support\SalePageService::categories())->pluck('name', 'id');
    $afGrp = \App\SalePageGroup::where('is_active', 1)->get()->keyBy('id');
    $afLinks = collect($spPages ?? [])->map(function ($p) use ($afRef, $afCatNames, $afGrp) {
        $g = $p->group_id ? $afGrp->get($p->group_id) : null;
        $cid = $p->category_id && $afCatNames->has($p->category_id) ? (int) $p->category_id : 0;
        return ['id' => $p->id, 'name' => $p->name, 'img' => $p->og_image ? url($p->og_image) : null, 'url' => url('/sp/' . $p->slug) . '?ref=' . rawurlencode($afRef),
            'cat' => $cid, 'catName' => $cid ? $afCatNames[$cid] : 'อื่นๆ',
            'grp' => ($g && (int) $g->category_id === $cid) ? (int) $g->id : 0, 'grpName' => ($g && (int) $g->category_id === $cid) ? $g->name : 'ไม่จัดกลุ่ม'];
    })->values();
    $afHasCats = $afLinks->contains(function ($l) { return $l['cat'] || $l['grp']; });
    $afCats = $afLinks->groupBy('cat')->map(function ($ls, $cid) {
        return ['id' => (int) $cid, 'name' => $ls->first()['catName'], 'groups' => $ls->groupBy('grp')->map(function ($gs, $gid) { return ['id' => (int) $gid, 'name' => $gs->first()['grpName']]; })->values()];
    })->sortBy(function ($c) { return $c['id'] === 0 ? PHP_INT_MAX : $c['id']; })->values();
    $afFirst = $afLinks->first();
@endphp
<style>
  .afx { position:relative; overflow:hidden; border-radius:18px; margin:0 0 1rem; color:#fff; padding:1.6rem 1.7rem;
    background:radial-gradient(120% 140% at 100% 0%, #5b2a96 0%, #3b1f63 45%, #1b0f2e 100%); box-shadow:0 14px 34px -14px rgba(59,31,99,.65); }
  .afx::before { content:""; position:absolute; right:-70px; top:-70px; width:260px; height:260px; border-radius:50%;
    border:1px solid rgba(232,184,90,.35); box-shadow:0 0 0 38px rgba(232,184,90,.06), 0 0 0 80px rgba(232,184,90,.04); pointer-events:none; }
  .afx-grid { position:relative; display:grid; grid-template-columns:1.1fr 1fr; gap:1.6rem; align-items:center; }
  .afx h3 { font-size:1.55rem; font-weight:800; line-height:1.35; margin:0 0 .5rem; color:#fff; }
  .afx h3 em { font-style:normal; color:#e8b85a; }
  .afx p.lead { color:#d9cdee; font-size:.92rem; margin:0 0 1rem; max-width:34em; }
  .afx-steps { display:flex; flex-wrap:wrap; gap:.5rem .6rem; margin:0; padding:0; list-style:none; }
  .afx-steps li { background:rgba(255,255,255,.09); border:1px solid rgba(255,255,255,.14); border-radius:999px; padding:.3rem .8rem; font-size:.78rem; color:#efe7fb; }
  .afx-box { background:rgba(255,255,255,.08); border:1px solid rgba(232,184,90,.4); border-radius:14px; padding:1rem; backdrop-filter:blur(2px); }
  .afx-box label { font-size:.78rem; color:#e8b85a; font-weight:600; margin-bottom:.35rem; display:block; }
  .afx-chips { display:flex; flex-wrap:wrap; gap:.4rem; margin:0 0 .55rem; }
  .afx-chip { border:1px solid rgba(255,255,255,.22); background:rgba(255,255,255,.07); color:#efe7fb; border-radius:999px; padding:.22rem .75rem; font-size:.76rem; cursor:pointer; }
  .afx-chip[aria-pressed="true"] { background:#e8b85a; border-color:#e8b85a; color:#2a1747; font-weight:700; }
  .afx-card[hidden] { display:none !important; }
  .afx-pick { display:flex; gap:.6rem; overflow-x:auto; padding-bottom:.4rem; margin-bottom:.6rem; scrollbar-width:thin; }
  .afx-card { flex:0 0 132px; text-align:left; background:rgba(0,0,0,.28); border:1.5px solid rgba(255,255,255,.18); border-radius:12px; padding:.4rem; color:#efe7fb; cursor:pointer; font-size:.76rem; line-height:1.35; }
  .afx-card img, .afx-noimg { display:block; width:100%; aspect-ratio:16/10; object-fit:cover; border-radius:8px; background:#2a1747; margin-bottom:.35rem; }
  .afx-card[aria-checked=true] { border-color:#e8b85a; background:rgba(232,184,90,.14); box-shadow:0 0 0 2px rgba(232,184,90,.25); color:#fff; font-weight:600; }
  .afx-card:focus-visible { outline:2px solid #e8b85a; outline-offset:2px; }
  .afx-sel { width:100%; background:rgba(0,0,0,.28); color:#fff; border:1px solid rgba(255,255,255,.2); border-radius:9px; padding:.45rem .6rem; font-size:.85rem; margin-bottom:.55rem; }
  .afx-sel option { color:#111; }
  .afx-link { display:flex; gap:.5rem; }
  .afx-link input { flex:1; min-width:0; background:rgba(0,0,0,.35); color:#fff; border:1px solid rgba(255,255,255,.2); border-radius:9px; padding:.5rem .7rem; font-size:.8rem; }
  .afx-btn { border:0; border-radius:9px; padding:.5rem .95rem; font-weight:700; font-size:.82rem; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:.3rem; white-space:nowrap; }
  .afx-btn.gold { background:linear-gradient(135deg,#f3cd7a,#e8b85a); color:#2a1747; }
  .afx-btn.line { background:#06c755; color:#fff; } .afx-btn.fb { background:#1877f2; color:#fff; }
  .afx-btn.ghost { background:transparent; color:#e8b85a; border:1px solid rgba(232,184,90,.55); }
  .afx-act { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:.7rem; }
  .afx-qr { display:flex; gap:.9rem; align-items:center; margin-top:.8rem; padding-top:.8rem; border-top:1px dashed rgba(255,255,255,.2); }
  .afx-qr img { background:#fff; padding:6px; border-radius:10px; flex:0 0 auto; }
  .afx-qr b { display:block; color:#fff; font-size:.88rem; } .afx-qr small { color:#d9cdee; font-size:.76rem; line-height:1.4; display:block; }
  .afx-contact { margin-top:1.1rem; background:rgba(255,255,255,.08); border:1px solid rgba(232,184,90,.4); border-radius:14px; padding:1rem; }
  .afx-ct-h b { display:block; color:#fff; font-size:.95rem; } .afx-ct-h small { color:#d9cdee; font-size:.76rem; }
  .afx-note { margin-top:.5rem; background:rgba(232,184,90,.15); color:#f3cd7a; border-radius:8px; padding:.35rem .6rem; font-size:.76rem; }
  .afx-ct-g { display:grid; grid-template-columns:1fr 1fr; gap:.55rem .7rem; margin-top:.7rem; }
  .afx-ct-g label { display:block; font-size:.74rem; color:#e8b85a; font-weight:600; margin-bottom:.2rem; }
  .afx-ct-g input { width:100%; background:rgba(0,0,0,.35); color:#fff; border:1px solid rgba(255,255,255,.2); border-radius:9px; padding:.45rem .65rem; font-size:.84rem; }
  .afx-ct-g input:focus { outline:2px solid #e8b85a; outline-offset:1px; }
  .afx-ct-f { display:flex; align-items:center; justify-content:space-between; gap:.6rem; margin-top:.8rem; flex-wrap:wrap; }
  .afx-sw { color:#efe7fb; font-size:.82rem; display:flex; align-items:center; gap:.45rem; margin:0; cursor:pointer; } .afx-sw input { accent-color:#e8b85a; width:1rem; height:1rem; }
  .afx-grid { align-items:start; }
  .afx-empty { color:#d9cdee; font-size:.88rem; }
  @media (max-width:991.98px){ .afx-grid{grid-template-columns:1fr;} .afx-ct-g{grid-template-columns:1fr;} .afx h3{font-size:1.25rem;} .afx{padding:1.2rem;} }
</style>
<div class="afx">
  <div class="afx-grid">
    <div>
      <h3>แชร์ลิงก์ Affiliate เพื่อรับรายได้<br><em>แบบไร้ขีดจำกัด</em></h3>
      <p class="lead">ส่งลิงก์ของคุณให้เพื่อนหรือลูกค้า ทุกคำสั่งซื้อที่เข้ามาจากลิงก์นี้ ระบบบันทึกเป็นของรหัสสมาชิก {{ $afRef }} โดยอัตโนมัติ ไม่ต้องให้ผู้ซื้อสมัครสมาชิก</p>
      <ul class="afx-steps"><li>คัดลอกลิงก์</li><li>ส่งให้ลูกค้าทาง LINE / Facebook</li><li>ลูกค้าสั่งซื้อ ระบบบันทึกบิลให้คุณ</li></ul>
      <form class="afx-contact" method="POST" action="{{ route('salepage_affiliate.save') }}">
        @csrf
        <div class="afx-ct-h"><b>ข้อมูลติดต่อผู้แชร์</b><small>แสดงที่ท้ายหน้าขายที่คุณแชร์ ให้ผู้ซื้อติดต่อสอบถามและรับราคาพิเศษ</small></div>
        @unless($saved)<div class="afx-note">ยังไม่เคยบันทึก เติมข้อมูลจากโปรไฟล์ให้ก่อน ตรวจสอบแล้วกดบันทึก</div>@endunless
        <div class="afx-ct-g">
          <div><label>ชื่อที่แสดง</label><input name="display_name" maxlength="100" value="{{ old('display_name', $form->display_name) }}"></div>
          <div><label>เบอร์โทรติดต่อ</label><input name="phone" maxlength="10" inputmode="numeric" pattern="[0-9]{9,10}" title="ตัวเลข 9-10 หลัก" autocomplete="tel" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" value="{{ preg_replace('/\D/', '', (string) old('phone', $form->phone)) }}"></div>
          <div><label>LINE ID</label><input name="line_id" maxlength="60" placeholder="เช่น @mdkshop" value="{{ old('line_id', $form->line_id) }}"></div>
          <div><label>ลิงก์ LINE</label><input name="line_url" type="url" maxlength="255" placeholder="https://line.me/ti/p/... หรือ https://lin.ee/..." value="{{ old('line_url', $form->line_url) }}"></div>
          <div><label>ข้อความ</label><input name="note" maxlength="150" value="{{ old('note', $form->note) }}"></div>
        </div>
        <div class="afx-ct-f">
          <label class="afx-sw"><input type="checkbox" name="show_phone" value="1" {{ old('show_phone', $form->show_phone ?? 1) ? 'checked' : '' }}> แสดงเบอร์โทร</label>
          <label class="afx-sw"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $form->is_active) ? 'checked' : '' }}> แสดงข้อมูลติดต่อที่หน้าขาย</label>
          <button class="afx-btn gold">บันทึก</button>
        </div>
      </form>
    </div>
    <div class="afx-box">
      @if($afFirst)
        @if($afLinks->count() > 1)
          <label>เลือกสินค้าที่ต้องการแชร์</label>
          @if($afHasCats)
            <div class="afx-chips" id="afxCats"><button type="button" class="afx-chip" data-c="all" aria-pressed="true">ทุกหมวด</button>@foreach($afCats as $c)<button type="button" class="afx-chip" data-c="{{ $c['id'] }}" aria-pressed="false">{{ $c['name'] }}</button>@endforeach</div>
            <div class="afx-chips" id="afxGrps" style="display:none"></div>
          @endif
          <div class="afx-pick" id="afxPick" role="radiogroup">
            @foreach($afLinks as $i => $l)
              <button type="button" class="afx-card" role="radio" data-i="{{ $i }}" data-cat="{{ $l['cat'] }}" data-grp="{{ $l['grp'] }}" aria-checked="{{ $i === 0 ? 'true' : 'false' }}">
                @if($l['img'])<img src="{{ $l['img'] }}" alt="">@else<span class="afx-noimg"></span>@endif
                <span>{{ $l['name'] }}</span>
              </button>
            @endforeach
          </div>
        @else
          <label>ลิงก์ของฉัน · {{ $afFirst['name'] }}</label>
        @endif
        <div class="afx-link"><input type="text" id="afxUrl" readonly value="{{ $afFirst['url'] }}"><button type="button" class="afx-btn gold" id="afxCopy">คัดลอก</button><a class="afx-btn ghost" id="afxOpen" target="_blank" rel="noopener" href="#">เปิดลิงก์</a></div>
 <div class="afx-qr">
          <img id="afxQr" alt="QR Code" width="104" height="104">
          <div><b>QR Code ของคุณ</b><small>ให้ลูกค้าสแกนเพื่อเปิดหน้าขายผ่านลิงก์ของคุณ ใช้พิมพ์ลงไวนิลหรือแผ่นพับได้</small>
            <div class="afx-act" style="margin-top:.4rem"><button type="button" class="afx-btn gold" id="afxQrPng">ดาวน์โหลด PNG</button><button type="button" class="afx-btn ghost" id="afxQrSvg">SVG</button></div></div>
        </div>
        <div class="afx-act">
          <a class="afx-btn line" id="afxLine" target="_blank" rel="noopener" href="#">แชร์ทาง LINE</a>
          <a class="afx-btn fb" id="afxFb" target="_blank" rel="noopener" href="#">Facebook</a>
        </div>
      @else
        <div class="afx-empty">ยังไม่มีหน้าขายที่เปิดให้แชร์ในตอนนี้ เมื่อเปิดใช้งาน ลิงก์ของคุณจะแสดงที่นี่</div>
      @endif
    </div>
  </div>
</div>
@if($afFirst)
<script>
(function () {
  var links = @json($afLinks), qrBase = @json(url('salepage_affiliate/qr')), url = document.getElementById('afxUrl'), pick = document.getElementById('afxPick'), idx = 0;
  var cur = null;
  function save(href, name) { var a = document.createElement('a'); a.href = href; a.download = name; document.body.appendChild(a); a.click(); a.remove(); }
  document.getElementById('afxQrSvg').addEventListener('click', function () { save(qrBase + '/' + cur.id, 'qr-{{ $afRef }}.svg'); });
  document.getElementById('afxQrPng').addEventListener('click', function () {
    var img = new Image(); img.onload = function () {
      var c = document.createElement('canvas'); c.width = c.height = 1024; var x = c.getContext('2d');
      x.fillStyle = '#fff'; x.fillRect(0, 0, 1024, 1024); x.drawImage(img, 0, 0, 1024, 1024);
      save(c.toDataURL('image/png'), 'qr-{{ $afRef }}.png'); };
    img.src = qrBase + '/' + cur.id; });
  function withSrc(u, src) { return u + (u.indexOf('?') > -1 ? '&' : '?') + 'src=' + src; }
  function sync() {
    var l = links[idx]; url.value = l.url; cur = l; document.getElementById('afxOpen').href = l.url;
    document.getElementById('afxQr').src = qrBase + '/' + l.id;
    document.getElementById('afxLine').href = 'https://social-plugins.line.me/lineit/share?url=' + encodeURIComponent(withSrc(l.url, 'line'));
    document.getElementById('afxFb').href = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(withSrc(l.url, 'facebook'));
  }
  var cats = @json($afCats), catEl = document.getElementById('afxCats'), grpEl = document.getElementById('afxGrps'), selCat = 'all', selGrp = 'all';
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  function applyFilter() {
    var first = null;
    pick.querySelectorAll('.afx-card').forEach(function (c) {
      var ok = (selCat === 'all' || c.dataset.cat === String(selCat)) && (selGrp === 'all' || c.dataset.grp === String(selGrp));
      c.hidden = !ok; if (ok && !first) first = c; });
    var cur2 = pick.querySelector('.afx-card[aria-checked="true"]');
    if (first && (!cur2 || cur2.hidden)) first.click();
  }
  if (catEl) {
    catEl.addEventListener('click', function (e) {
      var b = e.target.closest('.afx-chip'); if (!b) return;
      catEl.querySelectorAll('.afx-chip').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      selCat = b.dataset.c; selGrp = 'all';
      var c = cats.filter(function (x) { return String(x.id) === String(selCat); })[0];
      if (c && c.groups.length > 1 || (c && c.groups.length === 1 && c.groups[0].id !== 0)) {
        grpEl.style.display = ''; grpEl.innerHTML = '<button type="button" class="afx-chip" data-g="all" aria-pressed="true">ทุกกลุ่ม</button>' +
          c.groups.map(function (g) { return '<button type="button" class="afx-chip" data-g="' + g.id + '" aria-pressed="false">' + esc(g.name) + '</button>'; }).join('');
      } else { grpEl.style.display = 'none'; grpEl.innerHTML = ''; }
      applyFilter(); });
    grpEl.addEventListener('click', function (e) {
      var b = e.target.closest('.afx-chip'); if (!b) return;
      grpEl.querySelectorAll('.afx-chip').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      selGrp = b.dataset.g; applyFilter(); });
  }
  if (pick) pick.addEventListener('click', function (e) {
    var b = e.target.closest('.afx-card'); if (!b) return; idx = +b.dataset.i;
    pick.querySelectorAll('.afx-card').forEach(function (c) { c.setAttribute('aria-checked', c === b ? 'true' : 'false'); }); sync(); });
  document.getElementById('afxCopy').addEventListener('click', function () {
    var b = this; url.select();
    (navigator.clipboard ? navigator.clipboard.writeText(url.value) : Promise.resolve(document.execCommand('copy'))).then(function () {
      b.textContent = 'คัดลอกแล้ว'; setTimeout(function () { b.textContent = 'คัดลอก'; }, 1800); });
  });
  sync();
})();
</script>
@endif
