<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>สั่งซื้อสำเร็จ</title>
@include('frontend.salepage._theme')
<style>
  .ok { text-align:center; padding:2.2rem 1.2rem 1rem; }
  .ic { width:78px; height:78px; border-radius:50%; margin:0 auto 1rem; display:flex; align-items:center; justify-content:center; font-size:2.2rem; color:#fff; }
  .ic.g { background:linear-gradient(135deg,#34d399,#059669); } .ic.a { background:linear-gradient(135deg,#fbbf24,#d97706); }
  .ok h1 { font-size:1.35rem; color:var(--pu); } .ok p { color:#6b5f84; font-size:.92rem; margin-top:.4rem; }
  .card { background:#fff; border:1px solid #ece6f6; border-radius:1rem; margin:.9rem 1rem 0; padding:1rem; }
  .row { display:flex; justify-content:space-between; font-size:.92rem; padding:.25rem 0; } .row b { color:var(--pu); }
  .steps { margin:.9rem 1rem 0; font-size:.85rem; color:#4a3f63; } .steps li { margin:.35rem 0 .35rem 1.2rem; }
  .acts { padding:1.2rem 1rem 2rem; display:grid; gap:.6rem; } .btn.line { background:#fff; color:var(--pu); border:2px solid var(--pu2); }
</style></head>
<body><div class="wrap">
  <div class="mock">MOCKUP — ไม่มีการตัดเงินจริง</div>
  @php
    $total = $offer['price'] + ($offer['ship'] === 'free' ? 0 : $offer['ship_fee']);
    $code = 'SP' . date('ymd') . '0001';
  @endphp
  @if($method === 'slip')
    <div class="ok"><div class="ic a">⏳</div><h1>รับสลิปแล้ว รอตรวจสอบ</h1><p>ทีมงานจะตรวจสอบสลิปและยืนยันออเดอร์โดยเร็ว</p></div>
  @else
    <div class="ok"><div class="ic g">✓</div><h1>ชำระเงินสำเร็จ</h1><p>(จำลอง) กลับจากหน้า PaySo เรียบร้อย ระบบกำลังเตรียมจัดส่ง</p></div>
  @endif
  <div class="card">
    <div class="row"><span>เลขที่ออเดอร์</span><b>{{ $code }}</b></div>
    <div class="row"><span>รายการ</span><span>{{ $offer['name'] }} ({{ $offer['qty'] }} ชิ้น)</span></div>
    <div class="row"><span>ช่องทางชำระ</span><span>{{ $method === 'slip' ? 'โอนเงิน (แนบสลิป)' : 'PaySo' }}</span></div>
    <div class="row"><span>ยอดรวม</span><b>฿{{ number_format($total) }}</b></div>
    <div class="row"><span>สถานะ</span><span>{{ $method === 'slip' ? 'รอตรวจสอบสลิป' : 'ชำระแล้ว · รอจัดส่ง' }}</span></div>
  </div>
  <ol class="steps"><li>เก็บเลขที่ออเดอร์ไว้ใช้ติดตามสถานะ</li><li>เมื่อจัดส่งแล้ว จะแจ้งเลขพัสดุทาง Line / เบอร์โทรที่ให้ไว้</li></ol>
  <div class="acts"><a class="btn line" href="{{ route('salepage.show', $page['slug']) }}">กลับหน้าสินค้า</a></div>
</div></body></html>
