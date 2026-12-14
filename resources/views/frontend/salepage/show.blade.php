<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $page['og_title'] ?: $page['name'] }}</title>
<meta property="og:title" content="{{ $page['og_title'] ?: $page['name'] }}">
@if($page['og_image'])<meta property="og:image" content="{{ url($page['og_image']) }}">@endif
@include('frontend.salepage._theme')
<style>
  .hero { background:linear-gradient(160deg,#2a1740,#5a3590); color:#fff; text-align:center; padding:3.2rem 1rem; }
  .play { width:64px; height:64px; border-radius:50%; background:rgba(255,255,255,.18); border:2px solid rgba(255,255,255,.5); margin:0 auto .8rem; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
  .art { padding:1.3rem 1.1rem 0; }
  .art .body { background:#fff; border:1px solid #e6d3a3; border-radius:1rem; padding:1rem; font-size:.95rem; color:#3a3350; }
  .art .body p + p { margin-top:.6rem; }
  .vid { margin:0; position:relative; padding-top:56.25%; background:#000; } .vid iframe, .vid video { position:absolute; inset:0; width:100%; height:100%; border:0; }
  .hero a { color:var(--gold); font-weight:700; }
  .art + .art, .art + .car, .car + .art { }
  .car { margin:1.3rem 0 0; position:relative; }
  .track { display:flex; overflow-x:auto; scroll-snap-type:x mandatory; scrollbar-width:none; gap:.6rem; padding:0 1.1rem; }
  .track::-webkit-scrollbar { display:none; }
  .slide { flex:0 0 100%; scroll-snap-align:center; height:230px; border-radius:1rem; overflow:hidden; background:#efe8fa; } .slide img { width:100%; height:100%; object-fit:cover; display:block; }
  .cnav { position:absolute; top:50%; transform:translateY(-50%); width:34px; height:34px; border-radius:50%; border:0; background:rgba(42,23,64,.75); color:#fff; font-size:1rem; cursor:pointer; }
  .cnav.l { left:1.4rem; } .cnav.r { right:1.4rem; }
  .cnt { text-align:center; font-size:.8rem; color:#7a6b95; margin-top:.5rem; }
  .offers { padding:1.6rem 1.1rem 0; scroll-margin-top:60px; }
  .offer { position:relative; background:#fff; border:2px solid #e8e2f3; border-radius:1rem; padding:1rem; margin-bottom:.9rem; }
  .offer.hot { border-color:var(--gold2); background:#fffbeb; }
  .tag { position:absolute; top:-11px; right:14px; background:var(--gold2); color:#fff; font-size:.75rem; font-weight:700; padding:.1rem .75rem; border-radius:999px; }
  .o-row { display:flex; gap:.9rem; align-items:center; margin-bottom:.8rem; } .o-img { width:140px; height:140px; border-radius:.8rem; object-fit:cover; flex-shrink:0; background:#efe8fa; } .o-info { flex:1; min-width:0; text-align:right; } .o-info .o-meta { flex-direction:column; align-items:flex-end; gap:.25rem; } .o-info .o-meta { margin-bottom:0; }
  .o-name { font-weight:700; font-size:1.05rem; } .o-qty { color:#7a6b95; font-size:.9rem; }
  .o-price { font-size:1.9rem; font-weight:800; color:var(--pu); line-height:1.2; margin-top:.25rem; }
  .o-price small { font-size:.95rem; font-weight:600; } .o-price s { font-size:1rem; color:#9ca3af; font-weight:500; margin-left:.4rem; }
  .o-meta { display:flex; justify-content:space-between; align-items:center; margin:.35rem 0 .8rem; font-size:.85rem; }
  .save { background:#dcfce7; color:#15803d; font-weight:700; padding:.12rem .6rem; border-radius:999px; font-size:.78rem; }
  .ship-free { color:#15803d; font-weight:700; } .ship-fee { color:#6b5f84; }
  .guar { margin:1.6rem 1.1rem 0; background:linear-gradient(160deg,#2a1740,#4b2a7a); color:#fff; border-radius:1rem; padding:1.2rem; }
  .guar b { display:block; color:var(--gold); font-size:1.1rem; margin-bottom:.4rem; }
  .foot { text-align:center; font-size:.78rem; color:#8b7fa3; padding:1.6rem 1rem 2.5rem; }

  /* ---- contact footer ---- */
  .contact { margin:2rem 1.1rem 0; background:#fff; border:1px solid #e6def4; border-radius:1.2rem; padding:1.2rem; text-align:center; box-shadow:0 8px 26px rgba(75,42,122,.10); }
  .contact .c-h { color:var(--pu2); font-weight:700; font-size:.95rem; }
  .contact .c-n { font-size:1.25rem; font-weight:800; color:var(--pu); margin:.15rem 0 .8rem; }
  .contact .c-b { display:flex; flex-direction:column; gap:.55rem; }
  .c-btn { display:block; text-decoration:none; font-weight:700; padding:.8rem; border-radius:.9rem; color:#fff; }
  .c-btn.tel { background:linear-gradient(135deg,var(--pu2),var(--pu)); }
  .c-btn.line { background:#06c755; }
  /* ---- design v2: aubergine & gold leaf ---- */
  body { background:#cfc4e3; font-family:'IBM Plex Sans Thai','Sarabun',system-ui,sans-serif; }
  .wrap { background:#f3eefa; box-shadow:0 0 50px rgba(27,15,46,.35); }
  h2.sec, .o-name { font-family:'Noto Serif Thai',serif; }
  .top { background:#1b0f2e; padding:.8rem 1rem; box-shadow:none; border-bottom:1px solid rgba(232,184,90,.35); }
  .top b { font-family:'Noto Serif Thai',serif; font-weight:700; font-size:.98rem; color:#f4e3bd; }
  .top a { background:#e8b85a; color:#2a1740; box-shadow:none; border-radius:999px; padding:.42rem .95rem; }
  .top a:focus-visible, .btn:focus-visible, .c-btn:focus-visible { outline:3px solid #e8b85a; outline-offset:2px; }

  h2.sec { display:block; font-size:1.3rem; line-height:1.45; font-weight:700; color:#1b0f2e; margin-bottom:.8rem; }
  h2.sec::before { content:""; display:inline-block; width:.78em; height:.9em; margin-right:.5em; vertical-align:-.04em; background:#e8b85a; clip-path:polygon(50% 0,100% 25%,100% 75%,50% 100%,0 75%,0 25%); }
  .art { padding:2rem 1.2rem 0; }
  .art .body { background:none; box-shadow:none; border:0; border-left:2px solid #e8b85a; border-radius:0; padding:.1rem 0 .1rem 1rem; font-size:1rem; line-height:1.85; color:#34294a; }
  .car { margin-top:1.5rem; }
  .slide { aspect-ratio:16/9; height:auto; border-radius:.9rem; background:#fff; box-shadow:0 10px 28px rgba(27,15,46,.18); }
  .slide img { object-fit:contain; }
  .cnt { color:#6d5f8a; }

  /* ชุดโปร: แถบมืดเต็มจอ = จุดเด่นเดียวของหน้า */
  .offers { margin-top:2.4rem; padding:2.2rem 1.1rem 1.6rem; background:#1b0f2e radial-gradient(120% 60% at 50% 0,#3b1f63 0,#1b0f2e 70%); }
  .offers h2.sec { color:#f4e3bd; }
  .offer { background:rgba(255,255,255,.05); border:1px solid rgba(232,184,90,.28); border-radius:1rem; padding:1rem; margin-bottom:1.1rem; box-shadow:none; color:#efe7fb; }
  .offer.hot { background:#fffdf8; color:#1b0f2e; border:2px solid #e8b85a; box-shadow:0 0 0 5px rgba(232,184,90,.18),0 18px 40px rgba(0,0,0,.45); margin-top:1.5rem; }
  .tag { top:-13px; right:16px; background:#e8b85a; color:#2a1740; border-radius:999px; box-shadow:none; padding:.22rem .9rem; font-weight:700; }
  .offer.hot .tag { background:#b0245a; color:#fff; }
  .o-img { width:176px; height:176px; border-radius:.9rem; box-shadow:0 6px 18px rgba(0,0,0,.4); }
  .o-name { font-size:1.12rem; font-weight:700; } .offer .o-qty { color:#bba9d9; } .offer.hot .o-qty { color:#7a6b95; }
  .o-price { font-family:'Noto Serif Thai',serif; font-size:2.25rem; font-weight:700; color:#e8b85a; letter-spacing:-.5px; }
  .offer.hot .o-price { color:#3b1f63; }
  .o-price s { color:#9d8fbd; } .offer.hot .o-price s { color:#9ca3af; }
  .save { background:rgba(232,184,90,.18); color:#f4e3bd; } .offer.hot .save { background:#fde9ef; color:#b0245a; }
  .ship-free { color:#8ee0a8; } .offer.hot .ship-free { color:#15803d; } .ship-fee { color:#bba9d9; } .offer.hot .ship-fee { color:#6b5f84; }
  .btn { box-shadow:none; border-radius:.8rem; padding:.95rem 1rem; background:transparent; color:#e8b85a; border:1.5px solid #e8b85a; }
  .btn.gold { background:#e8b85a; color:#2a1740; border-color:#e8b85a; box-shadow:0 8px 20px rgba(232,184,90,.35); }
  .btn:active { transform:scale(.985); }

  .guar { margin:2rem 1.1rem 0; background:#fffdf8; color:#34294a; border:1px solid #e8b85a; border-radius:1rem; box-shadow:none; padding:1.2rem; }
  .guar b { font-family:'Noto Serif Thai',serif; color:#1b0f2e; font-size:1.15rem; }
  .guar ul { padding-left:1.1rem; margin-top:.5rem; line-height:1.95; font-size:.95rem; }
  .contact { background:#1b0f2e; border:0; box-shadow:none; border-radius:1rem; margin-top:1.2rem; }
  .contact .c-h { color:#e8b85a; } .contact .c-n { color:#fff; font-family:'Noto Serif Thai',serif; }
  .c-btn.tel { background:#e8b85a; color:#2a1740; } .c-btn.line { background:#06c755; }

  /* ---- premium pass ---- */
  .offers { background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='98' viewBox='0 0 56 98'%3E%3Cpath d='M28 2l26 15v30L28 62 2 47V17zM28 64l26 15v18M28 64L2 79v18' fill='none' stroke='%23e8b85a' stroke-opacity='.07' stroke-width='1.2'/%3E%3C/svg%3E"), radial-gradient(120% 60% at 50% 0,#3b1f63 0,#1b0f2e 70%); }
  .offer { border:1px solid transparent; background:linear-gradient(#26153f,#1f1134) padding-box, linear-gradient(150deg,rgba(232,184,90,.7),rgba(232,184,90,.12) 45%,rgba(232,184,90,.5)) border-box; border-radius:1.1rem; }
  .offer.hot { border:2px solid transparent; background:linear-gradient(#fffdf8,#fdf3dc) padding-box, linear-gradient(150deg,#f7dc9c,#b8862b 50%,#f1cf86) border-box; box-shadow:0 0 0 6px rgba(232,184,90,.14),0 22px 44px rgba(0,0,0,.5); }
  .o-img { border:1px solid rgba(232,184,90,.55); box-shadow:0 10px 24px rgba(0,0,0,.45); }
  .o-price { padding-bottom:.35rem; margin-bottom:.1rem; background:linear-gradient(90deg,transparent,rgba(232,184,90,.55)) bottom/100% 1px no-repeat; }
  .offer.hot .o-price { background:linear-gradient(90deg,transparent,#c9962f) bottom/100% 1px no-repeat; }
  .btn.gold { background:linear-gradient(135deg,#f7dc9c,#d9a441); }
  h2.sec::before { background:linear-gradient(160deg,#f7dc9c,#c9962f); }
  .top { background:rgba(27,15,46,.94); backdrop-filter:blur(8px); }
</style></head>
<body><div class="wrap">
  @if($preview)<div class="mock">โหมด preview (เห็นเฉพาะแอดมิน) @if($ref) · ผู้แชร์ (ref): {{ $ref }} @endif</div>@endif
  <div class="top"><b>{{ $page['name'] }}</b><a href="#offers">{{ $page['cta'] }}</a></div>


  @php
    $offersDone = false;
    $offersHtml = true;
  @endphp
  @php $videoAutoDone = false; @endphp
  @foreach($page['blocks'] as $b)
    @if($b['type'] === 'guarantee' && !$offersDone)
      @include('frontend.salepage._offers')
      @php $offersDone = true; @endphp
    @endif

    @if($b['type'] === 'video')
      @php
        $v = \App\Support\SalePageService::video($b['url'] ?? '');
        // วิดีโอแรกของหน้าเล่นอัตโนมัติ (เบราว์เซอร์อนุญาตเฉพาะแบบปิดเสียง ผู้ชมกดเปิดเสียงเองได้)
        $autoplay = !$videoAutoDone && $v && in_array($v['type'], ['iframe', 'file'], true);
        if ($autoplay) { $videoAutoDone = true; }
      @endphp
      @if($v && $v['type'] === 'iframe')<div class="vid"><iframe src="{{ $v['src'] }}{{ $autoplay ? '?autoplay=1&mute=1&playsinline=1' : '' }}" allow="accelerometer; autoplay; encrypted-media; picture-in-picture" allowfullscreen @if(!$autoplay) loading="lazy" @endif></iframe></div>
      @elseif($v && $v['type'] === 'file')<div class="vid"><video src="{{ $v['src'] }}" controls playsinline preload="{{ $autoplay ? 'auto' : 'metadata' }}" @if($autoplay) autoplay muted @endif></video></div>
      @elseif($v)<div class="hero"><div class="play">▶</div><a href="{{ $v['src'] }}" target="_blank" rel="noopener">ดูวิดีโอ</a></div>@endif

    @elseif($b['type'] === 'text')
      <div class="art">@if(!empty($b['title']))<h2 class="sec">{{ $b['title'] }}</h2>@endif
        @if(!empty($b['body']))<div class="body">{!! \App\Support\SalePageService::cleanHtml($b['body']) !!}</div>@endif</div>

    @elseif($b['type'] === 'carousel' && !empty($b['images']))
      <div class="car" data-n="{{ count($b['images']) }}">
        <div class="track">@foreach($b['images'] as $img)<div class="slide"><img src="{{ $img }}" alt="" loading="lazy"></div>@endforeach</div>
        @if(count($b['images']) > 1)<button class="cnav l" type="button" aria-label="ก่อนหน้า">‹</button><button class="cnav r" type="button" aria-label="ถัดไป">›</button>
        <div class="cnt">1 / {{ count($b['images']) }}</div>@endif
      </div>

    @elseif($b['type'] === 'guarantee')
      <div class="guar">@if(!empty($b['title']))<b>{{ $b['title'] }}</b>@endif{!! \App\Support\SalePageService::cleanHtml($b['body'] ?? '') !!}</div>
    @endif
  @endforeach
  @if(!$offersDone) @include('frontend.salepage._offers') @endif


  @if(!empty($contact) && $contact->hasContact())
  <div class="contact">
    <div class="c-h">{{ $contact->note ?: 'ติดต่อสอบถาม / รับราคาพิเศษ' }}</div>
    @if($contact->display_name)<div class="c-n">{{ $contact->display_name }}</div>@endif
    <div class="c-b">
      @if($contact->phoneShown())<a class="c-btn tel" href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phoneShown()) }}">📞 {{ $contact->phoneShown() }}</a>@endif
      @if($contact->lineUrl())<a class="c-btn line" href="{{ $contact->lineUrl() }}" target="_blank" rel="noopener">LINE {{ $contact->line_id }}</a>@endif
    </div>
  </div>
  @endif
  <div class="foot">&nbsp;</div>
</div>
<script>
  document.querySelectorAll('.car').forEach(c => {
    const t = c.querySelector('.track'), cnt = c.querySelector('.cnt'), n = +c.dataset.n;
    c.querySelectorAll('.cnav').forEach(b => b.addEventListener('click', () => t.scrollBy({left: (b.classList.contains('l') ? -1 : 1) * t.clientWidth, behavior:'smooth'})));
    if (cnt) t.addEventListener('scroll', () => { cnt.textContent = (Math.round(t.scrollLeft / t.clientWidth) + 1) + ' / ' + n; });
  });
</script></body></html>
