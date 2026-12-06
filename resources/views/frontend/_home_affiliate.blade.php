<style>
  .afe { display:flex; align-items:center; gap:1rem; margin:0 0 1rem; padding:.95rem 1.2rem; border-radius:16px; color:#fff; text-decoration:none;
    background:linear-gradient(120deg,#1b0f2e,#3b1f63 60%,#5b2a96); box-shadow:0 10px 24px -14px rgba(59,31,99,.7); transition:transform .18s ease; }
  .afe:hover { color:#fff; text-decoration:none; transform:translateY(-2px); }
  .afe-ic { flex:0 0 48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:26px; color:#2a1747; background:linear-gradient(135deg,#f3cd7a,#e8b85a); }
  .afe-tx { flex:1; min-width:0; } .afe-tx b { display:block; font-size:1.05rem; font-weight:800; line-height:1.35; }
  .afe-tx small { color:#d9cdee; font-size:.8rem; }
  .afe-go { flex:0 0 auto; background:rgba(232,184,90,.16); border:1px solid rgba(232,184,90,.6); color:#e8b85a; font-weight:700; font-size:.82rem; border-radius:999px; padding:.4rem .95rem; white-space:nowrap; }
  @media (max-width:575.98px){ .afe{padding:.85rem;} .afe-go{display:none;} }
</style>
<a class="afe" href="{{ route('salepage_affiliate') }}">
  <span class="afe-ic"><i class='bx bx-share-alt'></i></span>
  <span class="afe-tx"><b>แชร์ลิงก์ Affiliate เพื่อรับรายได้แบบไร้ขีดจำกัด</b><small>กดเพื่อดูลิงก์ของคุณและวิธีแชร์</small></span>
  <span class="afe-go">ดูรายละเอียด</span>
</a>
