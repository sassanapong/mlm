<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $page['name'] }}</title>
<meta property="og:title" content="{{ $page['name'] }} โปรพิเศษสั่งวันนี้">
@include('frontend.salepage._theme')
<style>
  .hero { background:linear-gradient(160deg,#2a1740,#5a3590); color:#fff; text-align:center; padding:3.2rem 1rem; }
  .play { width:64px; height:64px; border-radius:50%; background:rgba(255,255,255,.18); border:2px solid rgba(255,255,255,.5); margin:0 auto .8rem; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
  .art { padding:1.3rem 1.1rem 0; }
  .art .body { background:#fff; border:1px solid #e6d3a3; border-radius:1rem; padding:1rem; font-size:.95rem; color:#3a3350; }
  .art .body p + p { margin-top:.6rem; }
  .car { margin:1.3rem 0 0; position:relative; }
  .track { display:flex; overflow-x:auto; scroll-snap-type:x mandatory; scrollbar-width:none; gap:.6rem; padding:0 1.1rem; }
  .track::-webkit-scrollbar { display:none; }
  .slide { flex:0 0 100%; scroll-snap-align:center; height:210px; border-radius:1rem; background:linear-gradient(135deg,#e9d8ff,#fbe9c4); display:flex; align-items:center; justify-content:center; text-align:center; padding:1.5rem; color:#4a3a68; font-weight:700; }
  .cnav { position:absolute; top:50%; transform:translateY(-50%); width:34px; height:34px; border-radius:50%; border:0; background:rgba(42,23,64,.75); color:#fff; font-size:1rem; cursor:pointer; }
  .cnav.l { left:1.4rem; } .cnav.r { right:1.4rem; }
  .cnt { text-align:center; font-size:.8rem; color:#7a6b95; margin-top:.5rem; }
  .offers { padding:1.6rem 1.1rem 0; scroll-margin-top:60px; }
  .offer { position:relative; background:#fff; border:2px solid #e8e2f3; border-radius:1rem; padding:1rem; margin-bottom:.9rem; }
  .offer.hot { border-color:var(--gold2); background:#fffbeb; }
  .tag { position:absolute; top:-11px; right:14px; background:var(--gold2); color:#fff; font-size:.75rem; font-weight:700; padding:.1rem .75rem; border-radius:999px; }
  .o-name { font-weight:700; font-size:1.05rem; } .o-qty { color:#7a6b95; font-size:.9rem; }
  .o-price { font-size:1.9rem; font-weight:800; color:var(--pu); line-height:1.2; margin-top:.25rem; }
  .o-price small { font-size:.95rem; font-weight:600; } .o-price s { font-size:1rem; color:#9ca3af; font-weight:500; margin-left:.4rem; }
  .o-meta { display:flex; justify-content:space-between; align-items:center; margin:.35rem 0 .8rem; font-size:.85rem; }
  .save { background:#dcfce7; color:#15803d; font-weight:700; padding:.12rem .6rem; border-radius:999px; font-size:.78rem; }
  .ship-free { color:#15803d; font-weight:700; } .ship-fee { color:#6b5f84; }
  .guar { margin:1.6rem 1.1rem 0; background:linear-gradient(160deg,#2a1740,#4b2a7a); color:#fff; border-radius:1rem; padding:1.2rem; }
  .guar b { display:block; color:var(--gold); font-size:1.1rem; margin-bottom:.4rem; }
  .foot { text-align:center; font-size:.78rem; color:#8b7fa3; padding:1.6rem 1rem 2.5rem; }
</style></head>
<body><div class="wrap">
  <div class="mock">MOCKUP — ข้อมูลตัวอย่าง @if($ref) · ผู้แชร์ (ref): {{ $ref }} @endif</div>
  <div class="top"><b>Peem Coffee Plus</b><a href="#offers">{{ $page['cta'] }}</a></div>

  <div class="hero"><div class="play">▶</div>{{ $page['video'] }}</div>

  <div class="art"><h2 class="sec">{{ $page['article_title'] }}</h2>
    <div class="body">@foreach($page['article'] as $p)<p>{{ $p }}</p>@endforeach</div></div>

  <div class="car">
    <div class="track" id="track">@foreach($page['slides'] as $s)<div class="slide">{{ $s }}</div>@endforeach</div>
    <button class="cnav l" onclick="slide(-1)" aria-label="ก่อนหน้า">‹</button><button class="cnav r" onclick="slide(1)" aria-label="ถัดไป">›</button>
    <div class="cnt" id="cnt">1 / {{ count($page['slides']) }}</div>
  </div>

  <div class="offers" id="offers">
    <h2 class="sec">โปรโมชัน {{ $page['name'] }}</h2>
    @foreach($page['offers'] as $o)
    @php $disc = $o['retail'] - $o['price']; @endphp
    <div class="offer {{ $o['badge'] ? 'hot' : '' }}">
      @if($o['badge'])<span class="tag">{{ $o['badge'] }}</span>@endif
      <div class="o-name">{{ $o['name'] }} <span class="o-qty">· {{ $o['qty'] }} ห่อ</span></div>
      <div class="o-price">{{ number_format($o['price']) }} <small>บาท</small>@if($disc > 0)<s>{{ number_format($o['retail']) }}</s>@endif</div>
      <div class="o-meta">
        <span>@if($disc > 0)<span class="save">ประหยัด {{ number_format($disc) }} ฿</span>@endif</span>
        @if($o['ship'] === 'free')<span class="ship-free">ส่งฟรี!</span>@else<span class="ship-fee">+ ค่าจัดส่ง {{ number_format($o['ship_fee']) }} ฿</span>@endif
      </div>
      <a class="btn {{ $o['badge'] ? 'gold' : '' }}" href="{{ route('salepage.checkout', $page['slug']) }}?offer={{ $o['id'] }}{{ $ref ? '&ref=' . urlencode($ref) : '' }}">สั่งซื้อ {{ $o['name'] }}</a>
    </div>
    @endforeach
  </div>

  <div class="guar"><b>{{ $page['guarantee_title'] }}</b>{{ $page['guarantee'] }}</div>
  <div class="foot">© MDK Company · ลิงก์นี้แชร์โดยสมาชิก @if($ref)(รหัส {{ $ref }})@endif</div>
</div>
<script>
  const t = document.getElementById('track'), n = {{ count($page['slides']) }};
  function slide(d){ t.scrollBy({left: d * t.clientWidth, behavior:'smooth'}); }
  t.addEventListener('scroll', () => { document.getElementById('cnt').textContent = (Math.round(t.scrollLeft / t.clientWidth) + 1) + ' / ' + n; });
</script></body></html>
