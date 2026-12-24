@php
    $stText = function ($o) {
        $s = (int) $o->order_status_id_fk;
        if ($s === 5) return ['ชำระแล้ว รอจัดส่ง', 'paid'];
        if ($s === 6) return ['กำลังจัดส่ง', 'ship'];
        if ($s === 7) return ['จัดส่งเรียบร้อย', 'ok'];
        if ($s === 1) return [$o->pay_type === 'transfer' ? 'รอตรวจสลิป' : 'รอชำระ', 'wait'];
        if ($s === 8) return ['ยกเลิก', 'bad'];
        return ['ไม่สำเร็จ', 'bad'];
    };
    $mask = function ($n) { $n = trim((string) $n); return $n === '' ? '-' : $n; };
@endphp
<style>
  .afs { margin-top:1rem; }
  .afs-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem; margin-bottom:.8rem; }
  .afs-head h4 { margin:0; font-size:1.15rem; font-weight:800; color:#2a1747; }
  #afsStats { scroll-margin-top:84px; }
  .afs-seg { display:inline-flex; background:#efe9f8; border-radius:999px; padding:.2rem; gap:.1rem; }
  .afs-seg a { padding:.3rem .85rem; border-radius:999px; font-size:.8rem; color:#5b4a78; text-decoration:none; font-weight:600; }
  .afs-seg a.on { background:#3b1f63; color:#fff; }
  .afs-chk { display:flex; align-items:center; gap:.8rem; background:#fff; border:1px solid #eadff7; border-radius:14px; padding:.8rem 1rem; margin-bottom:.8rem; text-decoration:none; transition:box-shadow .2s; }
  .afs-chk:hover { box-shadow:0 8px 20px -12px rgba(59,31,99,.6); text-decoration:none; }
  .afs-chk-ic { flex:0 0 42px; height:42px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:24px; background:#efe9f8; color:#3b1f63; }
  .afs-chk-t { flex:1; min-width:0; } .afs-chk-t b { display:block; color:#2a1747; font-size:.95rem; } .afs-chk-t small { color:#7a6a94; font-size:.76rem; }
  .afs-chk-go { background:#3b1f63; color:#fff; border-radius:999px; padding:.4rem 1rem; font-size:.8rem; font-weight:700; white-space:nowrap; }
  @media (max-width:575.98px){ .afs-chk-go{display:none;} }
  .afs-cards { display:grid; grid-template-columns:repeat(3,1fr); gap:.8rem; }
  .afs-card { background:#fff; border-radius:14px; padding:1rem 1.1rem; border:1px solid #eadff7; box-shadow:0 6px 16px -12px rgba(59,31,99,.5); }
  .afs-card small { color:#7a6a94; font-size:.78rem; display:block; }
  .afs-card b { display:block; font-size:1.55rem; line-height:1.25; color:#3b1f63; margin-top:.2rem; }
  .afs-card b span { font-size:.8rem; font-weight:600; color:#7a6a94; margin-left:.25rem; }
  .afs-card.gold { background:linear-gradient(135deg,#fff7e3,#fbe6b0); border-color:#efd18a; } .afs-card.gold b { color:#7a4b00; }
  .afs-card.soft { background:#faf7ff; border-style:dashed; } .afs-card.soft b { font-size:1rem; color:#8d7fa6; font-weight:700; }
  .afs-grid { display:grid; grid-template-columns:1.25fr 1fr; gap:.8rem; margin-top:.8rem; }
  .afs-box { background:#fff; border-radius:14px; border:1px solid #eadff7; padding:1rem 1.1rem; overflow:hidden; }
  .afs-box h5 { margin:0 0 .15rem; font-weight:800; color:#2a1747; font-size:1rem; } .afs-box p { color:#7a6a94; font-size:.78rem; margin:0 0 .6rem; }
  .afs-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .afs-tbl th { color:#7a6a94; font-weight:600; font-size:.74rem; text-align:left; padding:.4rem .4rem; border-bottom:1px solid #eee6f8; white-space:nowrap; }
  .afs-tbl td { padding:.55rem .4rem; border-bottom:1px solid #f4effa; vertical-align:middle; }
  .afs-tbl th, .afs-tbl td { text-align:left !important; } .afs-tbl .r { text-align:right !important; white-space:nowrap; }
  .afs-tbl tr.me td { background:#fff8e6; font-weight:700; }
  .afs-pill { display:inline-block; border-radius:999px; padding:.1rem .6rem; font-size:.72rem; font-weight:700; }
  .afs-pill.paid { background:#dbeafe; color:#1d4ed8; } .afs-pill.ship { background:#ede9fe; color:#6d28d9; } .afs-pill.ok { background:#dcfce7; color:#15803d; } .afs-pill.wait { background:#fff1d6; color:#b45309; } .afs-pill.bad { background:#fee2e2; color:#b91c1c; }
  .afs-rk { display:inline-flex; width:1.6rem; height:1.6rem; align-items:center; justify-content:center; border-radius:50%; background:#efe9f8; color:#3b1f63; font-weight:800; font-size:.78rem; }
  .afs-rk.t1 { background:#e8b85a; color:#2a1747; } .afs-rk.t2 { background:#d9dde6; color:#2a1747; } .afs-rk.t3 { background:#e7b48d; color:#2a1747; }
  .afs-mem { display:flex; align-items:center; gap:.6rem; } .afs-mem img { width:38px; height:38px; flex:0 0 38px; border-radius:50%; object-fit:cover; background:#efe9f8; border:2px solid #fff; box-shadow:0 0 0 1px #e2d3f4; }
  .afs-mem b { color:#2a1747; font-size:.85rem; } .afs-mem small { display:block; color:#7a6a94; font-size:.76rem; line-height:1.3; }
  .afs-pos { display:inline-block; background:#3b1f63; color:#f3cd7a; border-radius:6px; padding:0 .45rem; font-size:.68rem; font-weight:700; margin-left:.2rem; vertical-align:middle; }
  .afs-you { display:inline-block; background:#e8b85a; color:#2a1747; border-radius:6px; padding:0 .4rem; font-size:.68rem; font-weight:800; margin-left:.2rem; }
  .afs-vcards { display:grid; grid-template-columns:repeat(3,1fr); gap:.6rem; }
  .afs-vcards > div { background:#faf7ff; border-radius:12px; padding:.7rem .9rem; } .afs-vcards small { color:#7a6a94; font-size:.76rem; display:block; } .afs-vcards b { font-size:1.35rem; color:#3b1f63; } .afs-vcards b span { font-size:.76rem; font-weight:600; color:#7a6a94; margin-left:.25rem; }
  .afs-meter { height:6px; background:#e3f5e9; border-radius:99px; margin-top:.3rem; max-width:220px; } .afs-meter i { display:block; height:100%; background:linear-gradient(90deg,#16a34a,#4ade80); border-radius:99px; }
  .afs-empty { padding:1.4rem 0; text-align:center; color:#9a8db3; font-size:.86rem; }
  .afs-scroll { overflow-x:auto; }
  @media (max-width:991.98px){ .afs-cards{grid-template-columns:1fr 1fr;} .afs-cards .afs-card:last-child{grid-column:1/-1;} .afs-grid{grid-template-columns:1fr;} }
  /* แท่นรับรางวัล 3 อันดับแรก: อันดับ 1 ตรงกลาง สูงสุด · 2 ซ้าย · 3 ขวา */
  .afs-pod { list-style:none; margin:2.3rem 0 .9rem; padding:0; display:grid; grid-template-columns:1fr 1.12fr 1fr; gap:.35rem; align-items:end; }
  .afs-pod li { display:flex; flex-direction:column; align-items:center; text-align:center; min-width:0; grid-row:1; }
  .afs-pod li.p1 { grid-column:2; } .afs-pod li.p2 { grid-column:1; } .afs-pod li.p3 { grid-column:3; }
  .afs-pod .av { position:relative; margin-bottom:.45rem; }
  .afs-pod .av img { width:54px; height:54px; border-radius:50%; object-fit:cover; background:#efe9f8; border:3px solid var(--medal); display:block; }
  .afs-pod li.p1 .av img { width:72px; height:72px; }
  .afs-pod li.p1 .av i { position:absolute; left:50%; top:-20px; transform:translateX(-50%); font-size:24px; color:#d99b22; }
  .afs-pod .who { color:#2a1747; font-weight:800; font-size:.84rem; line-height:1.25; max-width:100%; }
  .afs-pod .nm { color:#7a6a94; font-size:.72rem; max-width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .afs-pod .step { width:100%; margin-top:.45rem; border-radius:12px 12px 0 0; background:linear-gradient(180deg,var(--top),var(--bottom)); padding:.5rem .2rem .45rem; display:flex; flex-direction:column; align-items:center; border-bottom:4px solid var(--medal); }
  .afs-pod .step strong { font-size:1.9rem; line-height:1; color:#2a1747; font-weight:800; }
  .afs-pod .step b { color:#2a1747; font-size:.92rem; white-space:nowrap; }
  .afs-pod .step small { color:#4f3f6b; font-size:.7rem; }
  .afs-pod li.p1 { --medal:#dca738; --top:#ffe7a6; --bottom:#f3c35a; } .afs-pod li.p1 .step { min-height:128px; justify-content:center; } .afs-pod li.p1 .step strong { font-size:2.6rem; }
  .afs-pod li.p2 { --medal:#aab3c5; --top:#eef1f7; --bottom:#cfd6e4; } .afs-pod li.p2 .step { min-height:104px; justify-content:center; }
  .afs-pod li.p3 { --medal:#c98a5a; --top:#fbe3d1; --bottom:#e9b790; } .afs-pod li.p3 .step { min-height:86px; justify-content:center; }
  .afs-pod li.me .who { background:#fff1cc; border-radius:8px; padding:0 .35rem; }
  .afs-pod li.empty .av img { opacity:.45; } .afs-pod li.empty .who { color:#9a8db3; font-weight:600; }
</style>
<div class="afs" id="afsStats">
  <div class="afs-head">
    <h4>ข้อมูลของฉัน</h4>
    <div class="afs-seg">@foreach($ranges as $k => $label)<a href="{{ route('salepage_affiliate', ['range' => $k]) }}#afsStats" class="{{ $range === (string) $k ? 'on' : '' }}">{{ $label }}</a>@endforeach</div>
  </div>

  <a class="afs-chk" href="{{ route('salepage_track') }}">
    <span class="afs-chk-ic"><i class='bx bx-package'></i></span>
    <span class="afs-chk-t"><b>ตรวจสอบสถานะออเดอร์ / เช็คพัสดุ</b><small>กรอกเลขออเดอร์ของลูกค้า เพื่อดูสถานะและเลขพัสดุ</small></span>
    <span class="afs-chk-go">เปิดหน้าตรวจสอบ</span>
  </a>

  <div class="afs-cards">
    <div class="afs-card gold"><small>ยอดขายที่ชำระแล้ว</small><b>฿{{ number_format($stat->paid_total ?? 0) }}<span>{{ number_format($stat->paid_orders ?? 0) }} ออเดอร์</span></b></div>
    <div class="afs-card gold"><small>โบนัส</small><b>฿{{ number_format($fsRange->net ?? 0, 2) }}<span>{{ number_format($fsRange->n ?? 0) }} รายการ</span></b></div>
    <div class="afs-card gold"><small>รายได้สะสม</small><b>฿{{ number_format($fsAll->net ?? 0, 2) }}<span>{{ number_format($fsAll->n ?? 0) }} รายการ</span></b></div>
  </div>

  <div class="afs-grid">
    <div class="afs-box">
      <h5>คำสั่งซื้อ</h5><p>ออเดอร์ที่เข้ามาจากลิงก์ของคุณ กดแถวเพื่อดูรายละเอียด</p>
      @if($myOrders->isEmpty())
        <div class="afs-empty">ยังไม่มีคำสั่งซื้อในช่วงนี้ ลองแชร์ลิงก์ให้เพื่อนหรือลูกค้าได้เลย</div>
      @else
      <select id="afsStatus" class="afs-sel"><option value="">ทุกสถานะ</option><option>รอชำระ</option><option>รอตรวจสลิป</option><option>ชำระแล้ว รอจัดส่ง</option><option>กำลังจัดส่ง</option><option>จัดส่งเรียบร้อย</option><option>ไม่สำเร็จ</option><option>ยกเลิก</option></select>
      <div class="afs-scroll"><table class="afs-tbl" id="afsOrders">
        <thead><tr><th>วันที่</th><th>รหัสคำสั่งซื้อ</th><th>เซต</th><th>ผู้ซื้อ</th><th class="r">ยอดชำระ</th><th>สถานะ</th><th class="r">โบนัสที่ได้</th></tr></thead>
        <tbody>
        @foreach($myOrders as $k => $o)
          @php [$lb, $cl] = $stText($o); $snap = json_decode($o->offer_snapshot, true); @endphp
          <tr class="afs-row" data-k="{{ $k }}"><td data-order="{{ strtotime($o->created_at) }}">{{ date('d/m/y H:i', strtotime($o->created_at)) }}</td><td>{{ $o->code_order }}</td>
            <td><span class="afs-offer">@if($o->offer_image)<img src="{{ $o->offer_image }}" alt="">@else<i class="afs-noimg"></i>@endif<span>{{ $snap['offer']['name'] ?? '-' }}</span></span></td><td>{{ $mask($o->name) }}</td>
            <td class="r" data-order="{{ $o->total_price }}">฿{{ number_format($o->total_price) }}</td><td><span class="afs-pill {{ $cl }}">{{ $lb }}</span></td>
            <td class="r" data-order="{{ $o->fs_net }}">@if($o->fs_paid)@if($o->fs_net > 0)<b style="color:#15803d">+฿{{ number_format($o->fs_net, 2) }}</b>@else<span style="color:#b45309" title="{{ $o->fs_note ?: 'ไม่ได้รับ' }}">฿0 {{ $o->fs_note ? '(' . $o->fs_note . ')' : '' }}</span>@endif @elseif(in_array((int) $o->order_status_id_fk, [1,3,8]))<span style="color:#9a8db3">-</span>@else<span style="color:#9a8db3">รอคำนวณ</span>@endif</td></tr>
        @endforeach
        </tbody></table></div>
      @endif
    </div>

    <div class="afs-box">
      <h5>อันดับผู้แชร์ Top 20</h5><p>จัดอันดับจากยอดขายที่ชำระแล้วของ SalePage</p>
      @if($rank->isEmpty())
        <div class="afs-empty">ยังไม่มีอันดับในช่วงนี้</div>
      @else
      @php $avatar = asset('frontend/images/man.png'); @endphp
      <ol class="afs-pod">
        @for($i = 0; $i < 3; $i++)
          @php $r = $rank->get($i); $nm = $r ? ($rankNames[$r->ref_user_name] ?? null) : null; @endphp
          <li class="p{{ $i + 1 }} {{ !$r ? 'empty' : ($r->ref_user_name === $ref ? 'me' : '') }}">
            <span class="av">@if($i === 0)<i class="bx bxs-crown" aria-hidden="true"></i>@endif
              <img src="{{ $nm && $nm->profile_img ? asset('profile_customer/' . $nm->profile_img) : $avatar }}" alt="" onerror="this.onerror=null;this.src='{{ $avatar }}'"></span>
            <span class="who">{{ $r ? $r->ref_user_name : 'ยังว่าง' }}@if($r && $r->ref_user_name === $ref) <span class="afs-you">คุณ</span>@endif</span>
            <span class="nm">{{ $nm ? $mask($nm->name . ' ' . $nm->last_name) : ' ' }}</span>
            <span class="step"><strong>{{ $i + 1 }}</strong><b>{{ $r ? '฿' . number_format($r->total) : '-' }}</b><small>{{ $r ? number_format($r->orders) . ' ออเดอร์' : ' ' }}</small></span>
          </li>
        @endfor
      </ol>
      @if($rank->count() > 3)
      <div class="afs-scroll"><table class="afs-tbl">
        <thead><tr><th>#</th><th>สมาชิก</th><th class="r">ออเดอร์</th><th class="r">ยอดขาย</th></tr></thead>
        <tbody>
        @foreach($rank->slice(3) as $i => $r)
          @php $nm = $rankNames[$r->ref_user_name] ?? null; @endphp
          <tr class="{{ $r->ref_user_name === $ref ? 'me' : '' }}">
            <td><span class="afs-rk">{{ $i + 1 }}</span></td>
            <td><div class="afs-mem">
              <img src="{{ $nm && $nm->profile_img ? asset('profile_customer/' . $nm->profile_img) : asset('frontend/images/man.png') }}" alt="" onerror="this.onerror=null;this.src='{{ asset('frontend/images/man.png') }}'">
              <div><b>{{ $r->ref_user_name }}</b>@if($r->ref_user_name === $ref) <span class="afs-you">คุณ</span>@endif @if($nm && $nm->qualification_id)<span class="afs-pos">{{ $nm->qualification_id }}</span>@endif
                <small>{{ $nm ? $mask($nm->name . ' ' . $nm->last_name) : '' }}</small></div></div></td>
            <td class="r">{{ number_format($r->orders) }}</td><td class="r">฿{{ number_format($r->total) }}</td></tr>
        @endforeach
        </tbody></table></div>
      @endif
      @endif
    </div>
  </div>
  <div class="afs-box" style="margin-top:.8rem">
    <h5>การเข้าชมลิงก์ของฉัน</h5><p>นับจากคนที่เปิดหน้าขายผ่านลิงก์ของคุณ (กดซ้ำภายใน 30 นาทีนับครั้งเดียว) พร้อมช่องทางที่เข้ามา</p>
    @php $vp = (int) ($visitSum->people ?? 0); $vv = (int) ($visitSum->views ?? 0); $oAll = (int) ($stat->orders ?? 0); $maxP = max(1, (int) ($byChannel->max('people') ?? 1)); @endphp
    <div class="afs-vcards">
      <div><small>ผู้เข้าชม</small><b>{{ number_format($vp) }}<span>คน</span></b></div>
      <div><small>เข้าชมทั้งหมด</small><b>{{ number_format($vv) }}<span>ครั้ง</span></b></div>
      <div><small>สั่งซื้อ</small><b>{{ number_format($oAll) }}<span>{{ $vp > 0 ? number_format($oAll * 100 / $vp, 1) . '% ของผู้เข้าชม' : 'ออเดอร์' }}</span></b></div>
    </div>
    @if($byChannel->isEmpty())
      <div class="afs-empty">ยังไม่มีผู้เข้าชมผ่านลิงก์ของคุณในช่วงนี้ ลองแชร์ลิงก์ผ่าน LINE หรือ Facebook ได้เลย</div>
    @else
    <div class="afs-grid" style="margin-top:.8rem">
      <div class="afs-scroll"><table class="afs-tbl">
        <thead><tr><th>ช่องทาง</th><th class="r">คน</th><th class="r">ครั้ง</th><th class="r">ออเดอร์</th></tr></thead>
        <tbody>
        @foreach($byChannel as $c)
          <tr><td><b>{{ \App\Support\LinkVisit::label($c->channel) }}</b><div class="afs-meter"><i style="width:{{ round($c->people * 100 / $maxP) }}%"></i></div></td>
            <td class="r">{{ number_format($c->people) }}</td><td class="r">{{ number_format($c->views) }}</td>
            <td class="r">{{ number_format($ordersByChannel[$c->channel]['orders'] ?? 0) }}</td></tr>
        @endforeach
        @if(!empty($ordersByChannel['unknown']))
          <tr><td><span style="color:#7a6a94">ไม่ทราบช่องทาง (ออเดอร์ก่อนเริ่มเก็บข้อมูล)</span></td><td class="r">-</td><td class="r">-</td><td class="r">{{ number_format($ordersByChannel['unknown']['orders']) }}</td></tr>
        @endif
        </tbody></table></div>
      <div class="afs-scroll" style="max-height:300px;overflow-y:auto"><table class="afs-tbl">
        <thead><tr><th>เวลา</th><th>หน้าขาย</th><th>ช่องทาง</th><th>อุปกรณ์</th></tr></thead>
        <tbody>
        @foreach($recentVisits as $v)
          <tr><td>{{ date('d/m/y H:i', strtotime($v->created_at)) }}</td><td>{{ $v->page_name ?? '-' }}</td>
            <td>{{ \App\Support\LinkVisit::label($v->channel) }}@if($v->channel === 'other' && $v->referrer_host)<small style="color:#9a8db3"> ({{ $v->referrer_host }})</small>@endif</td>
            <td>{{ $v->device === 'mobile' ? 'มือถือ' : 'คอมพิวเตอร์' }}</td></tr>
        @endforeach
        </tbody></table></div>
    </div>
    @endif
  </div>
</div>

@php
    $detail = $myOrders->map(function ($o) use ($stText, $mask) {
        [$lb, $cl] = $stText($o); $snap = json_decode($o->offer_snapshot, true) ?: [];
        return [
            'code' => $o->code_order, 'date' => date('d/m/Y H:i', strtotime($o->created_at)), 'status' => $lb, 'cls' => $cl,
            'offer' => $snap['offer']['name'] ?? '-', 'img' => $o->offer_image, 'buyer' => $mask($o->name), 'tel' => $o->tel, 'address' => $o->full_address,
            'pay' => $o->pay_type === 'transfer' ? 'โอนเงิน (แนบสลิป)' : 'PaySo', 'lines' => $snap['lines'] ?? [],
            'sum' => (float) $o->sum_price, 'ship' => (float) $o->shipping_price, 'total' => (float) $o->total_price, 'pv' => (int) $o->pv_total,
            'fs_paid' => $o->fs_paid, 'fs_net' => $o->fs_net, 'fs_gross' => $o->fs_gross, 'fs_rate' => $o->fs_rate, 'fs_level' => $o->fs_level, 'fs_note' => $o->fs_note,
            'tracking' => $o->tracking_no, 'carrier' => \App\Support\Carrier::name($o->tracking_type),
        ];
    })->values();
@endphp
<div class="modal fade" id="afsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px;overflow:hidden">
    <div class="modal-header" style="background:linear-gradient(120deg,#1b0f2e,#3b1f63);color:#fff">
      <div><h5 class="modal-title mb-0" id="afsM-code"></h5><small id="afsM-date" style="color:#d9cdee"></small></div>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
    </div>
    <div class="modal-body" id="afsM-body"></div>
  </div></div>
</div>
<style>
  #afsOrders thead th { background:#f3ecfb; color:#3b1f63; font-weight:700; font-size:.8rem; padding:.7rem .6rem; border-bottom:2px solid #e2d3f4; white-space:nowrap; }
  #afsOrders thead th:first-child { border-radius:10px 0 0 10px; } #afsOrders thead th:last-child { border-radius:0 10px 10px 0; }
  #afsOrders tbody td { padding:.7rem .6rem; font-size:.85rem; }
  #afsOrders thead th.sorting, #afsOrders thead th.sorting_asc, #afsOrders thead th.sorting_desc { padding-right:1.5rem; }
  #afsOrders thead th.sorting:before, #afsOrders thead th.sorting:after, #afsOrders thead th.sorting_asc:before, #afsOrders thead th.sorting_asc:after, #afsOrders thead th.sorting_desc:before, #afsOrders thead th.sorting_desc:after { right:.5rem; font-size:.7em; }
  #afsOrders_wrapper .afs-bar { display:flex; gap:.6rem; align-items:center; margin-bottom:.7rem; flex-wrap:wrap; }
  #afsOrders_wrapper .afs-bar .dataTables_filter { flex:1; min-width:180px; margin:0; text-align:left; }
  #afsOrders_wrapper .afs-bar .dataTables_filter label { display:block; margin:0; }
  #afsOrders_wrapper .afs-bar input[type=search] { width:100%; margin:0; border:1px solid #d9cdee; border-radius:9px; padding:.4rem .7rem; font-size:.85rem; }
  .afs-sel { border:1px solid #d9cdee; border-radius:9px; padding:.4rem .7rem; font-size:.85rem; background:#fff; color:#3b1f63; min-width:140px; }
  #afsOrders_wrapper .afs-foot { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.5rem; margin-top:.7rem; }
  #afsOrders_wrapper .dataTables_paginate .page-item.active .page-link { background:#3b1f63; border-color:#3b1f63; color:#fff; }
  #afsOrders_wrapper .dataTables_paginate .page-link { color:#3b1f63; font-size:.8rem; }
  .afs-row { cursor:pointer; } .afs-row:hover td { background:#faf6ff; }
  #afsOrders_wrapper .dataTables_filter, #afsOrders_wrapper .dataTables_info { font-size:.78rem; }
  #afsOrders_wrapper .row { margin:0; } #afsOrders_wrapper input[type=search] { font-size:.82rem; }
  .afsm-row { display:flex; justify-content:space-between; gap:1rem; padding:.4rem 0; border-bottom:1px solid #f1ebf8; font-size:.88rem; }
  .afsm-row span:first-child { color:#7a6a94; } .afsm-row.tot { font-weight:800; font-size:1rem; color:#3b1f63; border-bottom:0; }
  .afs-offer { display:flex; align-items:center; gap:.55rem; } .afs-offer img, .afs-offer .afs-noimg { width:44px; height:44px; flex:0 0 44px; border-radius:9px; object-fit:cover; background:#efe9f8; }
  .afsm-offer { display:flex; align-items:center; gap:.8rem; margin-bottom:.5rem; padding:.6rem; background:#faf7ff; border-radius:12px; }
  .afsm-offer img { width:84px; height:84px; object-fit:cover; border-radius:10px; flex:0 0 84px; } .afsm-offer small { display:block; color:#7a6a94; font-size:.76rem; } .afsm-offer b { color:#3b1f63; font-size:1rem; }
  .afsm-addr span:last-child { text-align:right; max-width:70%; }
  .afsm-h { font-weight:700; color:#2a1747; margin:.9rem 0 .2rem; font-size:.9rem; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var rows = @json($detail), baht = function (n) { return '฿' + Number(n).toLocaleString('th-TH', { maximumFractionDigits: 2 }); };
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };
  if ($('#afsOrders').length) {
  var dt = $('#afsOrders').DataTable({ dom: '<"afs-bar"f>t<"afs-foot"ip>', order: [[0, 'desc']], pageLength: 10, lengthChange: false, autoWidth: false,
      language: { search: '', searchPlaceholder: 'ค้นหารหัส / เซต / ผู้ซื้อ', zeroRecords: 'ไม่พบคำสั่งซื้อ', info: 'แสดง _START_–_END_ จาก _TOTAL_ รายการ', infoEmpty: '', infoFiltered: '(กรองจาก _MAX_)', paginate: { previous: 'ก่อนหน้า', next: 'ถัดไป' } } });
    $('#afsStatus').prependTo($('#afsOrders_wrapper .afs-bar'));
    $('#afsStatus').on('change', function () { dt.column(5).search(this.value ? '^' + this.value + '$' : '', true, false).draw(); });
  }
  function showOrder(o) {
    $('#afsM-code').text(o.code); $('#afsM-date').text(o.date);
    var h = (o.img ? '<div class="afsm-offer"><img src="' + esc(o.img) + '" alt=""><div><small>เซตโปรโมชันที่ซื้อ</small><b>' + esc(o.offer) + '</b></div></div>' : '')
      + '<div class="afsm-row"><span>สถานะ</span><span class="afs-pill ' + o.cls + '">' + esc(o.status) + '</span></div>'
      + '<div class="afsm-row"><span>เซตโปรโมชัน</span><span>' + esc(o.offer) + '</span></div>'
      + '<div class="afsm-h">ข้อมูลผู้ซื้อ</div>'
      + '<div class="afsm-row"><span>ชื่อ</span><span>' + esc(o.buyer) + '</span></div>'
      + '<div class="afsm-row"><span>เบอร์โทร</span><span>' + (o.tel ? '<a href="tel:' + esc(String(o.tel).replace(/[^0-9+]/g, '')) + '">' + esc(o.tel) + '</a>' : '-') + '</span></div>'
      + '<div class="afsm-row afsm-addr"><span>ที่อยู่จัดส่ง</span><span>' + esc(o.address || '-') + '</span></div>'
      + '<div class="afsm-row"><span>ช่องทางชำระ</span><span>' + esc(o.pay) + '</span></div>';
    if (o.carrier) h += '<div class="afsm-row"><span>จัดส่งโดย</span><span>' + esc(o.carrier) + '</span></div>';
    if (o.tracking) h += '<div class="afsm-row"><span>เลขพัสดุ</span><span>' + esc(o.tracking) + '</span></div>';
    h += '<div class="afsm-h">สินค้าในออเดอร์</div>';
    o.lines.forEach(function (l) { h += '<div class="afsm-row"><span>' + esc(l.name) + '</span><span>x ' + esc(l.qty) + '</span></div>'; });
    h += '<div class="afsm-h">ยอดชำระ</div>'
      + '<div class="afsm-row"><span>ราคาเซต</span><span>' + baht(o.sum) + '</span></div>'
      + '<div class="afsm-row"><span>ค่าจัดส่ง</span><span>' + (o.ship > 0 ? baht(o.ship) : 'ส่งฟรี') + '</span></div>'
      + '<div class="afsm-row tot"><span>รวม</span><span>' + baht(o.total) + '</span></div>'
      + '<div class="afsm-row"><span>PV ที่บันทึกไว้</span><span>' + o.pv.toLocaleString('th-TH') + '</span></div>';
    h += '<div class="afsm-h">โบนัส Fast Start ของฉัน</div>';
    if (o.fs_paid) {
      h += '<div class="afsm-row"><span>อัตรา (ชั้น ' + o.fs_level + ')</span><span>' + o.fs_rate + '% ของ PV ' + o.pv.toLocaleString('th-TH') + '</span></div>'
        + '<div class="afsm-row"><span>ก่อนหักภาษี 3%</span><span>' + baht(o.fs_gross) + '</span></div>'
        + '<div class="afsm-row tot"><span>ได้รับสุทธิ</span><span>' + baht(o.fs_net) + '</span></div>'
        + (o.fs_note ? '<div class="afsm-row"><span>หมายเหตุ</span><span style="color:#b45309">ไม่ได้รับโบนัส: ' + esc(o.fs_note) + '</span></div>' : '');
    } else {
      h += '<div class="afsm-row"><span>สถานะโบนัส</span><span>' + (o.cls === 'wait' || o.cls === 'bad' ? 'จ่ายเมื่อออเดอร์ได้รับอนุมัติ' : 'รอคำนวณ') + '</span></div>';
    }
    $('#afsM-body').html(h);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('afsModal')).show();
  }
  $('#afsOrders tbody').on('click', 'tr.afs-row', function () { var o = rows[$(this).data('k')]; if (o) showOrder(o); });
});
</script>
<script>
(function () {
  // กดเลือกช่วงเวลาแล้วหน้าโหลดใหม่ — จำตำแหน่งเลื่อนไว้ ไม่ให้เด้งขึ้นด้านบน
  var k = 'afsScrollY';
  document.querySelectorAll('.afs-seg a').forEach(function (a) {
    a.addEventListener('click', function () { try { sessionStorage.setItem(k, String(window.scrollY)); } catch (e) {} });
  });
  var y = null; try { y = sessionStorage.getItem(k); sessionStorage.removeItem(k); } catch (e) {}
  if (y !== null) {
    var go = function () { window.scrollTo(0, parseInt(y, 10) || 0); };
    go(); window.addEventListener('load', function () { go(); setTimeout(go, 60); });
  }
})();
</script>
