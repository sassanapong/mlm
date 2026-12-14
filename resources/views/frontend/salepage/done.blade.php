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
  @php
    $st = (int) $order->order_status_id_fk;
    $slip = $order->pay_type === 'transfer';
    $paid = in_array($st, [5, 6, 7]);
    $failed = in_array($st, [2, 3, 8]);
    $offer = $snap['offer'] ?? ['name' => '-'];
    $qty = $order->quantity;
    $statusText = $paid ? ($st === 5 ? 'ชำระแล้ว · กำลังจัดเตรียมสินค้า' : ($st === 6 ? 'กำลังจัดส่งสินค้า' : 'ส่งสินค้าเรียบร้อย'))
        : ($st === 3 ? 'สลิปไม่ผ่านการตรวจสอบ' : ($st === 8 ? 'ยกเลิก' : ($failed ? 'ชำระเงินไม่สำเร็จ' : ($slip ? 'รอตรวจสอบสลิป' : 'กำลังตรวจสอบการชำระเงิน'))));
  @endphp
  @if($paid)
    <div class="ok"><div class="ic g">✓</div><h1>สั่งซื้อสำเร็จ</h1><p>ขอบคุณที่สั่งซื้อ ทีมงานกำลังเตรียมจัดส่งสินค้า</p></div>
  @elseif($failed)
    <div class="ok"><div class="ic a">!</div><h1>{{ $statusText }}</h1><p>หากโอนเงินแล้วหรือมีข้อสงสัย กรุณาติดต่อผู้ขายพร้อมเลขที่ออเดอร์</p></div>
  @elseif($slip)
    <div class="ok"><div class="ic a">⏳</div><h1>รับสลิปแล้ว รอตรวจสอบ</h1><p>ทีมงานจะตรวจสอบสลิปและยืนยันออเดอร์ให้ภายในเวลาทำการ</p></div>
  @else
    <div class="ok"><div class="ic a">⏳</div><h1>กำลังตรวจสอบการชำระเงิน</h1><p>หน้านี้จะอัปเดตอัตโนมัติเมื่อระบบได้รับผลจาก PaySo</p></div>
  @endif
  <div class="card">
    <div class="row"><span>เลขที่ออเดอร์</span><b>{{ $order->code_order }}</b></div>
    <div class="row"><span>รายการ</span><span>{{ $offer['name'] }} ({{ $qty }} ชิ้น)</span></div>
    <div class="row"><span>ช่องทางชำระ</span><span>{{ $slip ? 'โอนเงิน (แนบสลิป)' : 'PaySo' }}</span></div>
    <div class="row"><span>ค่าจัดส่ง</span><span>{{ $order->shipping_price > 0 ? '฿' . number_format($order->shipping_price) : 'ส่งฟรี' }}</span></div>
    <div class="row"><span>ยอดรวม</span><b>฿{{ number_format($order->total_price) }}</b></div>
    <div class="row"><span>สถานะ</span><span>{{ $statusText }}</span></div>
    @if($order->tracking_no)<div class="row"><span>เลขพัสดุ</span><b>{{ $order->tracking_type }} {{ $order->tracking_no }}</b></div>@endif
  </div>
  <div class="card">
    <div class="row"><span>ผู้รับ</span><span>{{ $order->name }} · {{ $order->tel }}</span></div>
    <div style="font-size:.88rem;color:#4a3f63;margin-top:.3rem">
      {{ $order->house_no }}@if($order->moo) หมู่ {{ $order->moo }}@endif @if($order->road) {{ $order->road }}@endif
      @if($addr) ต.{{ $addr->tambon_name }} อ.{{ $addr->district_name }} จ.{{ $addr->province_name }}@endif {{ $order->zipcode }}
    </div>
  </div>
  @if($contact && $contact->hasContact())
  <div class="card" style="text-align:center">
    <div style="font-size:.85rem;color:#6b5f84">ติดต่อสอบถามเรื่องออเดอร์</div>
    <div style="font-weight:800;color:var(--pu);margin:.15rem 0 .5rem">{{ $contact->display_name }}</div>
    @if($contact->phoneShown())<a class="btn" style="margin-bottom:.5rem" href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phoneShown()) }}">📞 {{ $contact->phoneShown() }}</a>@endif
    @if($contact->lineUrl())<a class="btn" style="background:#06c755" href="{{ $contact->lineUrl() }}" target="_blank" rel="noopener">LINE {{ $contact->line_id }}</a>@endif
  </div>
  @endif
  <ol class="steps"><li>เก็บเลขที่ออเดอร์และลิงก์หน้านี้ไว้ใช้ติดตามสถานะ</li><li>เมื่อจัดส่งแล้ว เลขพัสดุจะแสดงในหน้านี้</li></ol>
  <div class="acts"><a class="btn line" href="{{ route('salepage.show', $slug) }}">กลับหน้าสินค้า</a></div>
</div>
@if(!$paid && !$failed && !$slip)
<script>setTimeout(function () { location.reload(); }, 6000);</script>
@endif
</body></html>
