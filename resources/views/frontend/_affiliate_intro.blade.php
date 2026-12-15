@php
  $afi = \App\Support\SalePageIntro::get();
  $afiVideo = \App\Support\SalePageService::video($afi['video']);
@endphp
@if($afi['on'] !== '0')
<style>
  .afi { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.05fr); gap:2rem; align-items:center; margin:0 0 1rem; padding:1.6rem 1.8rem; background:#fff; border:1px solid #ece4f7; border-radius:18px; box-shadow:0 10px 28px -18px rgba(59,31,99,.45); }
  .afi-hi { display:flex; align-items:center; gap:.55rem; color:#9a6a12; font-weight:700; font-size:1rem; margin:0 0 .5rem; }
  .afi-hi svg { width:26px; height:26px; flex-shrink:0; }
  .afi h2 { font-size:2rem; font-weight:800; line-height:1.3; color:#2a1747; margin:0 0 1.1rem; }
  .afi-sub { font-size:1.08rem; color:#4b3a66; line-height:1.6; margin:0; max-width:34em; }
  .afi-vid h4 { font-size:1.05rem; font-weight:700; color:#2a1747; margin:.7rem 0 0; } .afi-vid small { color:#7a6a92; }
  .afi-frame { position:relative; aspect-ratio:16/9; border-radius:14px; overflow:hidden; background:radial-gradient(120% 140% at 100% 0%, #5b2a96 0%, #3b1f63 48%, #1b0f2e 100%); box-shadow:0 16px 34px -16px rgba(59,31,99,.75); }
  .afi-frame::before { content:""; position:absolute; right:-60px; top:-60px; width:220px; height:220px; border-radius:50%; border:1px solid rgba(232,184,90,.35); box-shadow:0 0 0 30px rgba(232,184,90,.06), 0 0 0 64px rgba(232,184,90,.04); }
  .afi-frame iframe, .afi-frame video { position:absolute; inset:0; width:100%; height:100%; border:0; background:#000; }
  .afi-play { position:absolute; inset:0; width:100%; border:0; background:transparent; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.7rem; color:#efe7fb; cursor:pointer; }
  .afi-play i { width:72px; height:72px; border-radius:50%; background:#e8b85a; display:flex; align-items:center; justify-content:center; box-shadow:0 0 0 10px rgba(232,184,90,.22); transition:transform .15s; }
  .afi-play:hover i, .afi-play:focus-visible i { transform:scale(1.07); } .afi-play:focus-visible { outline:3px solid #e8b85a; outline-offset:-6px; }
  .afi-play i svg { width:28px; height:28px; margin-left:4px; fill:#2a1747; }
  .afi-play span { font-size:.85rem; }
  .afi-play.off { cursor:default; } .afi-play.off i { background:rgba(255,255,255,.14); box-shadow:none; } .afi-play.off i svg { fill:#d9cdee; }
  @media (max-width:991.98px){ .afi { grid-template-columns:1fr; padding:1.2rem; gap:1.2rem; } .afi h2 { font-size:1.45rem; } }
  @media (prefers-reduced-motion:reduce){ .afi-play i { transition:none; } }
</style>
<section class="afi" aria-labelledby="afiTitle">
  <div>
    @if($afi['lead'] !== '')<p class="afi-hi"><svg viewBox="0 0 24 24" fill="none" stroke="#c98a1a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4h8v5a4 4 0 0 1-8 0V4z"/><path d="M8 6H5a2 2 0 0 0 2 4M16 6h3a2 2 0 0 1-2 4"/><path d="M12 13v4M9 20h6M10 17h4"/></svg>{{ $afi['lead'] }}</p>@endif
    <h2 id="afiTitle">{!! nl2br(e($afi['title'])) !!}</h2>
    @if($afi['sub'] !== '')<p class="afi-sub">{{ $afi['sub'] }}</p>@endif
  </div>
  <div class="afi-vid">
    <div class="afi-frame" id="afiFrame">
      @if($afiVideo && $afiVideo['type'] !== 'link')
        <button type="button" class="afi-play" id="afiPlay" aria-label="เล่นวิดีโอ {{ $afi['video_title'] }}"><i><svg viewBox="0 0 24 24"><path d="M6 4l14 8-14 8z"/></svg></i><span>กดเพื่อดูวิดีโอ</span></button>
      @else
        <div class="afi-play off" role="img" aria-label="วิดีโออธิบายกำลังจัดทำ"><i><svg viewBox="0 0 24 24"><path d="M6 4l14 8-14 8z"/></svg></i><span>วิดีโออธิบายจะแสดงที่นี่</span></div>
      @endif
    </div>
    @if($afi['video_title'] !== '')<h4>{{ $afi['video_title'] }}</h4>@endif
    @if($afi['video_caption'] !== '')<small>{{ $afi['video_caption'] }}</small>@endif
  </div>
</section>
@if($afiVideo && $afiVideo['type'] !== 'link')
<script>
(function () {
  var v = @json($afiVideo), btn = document.getElementById('afiPlay'), f = document.getElementById('afiFrame');
  btn.addEventListener('click', function () {
    f.innerHTML = v.type === 'iframe'
      ? '<iframe src="' + v.src + '?autoplay=1&rel=0" title="' + @json($afi['video_title']).replace(/"/g, '') + '" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>'
      : '<video src="' + v.src + '" controls autoplay playsinline></video>';
  });
})();
</script>
@endif
@endif
