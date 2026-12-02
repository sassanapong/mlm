@extends('layouts.backend.app_new')

@section('css')
@include('backend.purchase_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('purchase_orders') }}">ใบสั่งซื้อ (PO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">ตั้งค่าหัวเอกสาร</li>
    </ol>
</nav>
@endsection

@section('content')
<form method="post" action="{{ route('purchase_orders_company_save') }}" class="grid grid-cols-12 gap-5 mt-5">
    @csrf
    <div class="col-span-12 lg:col-span-7 po-card">
        <h3>ข้อมูลบริษัทบนหัวใบสั่งซื้อ (PDF)</h3>
        <div class="grid grid-cols-12 gap-3">
            <div class="col-span-12">
                <label class="form-label">ชื่อบริษัท <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $company['name']) }}" required maxlength="255">
            </div>
            <div class="col-span-12">
                <label class="form-label">ที่อยู่</label>
                <textarea name="address" class="form-control" rows="3" maxlength="1000">{{ old('address', $company['address']) }}</textarea>
            </div>
            <div class="col-span-6">
                <label class="form-label">เลขประจำตัวผู้เสียภาษี</label>
                <input type="text" name="tax_id" class="form-control" value="{{ old('tax_id', $company['tax_id']) }}" maxlength="30">
            </div>
            <div class="col-span-6">
                <label class="form-label">เบอร์โทร</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $company['phone']) }}" maxlength="100">
            </div>
        </div>
        <div class="flex justify-end gap-2 mt-4">
            <a href="{{ route('purchase_orders') }}" class="btn btn-outline-secondary">ยกเลิก</a>
            <button class="btn btn-primary">บันทึก</button>
        </div>
    </div>
</form>
@endsection

@section('script')
@include('backend.admin_role._flash')
@endsection
