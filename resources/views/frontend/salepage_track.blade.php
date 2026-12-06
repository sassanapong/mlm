@extends('layouts.frontend.app')
@section('css')
<style>
  .trk { max-width:760px; margin:0 auto; }
  .trk-hero { border-radius:18px; color:#fff; padding:1.4rem 1.5rem; background:radial-gradient(120% 140% at 100% 0%, #5b2a96 0%, #3b1f63 45%, #1b0f2e 100%); box-shadow:0 14px 34px -14px rgba(59,31,99,.65); }
  .trk-hero h3 { font-size:1.35rem; font-weight:800; margin:0 0 .3rem; color:#fff; } .trk-hero p { color:#d9cdee; font-size:.88rem; margin:0 0 .9rem; }
  .trk-form { display:flex; gap:.5rem; flex-wrap:wrap; }
  .trk-form input { flex:1 1 220px; border:1px solid rgba(255,255,255,.25); background:rgba(0,0,0,.3); color:#fff; border-radius:10px; padding:.6rem .9rem; font-size:.95rem; text-transform:uppercase; }
  .trk-form input::placeholder { color:#b9aad3; text-transform:none; } .trk-form input:focus { outline:2px solid #e8b85a; outline-offset:1px; }
  .trk-form button { border:0; border-radius:10px; padding:.6rem 1.4rem; font-weight:800; background:linear-gradient(135deg,#f3cd7a,#e8b85a); color:#2a1747; cursor:pointer; }
  .trk-msg { margin-top:.6rem; font-size:.84rem; color:#f3cd7a; } .trk-msg:empty { display:none; }
  .trk-card { background:#fff; border:1px solid #eadff7; border-radius:16px; padding:1.1rem 1.2rem; margin-top:1rem; box-shadow:0 6px 16px -12px rgba(59,31,99,.5); }
  .trk-card h5 { margin:0 0 .15rem; font-weight:800; color:#2a1747; font-size:1rem; } .trk-card p.s { color:#7a6a94; font-size:.78rem; margin:0 0 .8rem; }
  .trk-tl { display:flex; margin:.4rem 0 1rem; }
  .trk-st { flex:1; text-align:center; position:relative; font-size:.78rem; color:#9a8db3; }
  .trk-st::before { content:""; position:absolute; top:13px; left:-50%; width:100%; height:3px; background:#e6dcf3; z-index:0; } .trk-st:first-child::before { display:none; }
  .trk-st i { position:relative; z-index:1; display:inline-flex; width:28px; height:28px; border-radius:50%; align-items:center; justify-content:center; background:#e6dcf3; color:#fff; font-style:normal; font-weight:800; font-size:.8rem; margin-bottom:.25rem; }
  .trk-st.on { color:#3b1f63; font-weight:700; } .trk-st.on i { background:#3b1f63; } .trk-st.on::before { background:#3b1f63; }
  .trk-st.cur i { background:#e8b85a; color:#2a1747; box-shadow:0 0 0 4px rgba(232,184,90,.3); }
  .trk-row { display:flex; justify-content:space-between; gap:1rem; padding:.45rem 0; border-bottom:1px solid #f4effa; font-size:.88rem; } .trk-row span:first-child { color:#7a6a94; }
  .trk-trk { display:flex; align-items:center; gap:.6rem; background:#faf7ff; border:1px dashed #cdb8ec; border-radius:12px; padding:.7rem .9rem; margin-top:.8rem; }
  .trk-trk b { font-size:1.05rem; color:#3b1f63; letter-spacing:.03em; } .trk-trk small { color:#7a6a94; display:block; font-size:.74rem; }
  .trk-trk button { margin-left:auto; border:1px solid #3b1f63; background:#fff; color:#3b1f63; border-radius:8px; padding:.3rem .8rem; font-size:.8rem; font-weight:700; cursor:pointer; }
  .trk-pill { display:inline-block; border-radius:999px; padding:.1rem .65rem; font-size:.74rem; font-weight:700; }
  .trk-pill.paid { background:#dbeafe; color:#1d4ed8; } .trk-pill.ship { background:#ede9fe; color:#6d28d9; } .trk-pill.ok { background:#dcfce7; color:#15803d; } .trk-pill.wait { background:#fff1d6; color:#b45309; } .trk-pill.bad { background:#fee2e2; color:#b91c1c; }
  .trk-list a { display:flex; align-items:center; gap:.7rem; padding:.6rem .2rem; border-bottom:1px solid #f4effa; text-decoration:none; color:#2a1747; font-size:.86rem; }
  .trk-list a:hover { background:#faf6ff; } .trk-list a div { flex:1; min-width:0; } .trk-list small { display:block; color:#7a6a94; font-size:.74rem; }
  .trk-back { display:inline-block; margin-bottom:.7rem; font-size:.85rem; color:#5b2a96; text-decoration:none; font-weight:600; }
</style>
@endsection
@section('conten')
<div class="bg-whiteLight page-content">
  <div class="container-fluid"><div class="trk">
    <a class="trk-back" href="{{ route('salepage_affiliate') }}">← กลับหน้า Affiliate</a>
    <div class="trk-hero">
      <h3>ตรวจสอบสถานะออเดอร์ / เช็คพัสดุ</h3>
      <p>กรอกเลขออเดอร์ของลูกค้าที่ซื้อผ่านลิงก์ของคุณ เพื่อดูสถานะการจัดส่งและเลขพัสดุ</p>
      <form class="trk-form" id="trkForm" autocomplete="off">
        <input id="trkCode" maxlength="20" placeholder="เช่น SP2612060001" value="{{ $code }}" spellcheck="false">
        <button>ตรวจสอบ</button>
      </form>
      <div class="trk-msg" id="trkMsg"></div>
    </div>

    <div id="trkResult"></div>

    <div class="trk-card">
      <h5>ออเดอร์ที่กำลังดำเนินการ</h5><p class="s">ชำระแล้วและอยู่ระหว่างจัดเตรียมหรือจัดส่ง กดเพื่อดูรายละเอียด</p>
      @if($open->isEmpty())
        <div style="text-align:center;color:#9a8db3;padding:1rem 0;font-size:.86rem">ไม่มีออเดอร์ที่รอจัดส่งในตอนนี้</div>
      @else
        <div class="trk-list">
        @foreach($open as $o)
          @php $snap = json_decode($o->offer_snapshot, true) ?: []; @endphp
          <a href="#" data-code="{{ $o->code_order }}"><div><b>{{ $o->code_order }}</b><small>{{ $snap['offer']['name'] ?? '-' }} · {{ date('d/m/y', strtotime($o->created_at)) }}</small></div>
            <span class="trk-pill {{ (int) $o->order_status_id_fk === 6 ? 'ship' : 'paid' }}">{{ (int) $o->order_status_id_fk === 6 ? 'กำลังจัดส่ง' : 'รอจัดส่ง' }}</span></a>
        @endforeach
        </div>
      @endif
    </div>
  </div></div>
</div>
@endsection
@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var url = @json(route('salepage_affiliate.check')), msg = $('#trkMsg');
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };
  var baht = function (n) { return '฿' + Number(n).toLocaleString('th-TH', { maximumFractionDigits: 2 }); };
  var steps = ['ชำระเงินแล้ว', 'กำลังจัดส่ง', 'จัดส่งเรียบร้อย'];
  function render(o) {
    var idx = { 'ชำระแล้ว รอจัดส่ง': 0, 'กำลังจัดส่ง': 1, 'จัดส่งเรียบร้อย': 2 }[o.status];
    var h = '<div class="trk-card"><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.4rem"><div><h5>' + esc(o.code) + '</h5><p class="s" style="margin:0">สั่งซื้อเมื่อ ' + esc(o.date) + '</p></div><span class="trk-pill ' + o.cls + '">' + esc(o.status) + '</span></div>';
    if (idx !== undefined) {
      h += '<div class="trk-tl" style="margin-top:1rem">' + steps.map(function (s, i) { return '<div class="trk-st ' + (i <= idx ? 'on' : '') + (i === idx ? ' cur' : '') + '"><i>' + (i + 1) + '</i><div>' + s + '</div></div>'; }).join('') + '</div>';
    }
    if (o.tracking_list && o.tracking_list.length) {
      h += '<div class="trk-trk" style="display:block"><small>จัดส่งโดย</small><b style="font-size:1rem">' + esc(o.carrier || 'ไม่ระบุขนส่ง') + '</b>';
      o.tracking_list.forEach(function (t) {
        h += '<div style="display:flex;align-items:center;gap:.5rem;margin-top:.5rem;flex-wrap:wrap"><div><small style="display:inline">เลขพัสดุ</small> <b>' + esc(t.no) + '</b></div>'
          + '<button type="button" class="trkcp" data-no="' + esc(t.no) + '" style="margin-left:auto">คัดลอก</button>'
          + (t.url ? '<a href="' + esc(t.url) + '" target="_blank" rel="noopener noreferrer" style="background:#3b1f63;color:#fff;border-radius:8px;padding:.3rem .8rem;font-size:.8rem;font-weight:700;text-decoration:none">ติดตามพัสดุ</a>' : '') + '</div>';
      });
      h += '</div>';
    } else if (idx !== undefined) h += '<div class="trk-trk"><div><small>จัดส่งโดย / เลขพัสดุ</small><b style="font-size:.9rem">ยังไม่มีเลขพัสดุ รอฝ่ายจัดส่งอัปเดต</b></div></div>';
    h += '<div style="margin-top:.8rem"><div class="trk-row"><span>เซตโปรโมชัน</span><span>' + esc(o.offer) + '</span></div>';
    o.lines.forEach(function (l) { h += '<div class="trk-row"><span>' + esc(l.name) + '</span><span>x ' + esc(l.qty) + '</span></div>'; });
    h += '<div class="trk-row"><span>ผู้ซื้อ</span><span>' + esc(o.buyer) + '</span></div>'
      + '<div class="trk-row"><span>เบอร์โทร</span><span>' + (o.tel ? '<a href="tel:' + esc(String(o.tel).replace(/[^0-9+]/g, '')) + '">' + esc(o.tel) + '</a>' : '-') + '</span></div>'
      + '<div class="trk-row"><span>ที่อยู่จัดส่ง</span><span style="text-align:right;max-width:70%">' + esc(o.address || '-') + '</span></div>'
      + '<div class="trk-row"><span>ยอดชำระ</span><span><b>' + baht(o.total) + '</b></span></div></div></div>';
    $('#trkResult').html(h);
    $('.trkcp').on('click', function () { var b = this; navigator.clipboard.writeText(b.dataset.no).then(function () { b.textContent = 'คัดลอกแล้ว'; setTimeout(function () { b.textContent = 'คัดลอก'; }, 1500); }); });
  }
  function check(code) {
    code = $.trim(code).toUpperCase(); $('#trkCode').val(code);
    if (!code) { msg.text('กรุณากรอกเลขออเดอร์'); return; }
    msg.text('กำลังตรวจสอบ...'); $('#trkResult').empty();
    $.getJSON(url, { code: code })
      .done(function (r) { msg.text(''); render(r.order); document.getElementById('trkResult').scrollIntoView({ behavior: 'smooth', block: 'start' }); })
      .fail(function (x) { msg.text(x.status === 404 ? 'ไม่พบเลขออเดอร์นี้ในลิงก์ของคุณ' : (x.responseJSON && x.responseJSON.message) || 'ตรวจสอบไม่สำเร็จ กรุณาลองใหม่'); });
  }
  $('#trkForm').on('submit', function (e) { e.preventDefault(); check($('#trkCode').val()); });
  $('.trk-list a').on('click', function (e) { e.preventDefault(); check($(this).data('code')); });
  if ($('#trkCode').val()) check($('#trkCode').val());
});
</script>
@endsection
