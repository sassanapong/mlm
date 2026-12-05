@extends('layouts.backend.app_new')

@section('head')
<meta charset="UTF-8">
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">รายงาน</a></li>
        <li class="breadcrumb-item active" aria-current="page">รายงานสิทธิ์โปรอัพ STAR</li>
    </ol>
</nav>
@endsection

@section('content')
<div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-top:20px;">
    @foreach ([['ทั้งหมด', 'total'], ['ถืออยู่', 'held'], ['ใช้แล้ว', 'used'], ['หมดอายุ (สูญสิทธิ์)', 'expired']] as $c)
        <div>
            <div class="box p-4 text-center">
                <div class="text-slate-500">{{ $c[0] }}</div>
                <div class="text-2xl font-medium mt-1" id="sum_{{ $c[1] }}">0</div>
            </div>
        </div>
    @endforeach
</div>

<div class="intro-y box p-5 mt-5">
    <style>
        #filter-form { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px 16px; align-items: end; margin-bottom: 16px; }
        #filter-form .fcol { min-width: 0; }
        #filter-form .form-control, #filter-form .form-select { width: 100%; }
        @media (max-width: 1024px) { #filter-form { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 480px) { #filter-form { grid-template-columns: 1fr; } }
    </style>
    <form id="filter-form" onsubmit="return false;">
        <div class="fcol">
            <label class="form-label">สถานะ</label>
            <select id="f_status" class="form-select">
                <option value="">ทั้งหมด</option>
                <option value="held">ถืออยู่</option>
                <option value="used">ใช้แล้ว</option>
                <option value="expired">หมดอายุ</option>
            </select>
        </div>
        <div class="fcol">
            <label class="form-label">รหัสสมาชิก (เจ้าของ/ผู้รับ)</label>
            <input type="text" id="f_user_name" class="form-control">
        </div>
        <div class="fcol">
            <label class="form-label">สินค้า</label>
            <select id="f_product_id" class="form-select">
                <option value="">ทั้งหมด</option>
                @foreach ($products as $p)
                    <option value="{{ $p->product_id }}">{{ $p->product_name ?: ('#' . $p->product_id) }}</option>
                @endforeach
            </select>
        </div>
        <div class="fcol">
            <label class="form-label">วันที่ซื้อ จาก</label>
            <input type="date" id="f_s_date" class="form-control">
        </div>
        <div class="fcol">
            <label class="form-label">ถึง</label>
            <input type="date" id="f_e_date" class="form-control">
        </div>
        <div class="fcol">
            <button type="button" id="btn-reset" class="btn btn-outline-secondary w-full">ล้าง</button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table id="workL" class="table table-striped table-hover display nowrap" style="width:100%"></table>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script>
    $(function() {
        var table = $('#workL').DataTable({
            searching: false,
            ordering: false,
            lengthChange: false,
            pageLength: 50,
            processing: true,
            serverSide: true,
            language: {
                zeroRecords: 'ไม่พบข้อมูล',
                info: 'แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ',
                infoEmpty: '',
                infoFiltered: '',
                paginate: {first: 'หน้าแรก', previous: 'ย้อนกลับ', next: 'ถัดไป', last: 'หน้าสุดท้าย'},
                processing: 'กำลังโหลดข้อมูล'
            },
            ajax: {
                url: '{{ route('report_promo_rights_datable') }}',
                data: function(d) {
                    d.status = $('#f_status').val();
                    d.user_name = $('#f_user_name').val();
                    d.product_id = $('#f_product_id').val();
                    d.s_date = $('#f_s_date').val();
                    d.e_date = $('#f_e_date').val();
                },
                dataSrc: function(json) {
                    var s = json.summary || {};
                    ['total', 'held', 'used', 'expired'].forEach(function(k) {
                        $('#sum_' + k).text((s[k] || 0).toLocaleString());
                    });
                    return json.data;
                }
            },
            columns: [
                {data: 'id', title: '#'},
                {data: 'owner_user_name', title: 'เจ้าของสิทธิ์'},
                {data: 'product_name', title: 'สินค้า'},
                {data: 'source_code_order', title: 'ออเดอร์ที่ซื้อ'},
                {data: 'created_at', title: 'วันที่ซื้อ'},
                {data: 'expire_at', title: 'วันหมดอายุ'},
                {data: 'status_text', title: 'สถานะ'},
                {data: 'used_for_user_name', title: 'ใช้ให้รหัส'},
                {data: 'used_code_order', title: 'ออเดอร์ที่ใช้'},
                {data: 'used_at', title: 'วันที่ใช้'}
            ]
        });

        $('#f_status, #f_product_id, #f_s_date, #f_e_date').on('change', function() { table.draw(); });
        var t;
        $('#f_user_name').on('input', function() { clearTimeout(t); t = setTimeout(function() { table.draw(); }, 400); });
        $('#btn-reset').on('click', function() {
            $('#filter-form')[0].reset();
            table.draw();
        });
    });
</script>
@endsection
