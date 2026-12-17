@extends('layouts.backend.app_new')

@section('head')
    {{-- select2 --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection

@section('css')
    <!-- dropify -->
    <link rel="stylesheet" href="{{ asset('backend/dist/css/dropify.min.css') }}">
    <!-- summernote -->
    <link rel="stylesheet" href="{{ asset('backend/dist/summernote-0.8.18-dist/summernote-lite.min.css') }}">

    <style>
        .modal .modal-dialog {
            width: 700px;
        }

        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #aaa;
            border-radius: 3px;
            padding: 5px;
            background-color: transparent;
            padding: 4px;
            width: 50px;
        }

        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #aaa;
            border-radius: 3px;
            padding: 5px;
            background-color: transparent;
            margin-left: 3px;
            margin-bottom: 10px;
        }

        .dataTables_wrapper .dataTables_paginate {
            float: right;
            text-align: right;
            padding-top: 0.75em;
        }

        /* BEGIN จัดการ Stock สินค้า */
        .stock-box { border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 14px; }
        .stock-box__head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .stock-box__title { display: flex; align-items: center; font-weight: 600; }
        .stock-box__auto { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; cursor: pointer;
            background: #eef2ff; color: #3730a3; border-radius: 999px; padding: 4px 10px; }
        .stock-box__hint { font-size: 12px; color: #64748b; margin: 6px 0 10px; }
        .stock-row { display: grid; grid-template-columns: 1fr 110px 130px auto; gap: 8px; align-items: end;
            background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px; margin-bottom: 6px; }
        .stock-row .s-info { grid-column: 1 / -1; font-size: 11px; color: #64748b; margin-top: -2px; }
        .stock-row .select2-container { width: 100% !important; }
        .stock-row > div:first-child { position: relative; } /* จุดอ้างอิงของ dropdown */
        .stock-row .select2-dropdown { z-index: 60; }
        .stock-row .select2-container .select2-selection--single { height: 31px; border-color: #e2e8f0; }
        .stock-row .select2-container .select2-selection__rendered { line-height: 29px; font-size: 13px; }
        .stock-row .select2-container .select2-selection__arrow { height: 29px; }
        .stock-row label { display: block; font-size: 11px; color: #64748b; margin-bottom: 2px; }
        .stock-row .form-control { padding: 4px 8px; font-size: 13px; }
        .stock-onhand { display: flex; align-items: center; justify-content: center; height: 31px; border-radius: 6px;
            font-weight: 600; font-size: 13px; background: #f1f5f9; }
        .stock-onhand.ok { background: #dcfce7; color: #166534; }
        .stock-onhand.low { background: #fef9c3; color: #854d0e; }
        .stock-onhand.out { background: #fee2e2; color: #991b1b; }
        .stock-onhand.new { background: #f1f5f9; color: #64748b; font-weight: 400; font-size: 11px; }
        .stock-box__summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 10px;
            border-top: 1px solid #e2e8f0; padding-top: 10px; }
        .stock-stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; text-align: center; padding: 8px; }
        .stock-stat__num { font-size: 20px; font-weight: 700; line-height: 1.2; }
        .stock-stat__label { font-size: 11px; color: #64748b; }
        .stock-box__foot { font-size: 11px; color: #64748b; margin-top: 8px; }
        .stock-badge { display: inline-block; font-size: 11px; border-radius: 999px; padding: 1px 8px; margin-top: 2px; }
        .stock-badge.ok { background: #dcfce7; color: #166534; }
        .stock-badge.low { background: #fef9c3; color: #854d0e; }
        .stock-badge.out { background: #fee2e2; color: #991b1b; }
        @media (max-width: 640px) {
            .stock-row { grid-template-columns: 1fr 1fr; }
            .stock-row > div:first-child { grid-column: 1 / -1; }
        }
        /* END จัดการ Stock สินค้า */
    </style>
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">จัดการสินค้า</a></li>
        <li class="breadcrumb-item active" aria-current="page">เพิ่มสินค้า</li>
    </ol>
</nav>
@endsection
@section('content')


            {{-- BEGIN TABLE --}}
            <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-4">
            <div class="mb-4 flex flex-wrap gap-2">
                <a href="{{ route('products') }}" 
                class="btn shadow-md {{ empty($cat) ? 'bg-warning text-black' : 'bg-info text-dark' }}">
                สินค้าทั้งหมด
                </a>

                @foreach ($Product_cate as $cat)
                       <a href="{{ route('products',['cat' => $cat->id]) }}" 
                class="btn shadow-md {{ (isset($cat) && $cat == '2') ? 'bg-warning text-black' : 'bg-info text-dark' }}">
                {{ $cat->category_name }}
                </a> 
                @endforeach
      
                <button class="btn shadow-md bg-success text-white " data-tw-toggle="modal" data-tw-target="#add_product"
                        onclick="product_add()">
                    + เพิ่มสินค้า
                </button>


            </div>


            </div>
            <div class="card-block" style="margin-top:10px;">
      <div class="row">
    <div class="col-12 dt-responsive table-responsive">
                         <table id="table_product" class="table table-striped table-bordered w-100">
                            <thead class="thead_txt_center">
                                <tr style="width:100%;">
                                    <th style="text-align:center;">ลำดับ</th>
                                    <th style="text-align:center;">ภาพสินค้า</th>
                                    <th style="text-align:center;">ชื่อสินค้า</th>
                                    <th style="text-align:center;">ประเภทสินค้า</th>
                                    <th style="text-align:center;">ราคา</th>
                                    <th style="text-align:center;">PV</th>
                                    <th>Slide No.</th>
                                    <th style="text-align:center;">Status</th>
                                    <th >Action</th>
                                </tr>
                            </thead>
                            <tbody class="tbody_txt_center">
                                @if (isset($Product))
                                    @foreach ($Product as $item => $value)
                           
                                        <tr>
                                            <td style="text-align:center;">{{ $item + 1 }}</td>
                                            <td style="text-align:center;">
                                               <img src="{{ asset(@$value->img_url . '' . $value->product_img) }}" width="100">
                                            </td>
                                            <td style="text-align:center;">
                                                <p> {{ isset($value) ? $value->product_name : '' }}</p>
                                                @if (isset($stock_sets[$value->products_id]))
                                                    @php $sets = $stock_sets[$value->products_id]; @endphp
                                                    <span class="stock-badge {{ $sets <= 0 ? 'out' : ($sets <= 5 ? 'low' : 'ok') }}">
                                                        {{ $sets <= 0 ? 'สินค้าหมด' : 'สต็อก ' . number_format($sets) . ' ชุด' }}
                                                    </span>
                                                @endif
                                            </td>

                                                <td style="text-align:center;">
                                                <p> {{ isset($value) ? $value->category_name : '' }}</p>
                                            </td>
                                      

                                               <td style="text-align:center;">
                                                <p> {{ isset($value) ? number_format($value->member_price) : '' }}</p>
                                            </td>


                                               <td style="text-align:center;">
                                                <p> {{ isset($value) ? number_format($value->pv) : '' }}</p>
                                            </td>
                                            
                                            <td> Slide No.
                                                {{ isset($value->orderby) ? $value->orderby : '' }}
                                                <br> <button onclick="slide_no({{ $value->products_id }})" data-tw-toggle="modal"
                                                    data-tw-target="#slideModal" class="btn btn-primary btn-round btn-mini">
                                                    แก้ไขลำดับสไลด์</button>
                                            </td>

                                            <td style="text-align:center;">
                                                @if (isset($value->status))
                                                    @if ($value->status == 1)
                                                        <button
                                                            class="btn btn-sm btn-warning mr-2 text-success">เปิดการใช้งาน
                                                        </button>
                                                    @else
                                                        <button class="btn btn-sm btn-warning mr-2 text-danger">ปิดการใช้งาน
                                                        </button>
                                                    @endif
                                                @endif
                                            </td>
                                            <td>
                                                <div class="row">
                                                    <div class="offset-4 col-1">
                                                        {{-- <button onclick="edit_modal({{ $value->products_id }})" class="btn btn-info btn-round btn-mini">แก้ไข</button> --}}
                                                        <button class="btn btn-sm btn-warning mr-2" data-tw-toggle="modal"
                                                            data-tw-target="#edit_product"
                                                            onclick="editProduct({{ $value->products_id }})"><i
                                                                class="fa-solid fa-pen-to-square"></i></button>
                                                        {{-- <button onclick="del_user({{ $value->products_id }})"
                                                            class="btn btn-sm btn-warning mr-2"><i
                                                                class="fa-solid fa-square-minus"></i></button> --}}
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {{-- <table id="table_product" class="table table-report">
            </table> --}}


    <!-- BEGIN: Modal Content -->
    <div id="add_product" class="modal" data-tw-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog ">
            <div class="modal-content">
                {{ Form::open(['route' => ['product/store'], 'id' => 'product-upload', 'autocomplete' => 'off', 'enctype' => 'multipart/form-data']) }}
                <!-- BEGIN: Modal Header -->
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">เพิ่มสินค้า</h2>
                    <a data-tw-dismiss="modal" href="javascript:;"> <i data-lucide="x" class="w-8 h-8 text-slate-400"></i>
                    </a>
                </div> <!-- END: Modal Header -->
                <!-- BEGIN: Modal Body -->
                <div class="modal-body grid grid-cols-12 gap-4 gap-y-3 bg-slate-100/50">
                    <div class="col-span-12">
                        <div>
                            <label for="regular-form-1" class="form-label">Product Name <span style="color: red">*</span> :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="product_name" id="product_name" type="text"
                                class="form-control" required>
                        </div>
                    </div>

                    <div class="col-span-12">
                        <div>
                            <label for="regular-form-1" class="form-label">Image <span style="color: red"> (jpeg, jpg,png) ขนาด 500 x 500 px</span> :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input type="file" name="product_img" id="input-file-now" class="dropify"
                                data-default-file="DROP IMAGE (jpeg, jpg, png)" required />
                        </div>
                    </div>

                    <div class="col-span-12">
                        <div>
                            <label for="regular-form-1" class="form-label">Product Title :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="product_title" id="product_title" type="text"
                                class="form-control">
                        </div>
                    </div>

                    <div class="col-span-12">
                        <div>
                            <label for="regular-form-1" class="form-label">Descriptions :
                            </label>
                            <textarea class="summernote_ed1" rows="3" name="product_descrip" id="regular-form-1" placeholder="Text"></textarea>
                        </div>
                    </div>

                    <div class="col-span-12">
                        <div>
                            <label for="regular-form-1" class="form-label">Product Details :
                            </label>
                            <textarea class="summernote_ed1" rows="3" name="products_details" id="regular-form-1" placeholder="Text"></textarea>
                        </div>
                    </div>

                    <div class="col-span-4">
                        <div>
                            <label for="regular-form-1" class="form-label">Product Cost-Price :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="cost_price" id="cost_price" type="number" step='0.01'
                                placeholder='0.00' value="0" class="form-control">
                        </div>
                    </div>

                    <div class="col-span-4">
                        <div>
                            <label for="regular-form-1" class="form-label">Product Selling-Price :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="selling_price" id="selling_price" type="number"
                                step='0.01' placeholder='0.00' value="0" class="form-control">
                        </div>
                    </div>

                    <div class="col-span-4">
                        <div>
                            <label for="regular-form-1" class="form-label">Product Member-Price :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="member_price" id="member_price" type="number"
                                step='0.01' placeholder='0.00' value="0" class="form-control">
                        </div>
                    </div>

                    <div class="col-span-4">
                        <div>
                            <label for="regular-form-1" class="form-label">Product PV :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="product_pv" id="product_pv" type="number" placeholder='0'
                                class="form-control">
                        </div>
                    </div>
                    
                    <div class="col-span-4">
                        <div>
                            <label for="regular-form-1" class="form-label">คืนยอดเงิน eWallet :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <input id="regular-form-1" name="eWallet" value="0" type="number" placeholder='0'
                                class="form-control">
                        </div>
                    </div>
                    <div class="col-span-4">
                        <div>
                            <label for="regular-form-1" class="form-label">ค่าขนส่ง <span style="color: red">*</span> :
                                <span class="text-danger name_err _err"></span>
                            </label>
                            <select type="text" class="rounded" name="status_shipping" id="status_shipping"
                                style="width:100%; padding: 4px; font-size:14px;" required>
                                <option value="" selected>เลือกสถานะ</option>
                                <option value="Y"> คิดค่าส่ง </option>
                                <option value="N"> ไม่คิดค่าส่ง </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-span-12">
                        <div>
                            <select type="text" class="rounded" name="select_category" id="select_category"
                                style="width:100%; padding: 4px; font-size:14px;" required>
                                <option value="" selected>กรุณาเลือกหมวดหมู่สินค้า *</option>
                                @if (isset($Product_cate))
                                    @foreach ($Product_cate as $item => $value)

                                        <option value="{{ $value->id }}">{{ $value->category_name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-span-6">
                        <div>
                            <select type="text" class="rounded" name="select_unit" id="select_unit"
                                style="width:100%; padding: 4px; font-size:14px;"  required>
                                <option value="" selected>กรุณาเลือกหน่วยสินค้า *</option>
                                @if (isset($Product_unit))
                                    @foreach ($Product_unit as $item => $value)
                                        <option value="{{ $value->id }}">{{ $value->product_unit }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-span-6">
                        <div>
                            <select type="text" class="rounded" name="select_size" id="select_size"
                                style="width:100%; padding: 4px; font-size:14px;" required>
                                <option value="" selected>กรุณาเลือกขนาดสินค้า *</option>
                                @if (isset($Product_size))
                                    @foreach ($Product_size as $item => $value)
                                        <option value="{{ $value->id }}">{{ $value->size }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-span-12">

                    </div>

                    <div class="col-span-6">
                        <div>
                            <select type="text" class="rounded" name="select_product_lang" id="select_product_lang"
                                style="width:100%; padding: 4px; font-size:14px;">
                                {{-- <option value="" selected>เลือกภาษา</option>
                                <option value="0">EN</option> --}}
                                <option value="1" selected>TH</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-span-6">
                        <div>
                            <select type="text" class="rounded" name="status" id="status"
                                style="width:100%; padding: 4px; font-size:14px;" required>
                                <option value="" selected>เลือกสถานะ *</option>
                                <option value="0">ปิดการใช้งาน</option>
                                <option value="1">เปิดการใช้งาน</option>
                            </select>
                        </div>
                    </div>
 

                    @include('backend.product._stock_items', ['prefix' => 'add'])

                    <div class="col-span-12">
                        <div class="box_materials">

                        </div>
                    </div>
                </div> <!-- END: Modal Body -->

                <!-- BEGIN: Modal Footer -->
                {{-- <input type="hidden" name="id" id="id"> --}}
                <div class="modal-footer">
                    {{-- <button type="button" data-tw-dismiss="modal"
                            class="btn btn-outline-danger w-20 mr-1">ไม่ผ่าน</button> --}}
                    {{-- <button type="submit" class="btn btn-outline-success  w-20">ตกลง</button> --}}
                    <button type="submit" id="submit" class="btn btn-outline-success  w-20">ตกลง</button>
                </div>
                <!-- END: Modal Footer -->
                {{ Form::close() }}
            </div>
        </div>
    </div> <!-- END: Modal Content -->

    <!--OPEN: Slide No. Modal -->
    <div id="slideModal" class="modal" data-tw-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog ">
            <div class="modal-content">
                {{ Form::open([
                    'route' => 'product/slide/update', 
                    'id' => 'gen_form', 
                    'autocomplete' => 'off', 
                    'enctype' => 'multipart/form-data'
                ]) }}
                <!-- BEGIN: Modal Header -->
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Edit Slide No.</h2>
                    <a data-tw-dismiss="modal" href="javascript:;"> <i data-lucide="x"
                            class="w-8 h-8 text-slate-400"></i>
                    </a>
                </div> <!-- END: Modal Header -->
                {{-- <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Edit Slide No.</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div> --}}
                <div class="modal-body grid grid-cols-12 gap-4 gap-y-3 bg-slate-100/50">
                    <div class="col-span-12">
                        <div>
                            <label for="regular-form-1" class="form-label">Slide :
                            </label>
                            <label id="show_slide_no">
                            </label>
                            <input type="hidden" name="show_id" id="show_id">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    {{-- <button type="button" data-tw-dismiss="modal"
                            class="btn btn-outline-danger w-20 mr-1">ไม่ผ่าน</button> --}}
                    {{-- <button type="submit" class="btn btn-outline-success  w-20">ตกลง</button> --}}
                    <button type="submit" id="submit" class="btn btn-outline-success  w-20">ตกลง</button>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
    <!--END: Slide No. Modal -->


    @include('backend.product.product_edit')

@endsection

@section('script')
    <!-- dropify -->
    <script src="{{ asset('backend/dist/js/dropify.min.js') }}"></script>
    <!-- summernote -->
    <script src="{{ asset('backend/dist/summernote-0.8.18-dist/summernote-lite.min.js') }}"></script>

    {{-- select2 --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.2/js/buttons.html5.min.js"></script>
    {{-- BEGIN DataTable --}}
    <script>
    $(document).ready(function() {
    $('#table_product').DataTable({
        paging: true,    // เปิดการแบ่งหน้า
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        info: true,
        order: [],       // คงลำดับตามที่ระบบเรียงมา (สินค้าล่าสุดก่อน)
        language: {
            search: 'ค้นหา:',
            lengthMenu: 'แสดง _MENU_ รายการ',
            info: 'แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ',
            infoEmpty: 'ไม่มีข้อมูล',
            infoFiltered: '(กรองจาก _MAX_ รายการ)',
            zeroRecords: 'ไม่พบข้อมูลที่ค้นหา',
            paginate: { first: 'แรก', last: 'สุดท้าย', next: '›', previous: '‹' }
        },
        searching: true, // เปิดช่องค้นหา
        scrollX: true,   // เปิด horizontal scroll ถ้าตารางยาวเกินหน้าจอ
        autoWidth: false, // ปรับ column อัตโนมัติ
        columnDefs: [
            { orderable: false, targets: [1, 8] } // ปิด sorting รูปและ Action
        ]
    });

    @if (!empty(Session::get('error')) && Session::get('error') == 'error')
        Swal.fire({
            title: 'Duplicate Mission name',
            icon: 'warning',
            confirmButtonColor: '#999999',
            confirmButtonText: 'Close'
        }).then((result) => {
            {{ Session::put('error', '-') }}
        });
    @endif
});


        /* ================= BEGIN จัดการ Stock สินค้า ================= */
        var stockRowSeq = 0;

        function stockBox(prefix) {
            return $('#stock_box_' + prefix);
        }

        // รายการวัตถุดิบ/SKU (จากหน้า จัดการสินค้า > วัตถุดิบ)
        var stockMaterials = @json($stock_materials);

        function stockMaterial(id) {
            id = parseInt(id, 10);
            return stockMaterials.find(function(m) { return m.id === id; }) || null;
        }

        function stockFillOptions($sel, selectedId) {
            $sel.empty().append('<option value="">— เลือกวัตถุดิบ / SKU —</option>');
            stockMaterials.forEach(function(m) {
                if (!m.active && m.id !== parseInt(selectedId, 10)) return; // ซ่อนตัวที่ปิดใช้งาน ยกเว้นที่สินค้านี้ใช้อยู่
                $('<option>').val(m.id).text(m.label + (m.active ? '' : ' (ปิดใช้งาน)')).appendTo($sel);
            });
            $sel.val(selectedId ? String(selectedId) : '');
        }

        function stockAddRow(prefix, d) {
            d = d || {};
            var i = stockRowSeq++;
            var n = 'stock_items[' + i + ']';
            var $row = $(
                '<div class="stock-row">' +
                    '<div><label>วัตถุดิบ / SKU</label><select class="form-select s-mat"></select></div>' +
                    '<div><label>จำนวนต่อชุด</label><input type="number" min="1" step="1" class="form-control s-qty" value="1"></div>' +
                    '<div><label>คงเหลือ (SKU)</label><div class="stock-onhand new">-</div></div>' +
                    '<div><button type="button" class="btn btn-sm btn-outline-danger s-del" title="ลบแถว">&times;</button></div>' +
                    '<div class="s-info"></div>' +
                '</div>');

            var $sel = $row.find('.s-mat').attr('name', n + '[materials_id]');
            $row.find('.s-qty').attr('name', n + '[qty]').val(d.qty || 1);
            stockFillOptions($sel, d.materials_id);
            stockBox(prefix).find('.stock-rows').append($row);
            if ($.fn.select2) {
                // ผูก dropdown กับช่องของแถวนี้ (ไม่ใช่ .modal) — modal เลื่อนได้ ทำให้ select2 คำนวณตำแหน่งเพี้ยนไปอยู่ด้านบน
                $sel.select2({ dropdownParent: $sel.parent(), width: '100%', placeholder: '— เลือกวัตถุดิบ / SKU —' });
            }
            stockShowMaterial($row);
            stockRecalc(prefix);
            return $row;
        }

        function stockShowMaterial($row) {
            var m = stockMaterial($row.find('.s-mat').val());
            var $b = $row.find('.stock-onhand');
            if (!m) {
                $row.data('onhand', null).data('alert', 0);
                $b.attr('class', 'stock-onhand new').text('-');
                $row.find('.s-info').text('');
                return;
            }
            $row.data('onhand', m.on_hand).data('alert', m.alert_qty);
            $b.attr('class', 'stock-onhand ' + m.state).text(Number(m.on_hand).toLocaleString() + (m.unit_name ? ' ' + m.unit_name : ''));
            $row.find('.s-info').text(
                [m.sku_code ? 'SKU ' + m.sku_code : 'ยังไม่มีรหัส SKU', m.barcode ? 'Barcode ' + m.barcode : null,
                 'Min Stock ' + m.alert_qty,
                 m.sellable !== m.on_hand ? 'หักยอดจองเหลือ ' + Number(m.sellable).toLocaleString() : null].filter(Boolean).join(' · ')
            );
        }

        function stockRecalc(prefix) {
            var $box = stockBox(prefix), sets = null, low = 0, out = 0, seen = {};
            $box.find('.stock-row').each(function() {
                var $r = $(this), mid = $r.find('.s-mat').val(), onHand = $r.data('onhand');
                var qty = parseInt($r.find('.s-qty').val(), 10) || 0;
                if (!mid || onHand === null || onHand === undefined || qty <= 0) return;
                var m = stockMaterial(mid);
                if (!seen[mid]) {
                    seen[mid] = true;
                    if (m.state === 'out') out++;
                    if (m.state === 'low') low++;
                }
                var s = Math.floor(Math.max(0, onHand) / qty);
                sets = sets === null ? s : Math.min(sets, s);
            });
            $box.find('.stock-sets').text(sets === null ? '-' : sets.toLocaleString());
            $box.find('.stock-low').text(low);
            $box.find('.stock-out').text(out);
        }

        function stockReset(prefix, stock) {
            var $box = stockBox(prefix);
            $box.find('.stock-rows').empty();
            stock = stock || { auto_deduct: false, items: [] };
            $box.find('.stock-auto').prop('checked', !!stock.auto_deduct);
            (stock.items || []).forEach(function(it) { stockAddRow(prefix, it); });
            if (!(stock.items || []).length) stockAddRow(prefix);
            stockRecalc(prefix);
            $box.find('.stock-section-flag').prop('disabled', false);
        }

        $(document).on('click', '.stock-add-row', function() {
            stockAddRow($(this).closest('.stock-box').data('prefix'));
        });
        $(document).on('click', '.stock-row .s-del', function() {
            var prefix = $(this).closest('.stock-box').data('prefix');
            $(this).closest('.stock-row').remove();
            stockRecalc(prefix);
        });
        $(document).on('input', '.stock-row .s-qty', function() {
            stockRecalc($(this).closest('.stock-box').data('prefix'));
        });
        $(document).on('change', '.stock-row .s-mat', function() {
            var $row = $(this).closest('.stock-row'), prefix = $(this).closest('.stock-box').data('prefix');
            var mid = $(this).val();
            if (mid && $(this).closest('.stock-rows').find('.s-mat').filter(function() { return $(this).val() === mid; }).length > 1) {
                Swal.fire({ icon: 'warning', title: 'เลือก SKU นี้ไปแล้ว', text: 'แก้จำนวนต่อชุดในแถวเดิมแทน' });
                $(this).val('').trigger('change.select2');
            }
            stockShowMaterial($row);
            stockRecalc(prefix);
        });
        // เพิ่มวัตถุดิบใหม่ในอีกแท็บแล้ว → โหลดรายการใหม่ โดยไม่เสียค่าที่กรอกไว้
        $(document).on('click', '.stock-refresh', function() {
            $.get('{{ route('product_stock_materials') }}', function(list) {
                stockMaterials = list;
                $('.stock-row').each(function() {
                    var $sel = $(this).find('.s-mat'), v = $sel.val();
                    stockFillOptions($sel, v);
                    $sel.trigger('change.select2');
                    stockShowMaterial($(this));
                });
                ['add', 'edit'].forEach(stockRecalc);
                Swal.fire({ icon: 'success', title: 'โหลดรายการวัตถุดิบใหม่แล้ว', timer: 1200, showConfirmButton: false });
            });
        });
        $(function() { stockReset('add'); });
        /* ================= END จัดการ Stock สินค้า ================= */

        function product_add() {
            $('#product-upload').attr('action', "{!! route('product/store') !!}");
            stockReset('add');
            $('#submit').text('Save');
            // $('#add_product').modal('show');
        }
 
        function editProduct(id) {

            $(`input[name="id"]`).val(id);
            $('#product-edit').attr('action', "{!! route('product/edit') !!}");
            // ยังไม่ส่งส่วน Stock จนกว่าจะโหลดข้อมูลของสินค้านี้เสร็จ
            stockBox('edit').find('.stock-section-flag').prop('disabled', true);
            stockBox('edit').find('.stock-rows').empty();
            $.ajax({
                type: 'GET',
                url: '{{ route('product/edit_data') }}',
                data: {
                    id: id
                },
                success: function(data) { 
                    var result = data.sql_product; 
                    console.log(result['wallet']);
                  
                    $('input[name^=product_name_update').val(result['product_name'])
                    $('input[name^=product_title_update').val(result['title'])
                    $('#product_descrip_update').summernote('code', result['descriptions']);
                    $('#products_details_update').summernote('code', result['products_details']);
                    $('input[name^=cost_price_update').val(result['cost_price'])
                    $('input[name^=selling_price_update').val(result['selling_price'])
                    $('input[name^=member_price_update').val(result['member_price'])
                    $('input[name^=product_pv_update').val(result['pv'])
                    $('#select_category_update').val(result['category_id'])
                    $('#select_unit_update').val(result['unit_id'])
                    $('#select_size_update').val(result['size_id'])
                    $('#select_product_lang_update').val(result['lang_id'])
                    $('#status_update').val(result['status'])
                    $('#eWallet_update').val(result['wallet'])
                    
                    $('#status_shipping_update').val(result['status_shipping']) 
                     var baseUrl = "{{ asset('') }}";  
                    var img = baseUrl + result['img_url'] + result['product_img'];

                    // set preview รูปเก่า
                    $('#preview-image').attr('src', img);

                    // clear ค่า input file (ป้องกันติดไฟล์เก่า)
                    $('#product_img_update').val('');
                    // append_detail_materals(data.materials);
                    stockReset('edit', data.stock);

                }
            });
            $('#submit').text('Save');
        }

        function del_user(id) {
            Swal.fire({
                title: "ต้องการลบข้อมูลหรือไม่ ?",
                text: "การลบข้อมูลจะทำให้ข้อมูลหายไปอย่างถาวร",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Delete'
            }).then((result) => {
                if (result.value) {
                    $.ajax({
                        type: "GET",
                        url: "{!! route('product/delete',['id'=>"+ id +"]) !!}",
                        success: function(data) {
                            Swal.fire({
                                title: "Sucess!",
                                text: "ลบข้อมูลสำเร็จ",
                                type: "success",
                            }).then(() => {
                                location.reload();
                            })
                        }
                    });
                }
            })
        }

        function slide_no(id) {
            $.ajax({
                'type': 'post',
                'url': "{{ route('product/get/slide') }}",
                'data': {
                    'id': id,
                    '_token': "{{ csrf_token() }}"
                },
                'dataType': 'json',
                'success': function(data) {
                    var option = '<select name="slide_no" class="form-control">';
                    for (var i = 0; i < data.count; i++) {
                        var slide = i + 1;
                        var selected = '';
                        if (data.Product.orderby == slide) {
                            selected = 'selected';
                        }
                        option += '<option value="' + slide + '" ' + selected + '> Slide No. ' + slide +
                            '</option>';
                    }
                    option += '</select>';
                    // $('#slideModal').modal();
                    $('#submit').text('Save');
                    $("#show_id").val(data.Product.id);
                    $('#show_slide_no').empty();
                    $('#show_slide_no').append(option);

                }
            });
        }
    </script>
    {{-- BEGIN DataTable --}}

    <script type="text/javascript">
        $(document).ready(function() {
            // Basic
            $('.dropify').dropify();
            // Used events
            var drEvent = $('.dropify-event').dropify();
            drEvent.on('dropify.beforeClear', function(event, element) {
                return confirm("Do you really want to delete \"" + element.filename + "\" ?");
            });
            drEvent.on('dropify.afterClear', function(event, element) {
                alert('File deleted');
            });
        });
    </script>

    <!-- summernote -->
    <script type="text/javascript">
        $('.summernote_ed1').summernote({
            fontSizes: ['6', '8', '9', '10', '11', '12', '14', '16', '18', '20', '22', '24', '30', '36', '48', '64',
                '72'
            ],
            height: 80,
            popover: {
                // table: [
                //     ['custom', ['imageAttributes']],
                //     ['add', ['addRowDown', 'addRowUp', 'addColLeft', 'addColRight']],
                //     ['delete', ['deleteRow', 'deleteCol', 'deleteTable']],
                // ],
                // image: [
                //     ['resize', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'resizeNone']],
                //     ['float', ['floatLeft', 'floatRight', 'floatNone']],
                //     ['remove', ['removeMedia']],
                // ],
                // link: [
                //     ['link', ['linkDialogShow', 'unlink']],
                // ],
                air: [
                    ['color', ['color']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    // ['para', ['ul', 'paragraph']],
                    // ['table', ['table']],
                    // ['insert', ['link', 'picture']],
                ],
            },
            imageAttributes: {
                icon: '<i class="note-icon-pencil"/>',
                removeEmpty: false, // true = remove attributes | false = leave empty if present
                disableUpload: false // true = don't display Upload Options | Display Upload Options
            },
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['fontsize', ['fontsize']],
                // ['color', ['color']],
                // ['para', ['ul', 'ol', 'paragraph']],
                // ['height', ['height']],
                // ['table', ['table']],
                // ['insert', ['link', 'picture', 'video']],
            ]
        });

        //แก้ปัญหา copy paste ไม่ได้
        $('.summernote_ed1').on('summernote.paste', function(e, ne) {
            //get the text
            let inputText = ((ne.originalEvent || ne).clipboardData || window.clipboardData).getData('Text');
            // block default behavior
            ne.preventDefault();
            //modify paste text as plain text
            let modifiedText = inputText.replace(/\r?\n/g, '<br>');
            //put it back in editor
            document.execCommand('insertHtml', false, modifiedText);






        })

        var count_box_materials = 1;
        $(document).on("click", ".add_materials", function() {
            count_box_materials++;
            $('.box_materials').append(`
            <div id="" class="grid grid-cols-12 gap-4 gap-y-3 box_list_${count_box_materials}"  >
                <div class="col-span-4">
                        <div>
                            <label for="">วัตถุดิ</label>
                            <select type="text" class="rounded " name="materials[${count_box_materials}][id]"
                                style="width:100%; padding: 4px; font-size:14px;">
                                <option value="" selected>เลือกวัตถุดิบ</option>

                                @foreach ($materials as $key => $item)
                                    <option value="{{ $item->id }}">{{ $item->materials_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-span-4">
                        <label for="">จำนวน</label>
                        <input type="number" name="materials[${count_box_materials}][count]"  class="form-control">
                    </div>

                    <div class="col-span-4 my-auto ">
                        <p onclick='del_box_list(${count_box_materials})' class="btn btn-danger btn-sm mt-4 ">-</p>
                    </div>
                </div>
            `);
        });

 
        function append_detail_materals(data) {

            // console.log(data);
            $('.box_materials').empty();
            if (data.length > 0) {
                $('.materials_null').hide();
                data.forEach((val, key) => {

                    let btn_action = ''
                    if (key == 0) {
                        btn_action = '<p  class="btn btn-success btn-sm mt-4 add_materials">+</p>';
                    } else {
                        btn_action = `<p onclick="del_box_list(${key})" class="btn btn-danger btn-sm mt-4">-</p>`;
                    }


                    $('.box_materials').append(`
            <div  class="grid grid-cols-12 gap-4 gap-y-3 box_list_${key}"  >
                <div class="col-span-4">
                        <div class="edit_product_materials_${key}">
                            <label for="">วัตถุดิ</label>
                            <select type="text" class="rounded  " name="materials[${key}][id]"
                                style="width:100%; padding: 4px; font-size:14px;">
                                <option value="" selected>เลือกวัตถุดิบ</option>

                                @foreach ($materials as $key => $item)
                                    <option value="{{ $item->id }}">{{ $item->materials_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-span-4">
                        <label for="">จำนวน</label>
                        <input type="number" name="materials[${key}][count]"  class="form-control product_materials_number_${key}">
                    </div>

                    <div class="col-span-4 my-auto ">
                        ${btn_action}
                    </div>
                </div>
            `);
                    $(`.edit_product_materials_${key} select`).val(val.matreials_id);
                    $(`.product_materials_number_${key}`).val(val.matreials_count);
                });




            } else {
                $('.materials_null').show();
            }

        }


        function del_box_list(id) {
            console.log(id);
            $(`.box_list_${id}`).remove();
        }
    </script>
@endsection
