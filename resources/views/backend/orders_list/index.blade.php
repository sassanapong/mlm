@extends('layouts.backend.app_new')



@section('head')
    {{-- select2 --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />


    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
@endsection
@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">จัดการการขาย</a></li>
        <li class="breadcrumb-item active" aria-current="page"> รายการ คำสั่งซื้อ</li>
    </ol>
</nav>
@endsection

@section('css')
    @include('backend.orders_list._ol_style')
    <style>
        .btn-warning {
            color: #000 !important;
            background: #FAD02A !important;
        }

        .dropdown-item:hover {
            cursor: pointer;
        }

        .date_start,
        .date_end {
            width: 100%;
        }


    </style>
@endsection

@section('content')


            <h2 class="text-lg font-medium mr-auto mt-2">รายการ คำสั่งซื้อ</h2>

            @if(session('success'))<div class="alert alert-success-soft show flex items-center mb-2 mt-4" role="alert">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger-soft show flex items-center mb-2 mt-4" role="alert">{{ session('error') }}</div>@endif
            @if(isset($slip_pending) && $slip_pending->isNotEmpty())
            <div class="box p-5 mt-4" style="border:1px solid #fcd9a0;background:#fffaf0">
                <div class="font-medium text-base">ออเดอร์ SalePage รอตรวจสอบสลิป <span class="text-warning">({{ $slip_pending->count() }})</span></div>
                <div class="text-slate-500 text-xs mb-3">ผู้ซื้อทั่วไปที่โอนเงินแนบสลิป เมื่ออนุมัติแล้วออเดอร์จะเข้ารายการคำสั่งซื้อด้านล่างเพื่อจัดส่ง</div>
                <div class="overflow-x-auto"><table class="table table-sm">
                    <thead><tr><th>รหัส</th><th>ผู้สั่งซื้อ</th><th>เซต / ผู้แชร์</th><th class="text-right">ยอด</th><th>วันที่</th><th></th></tr></thead>
                    <tbody>
                    @foreach($slip_pending as $o)
                        <tr>
                            <td class="font-medium">{{ $o->code_order }}</td>
                            <td>{{ $o->name }}<div class="text-xs text-slate-500">{{ $o->tel }}</div>@if($o->note)<div class="text-xs text-danger mt-1" style="max-width:260px">{{ $o->note }}</div>@endif</td>
                            <td>{{ $o->offer_name }}<div class="text-xs text-slate-500">@if($o->ref_user_name)ผู้แชร์ {{ $o->ref_user_name }}@else - @endif</div></td>
                            <td class="text-right">{{ number_format($o->total_price, 2) }}</td>
                            <td>{{ date('d/m/Y H:i', strtotime($o->created_at)) }}</td>
                            <td class="text-right"><button type="button" class="btn btn-warning btn-sm js-slip"
                                data-code="{{ $o->code_order }}" data-auto="{{ $o->note }}" data-img="{{ asset($o->file_slip) }}" data-name="{{ $o->name }}"
                                data-total="{{ number_format($o->total_price, 2) }}" data-at="{{ $o->transfer_money_datetime ? date('d/m/Y H:i', strtotime($o->transfer_money_datetime)) : '-' }}">ตรวจสลิป</button></td>
                        </tr>
                    @endforeach
                    </tbody></table></div>
            </div>
            <style>
                .swal2-container { z-index: 20000 !important; }
                .swal2-container .swal2-actions button { color: #fff !important; opacity: 1 !important; border: 0 !important; border-radius: .5rem !important; padding: .55rem 1.4rem !important; font-weight: 600 !important; box-shadow: none !important; }
                .swal2-container .swal2-actions .sp-ok { background: #16a34a !important; }
                .swal2-container .swal2-actions .sp-danger { background: #dc2626 !important; }
                .swal2-container .swal2-actions .sp-cancel { background: #64748b !important; }
            </style>
            <div id="slipModal" style="position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:9999;display:none;align-items:center;justify-content:center;padding:1rem">
                <div style="background:#fff;border-radius:1rem;max-width:520px;width:100%;max-height:92vh;overflow:auto;padding:1.2rem">
                    <h3 class="font-bold text-lg" id="sm-title">ตรวจสอบสลิป</h3>
                    <img id="sm-img" src="" alt="สลิป" style="width:100%;max-height:60vh;object-fit:contain;background:#f1f5f9;border-radius:.6rem;margin-top:.6rem">
                    <div id="sm-meta" style="font-size:.88rem;color:#475569;margin:.7rem 0;line-height:1.7"></div>
                    <form method="post" id="sm-form" style="display:flex;gap:.6rem;justify-content:flex-end;flex-wrap:wrap">
                        @csrf
                        <input type="hidden" name="note" id="sm-note">
                        <button type="button" class="btn btn-outline-secondary" id="sm-close">ปิด</button>
                        <button type="button" class="btn btn-outline-danger" id="sm-reject">ไม่ผ่าน</button>
                        <button type="button" class="btn btn-warning" id="sm-approve">ยอดตรง อนุมัติ</button>
                    </form>
                </div>
            </div>
            @endif

            <div class="grid grid-cols-12 gap-5">
                <div class="col-span-12 ">

                    <div class="ol-panel intro-y mt-4">
                        <div class="ol-filters">
                            <div class="ol-f">
                                <label>วันที่เริ่มต้น</label>
                                <input type="date" name="date_start" class="form-control myCustom date_start" value="{{ date('Y-m-01') }}">
                            </div>
                            <div class="ol-f">
                                <label>วันที่สิ้นสุด</label>
                                <input type="date" name="date_end" class="form-control myCustom date_end" value="{{ date('Y-m-t') }}">
                            </div>
                            <div class="ol-f ol-grow">
                                <label>รหัสผู้ซื้อ</label>
                                <div class="ol-inp"><i data-lucide="user" class="w-4 h-4"></i><input type="text" name="user_name" class="form-control myLike" placeholder="เช่น 0534768" autocomplete="off"></div>
                            </div>
                            <div class="ol-f ol-grow">
                                <label>เลขออเดอร์</label>
                                <div class="ol-inp"><i data-lucide="search" class="w-4 h-4"></i><input type="text" name="code_order" class="form-control myLike" placeholder="เช่น SP2612060001" autocomplete="off"></div>
                            </div>
                            <button type="button" class="btn btn-outline-secondary ol-reset" id="olReset"><i data-lucide="rotate-ccw" class="w-4 h-4 mr-1"></i> ล้างตัวกรอง</button>
                        </div>
                        <div class="ol-quick">
                            <span>ช่วงเวลา</span>
                            <button type="button" class="ol-chip" data-range="today">วันนี้</button>
                            <button type="button" class="ol-chip" data-range="7">7 วันล่าสุด</button>
                            <button type="button" class="ol-chip" data-range="month">เดือนนี้</button>
                            <button type="button" class="ol-chip" data-range="lastmonth">เดือนที่แล้ว</button>
                        </div>
                    </div>

                    <div class="ol-panel intro-y mt-3 ol-tools">
                        <div class="ol-tool-group">
                            <a class="btn btn-sm btn-outline-pending orderexport"><i data-lucide="download" class="w-4 h-4 mr-1"></i> Export</a>
                            <a class="btn btn-sm btn-pending tracking_no_sort" target="_blank"><i data-lucide="arrow-down-up" class="w-4 h-4 mr-1"></i> เรียงลำดับขนส่ง</a>
                            <div class="dropdown">
                                <button type="button" class="dropdown-toggle btn btn-sm btn-primary" aria-expanded="false" data-tw-toggle="dropdown"><i data-lucide="printer" class="w-4 h-4 mr-1"></i> ออกใบปะหน้า</button>
                                <div class="dropdown-menu">
                                    <ul class="dropdown-content">
                                        <li>
                                            <p class="dropdown-item report_pdf" data-type="all"><i data-lucide="truck" class="w-4 h-4 mr-2"></i> ทั้งหมด</p>
                                            @foreach ($Shipping_type as $val)
                                                <p class="dropdown-item report_pdf" data-type="{{ $val->name }}"><i data-lucide="truck" class="w-4 h-4 mr-2"></i> {{ $val->name }}</p>
                                            @endforeach
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <a class="btn btn-sm btn-primary all_bill" target="_blank"><i data-lucide="files" class="w-4 h-4 mr-1"></i> ใบรายละเอียดสินค้าหลายใบ</a>
                        </div>
                        <form id="importorder" method="post" enctype="multipart/form-data" class="ol-import">
                            @csrf
                            <label class="ol-file"><i data-lucide="upload" class="w-4 h-4 mr-1"></i><span id="olFileName">เลือกไฟล์ Import</span>
                                <input name="excel" type="file" id="olFile" hidden></label>
                            <button type="submit" class="btn btn-sm btn-outline-primary">Import</button>
                            <small class="text-danger excel_err _err"></small>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <div class="table-responsive">
                    <table id="table_orders" class="table table-report">
                    </table>
                        </div>
                    </div>
                </div>
            </div>


    <!-- BEGIN: Modal Content -->
    <div id="tracking" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <form action="{{ route('tracking_no') }}" method="post">
                @csrf
                <div class="modal-content">
                    <!-- BEGIN: Modal Header -->
                    <div class="modal-header">
                        <h2 class="font-medium text-base mr-auto">อัพเดทรหัสจัดส่งสินค้า</h2>
                    </div>
                    <!-- END: Modal Header -->
                    <!-- BEGIN: Modal Body -->
                    <div class="modal-body grid grid-cols-12 gap-4 gap-y-3">
                        <div class="col-span-12 sm:col-span-4">
                            <label for="modal-form-1" class="form-label">รหัส</label>
                            <input id="code_order" name="code_order" readonly type="text" class="form-control">
                        </div>
                        <div class="col-span-12 sm:col-span-4">
                            <label for="modal-form-2" class="form-label">รหัสจัดส่งสินค้า</label>
                            <input id="tracking_no" name="tracking_no" type="text" required class="form-control">
                        </div>
                        <div class="col-span-12 sm:col-span-4">
                            <label for="modal-form-6" class="form-label">ขนส่ง</label>
                            <select id="type" name="tracking_type" class="form-select">
                                <option value="Kerry">Kerry</option>
                                <option value="Flash">Flash</option>
                                <option value="Ems">Ems</option>
                            </select>
                        </div>

                    </div>
                    <!-- END: Modal Body -->
                    <!-- BEGIN: Modal Footer -->
                    <div class="modal-footer">
                        <button type="button" data-tw-dismiss="modal"
                            class="btn btn-outline-secondary w-20 mr-1">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary w-20">บันทึก</button>
                    </div>
                    <!-- END: Modal Footer -->
                </div>
            </form>
        </div>
    </div>
    <!-- END: Modal Content -->


    <div id="import_excel" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    Import Excel
                </div>
                <form action="" method="post">
                    <div class="modal-body p-10 text-center">
                        <input type="file" class="form-control" required>
                    </div>

                    <div class="modal-footer">
                        <button type="button" data-tw-dismiss="modal"
                            class="btn btn-outline-secondary w-20 mr-1">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary w-20">ตกลง</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection



@section('script')
    {{-- BEGIN data_table_branch --}}
    <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.2/js/dataTables.buttons.min.js"></script>
    @include('backend.orders_list.data_table_orders')
    {{-- END data_table_branch --}}

    <script>
        function printErrorMsg(msg) {
            console.log(msg);
            $('._err').text('');
            $.each(msg, function(key, value) {
                $('.' + key + '_err').text(`*${value}*`);
            });
        }
    </script>


    <script>
        $('.report_pdf').click(function() {
            let type = $(this).data('type');
            let date_start = $('.date_start').val();
            let date_end = $('.date_end').val();



            if (date_start == '' && date_end == '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาเลือก',
                    text: 'วันที่เริ่มต้น วันที่สิ้นสุด',
                    showCancelButton: false,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'ปิด',
                })
            } else {



                // บน serve ใช้อันนี้
                // let path = `/demo/admin/orders/report_order_pdf/${type}/${date_start}/${date_end}`

                // local
                let path = `/admin/orders/report_order_pdf/${type}/${date_start}/${date_end}`
                let full_url = location.protocol + '//' + location.host + path;


                window.open(`${full_url}`);
            }



        });
    </script>




    <script>
        $('.tracking_no_sort').click(function() {
            let date_start = $('.date_start').val();
            let date_end = $('.date_end').val();

            if (date_start == '' && date_end == '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาเลือก',
                    text: 'วันที่เริ่มต้น วันที่สิ้นสุด',
                    showCancelButton: false,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'ปิด',
                })
            } else {

                Swal.fire({
                        title: 'รอสักครู่...',
                        html: 'ระบบกำลังประมวลผล',
                        didOpen: () => {
                            Swal.showLoading()
                        },
                    }),

                    $.ajax({
                        url: "{{ route('tracking_no_sort') }}",
                        type: 'post',
                        data: {
                            '_token': '{{ csrf_token() }}',
                            'date_start': date_start,
                            'date_end': date_end
                        },
                        success: function(data) {
                            Swal.close();
                            Swal.fire({
                                icon: 'success',
                                title: 'ทำรายการสำเร็จ',
                                text: '',
                                showCancelButton: false,
                                confirmButtonColor: '#3085d6',
                                confirmButtonText: 'ปิด',
                            })
                        }

                    });
            }
        });
    </script>


    <script>
        $('.all_bill').click(function() {


            let date_start = $('.date_start').val();
            let date_end = $('.date_end').val();

            if (date_start == '' && date_end == '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาเลือก',
                    text: 'วันที่เริ่มต้น วันที่สิ้นสุด',
                    showCancelButton: false,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'ปิด',
                })
            } else {
                Swal.fire({
                        title: 'รอสักครู่...',
                        html: 'ระบบกำลังเตรียมไฟล์ PDF...',
                        didOpen: () => {
                            Swal.showLoading()
                        },
                    }),

                    $.ajax({
                        url: "{{ route('view_detail_oeder_pdf') }}",
                        type: 'post',
                        data: {
                            '_token': '{{ csrf_token() }}',
                            'date_start': date_start,
                            'date_end': date_end
                        },
                        success: function(data) {
                            Swal.close();
                        const path = '/pdf/result.pdf';
                            window.open(path, "_blank");


                        }
                    });
            }

        });
    </script>



    <script>
        $('.orderexport').click(function() {

            let date_start = $('.date_start').val();
            let date_end = $('.date_end').val();


            if (date_start == '' && date_end == '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาเลือก',
                    text: 'วันที่เริ่มต้น วันที่สิ้นสุด',
                    showCancelButton: false,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'ปิด',
                })
            } else {
                // บน Demo
                const path = '/demo/admin/orderexport' + '/' + date_start + '/' + date_end;
                // const path = '/mlm/admin/orderexport' + '/' + date_start + '/' + date_end;
                window.open(path, "_blank");
            }

        });
    </script>


    <script>
        $('#importorder').submit(function(e) {
            e.preventDefault();
            var formData = new FormData($(this)[0]);

            Swal.fire({
                    title: 'รอสักครู่...',
                    html: 'ระบบกำลังประมวลผล',
                    didOpen: () => {
                        Swal.showLoading()
                    },
                }),

                $.ajax({
                    url: '{{ route('importorder') }}',
                    method: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(data) {

                        var error_excel = data.error_excel;
                        var error_msg = data.error;

                        if (data.status == "success") {
                            Swal.close();
                            Swal.fire({
                                icon: 'success',
                                title: `บันทึกข้อมูลเรียบร้อย`,
                                confirmButtonColor: '#84CC18',
                                confirmButtonText: 'ยืนยัน',
                                timer: 3000,
                            }).then((result) => {
                                if (result.value) {
                                    window.location.reload();
                                }
                            });
                        }

                        if (error_msg) {
                            Swal.close();
                            printErrorMsg(data.error);
                        }
                        if (error_excel) {
                            error_modal(error_excel);

                        }

                    }
                });
        });
    </script>



    <script>
        function error_modal(data) {
            var ms = [];
            data.forEach((val, key) => {
                ms += `<p class="text-left ml-5" >แถวที่ ${val.row} : ${val.error}</p>`
            });

            Swal.fire({
                icon: 'error',
                title: `ข้อมูลไม่ครบถ้วน`,
                html: `${ms}`,
                confirmButtonColor: '#84CC18',
                confirmButtonText: 'ยืนยัน',
            }).then((result) => {
                if (result.value) {
                    window.location.reload();
                }
            });
        }
    </script>

    <script>
    (function () {
        var modal = document.getElementById('slipModal'); if (!modal) return;
        var form = document.getElementById('sm-form'), base = @json(url('admin/salepage_setting/orders')), current = null;
        document.querySelectorAll('.js-slip').forEach(function (b) { b.addEventListener('click', function () {
            current = b.dataset.code;
            document.getElementById('sm-title').textContent = 'ตรวจสอบสลิป ' + current;
            document.getElementById('sm-img').src = b.dataset.img;
            var m = document.getElementById('sm-meta'); m.innerHTML = '';
            [['ผู้สั่งซื้อ', b.dataset.name], ['ยอดที่ต้องได้รับ', '฿' + b.dataset.total], ['วันเวลาโอนตามสลิป (ระบบอ่านจากสลิป)', b.dataset.at]].forEach(function (r) {
                var d = document.createElement('div'); d.textContent = r[0] + ': ' + r[1]; m.appendChild(d); });
            if (b.dataset.auto) { var a = document.createElement('div'); a.style.cssText = 'color:#b91c1c;background:#fef2f2;border-radius:.5rem;padding:.4rem .6rem;margin-top:.3rem'; a.textContent = b.dataset.auto; m.appendChild(a); }
            modal.style.display = 'flex';
        }); });
        document.getElementById('sm-close').onclick = function () { modal.style.display = 'none'; };
        modal.addEventListener('click', function (e) { if (e.target === modal) modal.style.display = 'none'; });
        document.getElementById('sm-approve').onclick = function () {
            Swal.fire({ icon: 'question', title: 'อนุมัติสลิป?', text: 'ออเดอร์จะเข้ารายการคำสั่งซื้อรอจัดส่ง', showCancelButton: true, confirmButtonText: 'อนุมัติ', cancelButtonText: 'ยกเลิก', confirmButtonColor: '#16a34a', cancelButtonColor: '#64748b', reverseButtons: true, customClass: { confirmButton: 'sp-ok', cancelButton: 'sp-cancel' } })
              .then(function (r) { if (r.isConfirmed) { form.action = base + '/' + current + '/approve'; form.submit(); } });
        };
        document.getElementById('sm-reject').onclick = function () {
            Swal.fire({ title: 'ไม่ผ่านการตรวจสลิป', input: 'text', inputPlaceholder: 'เหตุผล (ถ้ามี)', showCancelButton: true, confirmButtonText: 'ยืนยัน', cancelButtonText: 'ยกเลิก', confirmButtonColor: '#dc2626', cancelButtonColor: '#64748b', reverseButtons: true, customClass: { confirmButton: 'sp-danger', cancelButton: 'sp-cancel' } })
              .then(function (r) { if (r.isConfirmed) { document.getElementById('sm-note').value = r.value || ''; form.action = base + '/' + current + '/reject'; form.submit(); } });
        };
    })();
    </script>

    @include('backend.orders_list._ol_filter_js')
@endsection
