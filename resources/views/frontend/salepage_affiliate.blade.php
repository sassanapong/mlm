@extends('layouts.frontend.app')
@section('css')
<style>
  .spa .card { border-radius:14px; }
  .spa .lnk { display:flex; gap:.5rem; align-items:center; border:1px solid #e5e7eb; border-radius:10px; padding:.55rem .7rem; margin-bottom:.5rem; }
  .spa .lnk code { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:.82rem; }
</style>
@endsection
@section('conten')
<div class="bg-whiteLight page-content spa">
  <div class="container-fluid">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
      <li class="breadcrumb-item active">SalePage ของฉัน</li>
    </ol></nav>

    @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card card-box"><div class="card-body">
          <h5 class="mb-1">ข้อมูลติดต่อผู้แชร์</h5>
          <p class="text-muted small">แสดงที่ท้ายหน้า SalePage ที่คุณแชร์ ให้ผู้ซื้อติดต่อเพื่อสอบถามและรับราคาพิเศษ</p>
          @unless($saved)<div class="alert alert-info py-2 small">ยังไม่เคยบันทึก — เติมข้อมูลจากโปรไฟล์ให้ก่อน กดบันทึกเพื่อเริ่มแสดง</div>@endunless
          <form method="POST" action="{{ route('salepage_affiliate.save') }}">
            @csrf
            <div class="mb-3"><label class="form-label">ชื่อที่แสดง</label>
              <input class="form-control" name="display_name" maxlength="100" value="{{ old('display_name', $form->display_name) }}"></div>
            <div class="mb-3"><label class="form-label">เบอร์โทรติดต่อ</label>
              <input class="form-control" name="phone" maxlength="20" inputmode="tel" value="{{ old('phone', $form->phone) }}"></div>
            <div class="mb-3"><label class="form-label">LINE ID</label>
              <input class="form-control" name="line_id" maxlength="60" placeholder="เช่น @mdkshop หรือ somchai.m" value="{{ old('line_id', $form->line_id) }}"></div>
            <div class="mb-3"><label class="form-label">ข้อความ</label>
              <input class="form-control" name="note" maxlength="150" value="{{ old('note', $form->note) }}"></div>
            <div class="form-check form-switch mb-3">
              <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" {{ old('is_active', $form->is_active) ? 'checked' : '' }}>
              <label class="form-check-label" for="act">แสดงข้อมูลติดต่อที่หน้า SalePage</label></div>
            <button class="btn btn-primary">บันทึก</button>
          </form>
        </div></div>
      </div>

      <div class="col-lg-6">
        <div class="card card-box"><div class="card-body">
          <h5 class="mb-1">ลิงก์แชร์ของฉัน</h5>
          <p class="text-muted small">ลิงก์มีรหัสสมาชิกของคุณ ({{ $ref }}) ผู้ซื้อที่เข้าจากลิงก์นี้จะเห็นข้อมูลติดต่อของคุณ</p>
          @forelse($pages as $pg)
            @php $u = url('/sp/'.$pg->slug).'?ref='.rawurlencode($ref); @endphp
            <div class="mb-2 fw-semibold small">{{ $pg->name }}</div>
            <div class="lnk"><code>{{ $u }}</code>
              <button type="button" class="btn btn-sm btn-outline-primary" onclick="navigator.clipboard.writeText('{{ $u }}');this.textContent='คัดลอกแล้ว'">คัดลอก</button>
              <a class="btn btn-sm btn-outline-secondary" href="{{ $u }}" target="_blank" rel="noopener">เปิด</a></div>
          @empty
            <div class="text-muted">ยังไม่มี SalePage ที่เปิดใช้งาน</div>
          @endforelse
        </div></div>
      </div>
    </div>
  </div>
</div>
@endsection
