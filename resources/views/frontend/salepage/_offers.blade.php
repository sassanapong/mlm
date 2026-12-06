<div class="offers" id="offers">
  <h2 class="sec">โปรโมชัน {{ $page['name'] }}</h2>
  @php $bestId = collect($page['offers'])->sortByDesc(function ($x) { return $x['retail'] - $x['price']; })->first()['id'] ?? null; @endphp
  @forelse($page['offers'] as $o)
  @php $disc = $o['retail'] - $o['price']; $best = count($page['offers']) > 1 && $o['id'] === $bestId; @endphp
  <div class="offer {{ $best ? 'hot' : '' }}">
    @if($o['badge'])<span class="tag">{{ $o['badge'] }}</span>@endif
    <div class="o-row">
      @if(!empty($o['image']))<img class="o-img" src="{{ $o['image'] }}" alt="{{ $o['name'] }}" loading="lazy">@endif
      <div class="o-info">
        <div class="o-name">{{ $o['name'] }} <span class="o-qty">· {{ $o['qty'] }} ชิ้น</span></div>
        <div class="o-price">{{ number_format($o['price']) }} <small>บาท</small>@if($disc > 0)<s>{{ number_format($o['retail']) }}</s>@endif</div>
        <div class="o-meta">
          <span>@if($disc > 0)<span class="save">ประหยัด {{ number_format($disc) }} ฿</span>@endif</span>
          @if($o['ship'] === 'free')<span class="ship-free">ส่งฟรี!</span>@else<span class="ship-fee">+ ค่าจัดส่ง {{ number_format($o['ship_fee']) }} ฿</span>@endif
        </div>
      </div>
    </div>
    @if($ref || $preview)
    <a class="btn {{ $best ? 'gold' : '' }}" href="{{ route('salepage.checkout', $page['slug']) }}?offer={{ $o['id'] }}{{ $preview ? '&preview=1' : '' }}">สั่งซื้อ {{ $o['name'] }}</a>
    @else
    <span class="btn" style="opacity:.55;cursor:not-allowed">สั่งซื้อผ่านลิงก์สมาชิกเท่านั้น</span>
    @endif
  </div>
  @empty
  <div class="offer" style="text-align:center;color:#8b7fa3">ยังไม่มีโปรโมชัน</div>
  @endforelse
</div>
