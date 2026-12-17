@extends('layouts.backend.app_new')

@section('head')
@endsection

@section('css')
<style>
    .mt-badge { display: inline-block; font-size: 12px; border-radius: 999px; padding: 1px 10px; white-space: nowrap; }
    .mt-badge.ok { background: #dcfce7; color: #166534; }
    .mt-badge.low { background: #fef9c3; color: #854d0e; }
    .mt-badge.out { background: #fee2e2; color: #991b1b; }
</style>
@endsection


@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">จัดการสินค้า</a></li>
        <li class="breadcrumb-item active" aria-current="page">วัตถุดิบ / SKU</li>
    </ol>
</nav>
@endsection
@section('content')

            {{-- BEGIN TABLE --}}
            <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-4">
                <div class="">
                    <button class="btn btn-primary shadow-md mr-2" data-tw-toggle="modal"
                        data-tw-target="#add_product_materials" onclick="resetMaterialForm()">
                        + เพิ่มวัตถุดิบ / SKU
                    </button>
                </div>
                <div class="text-slate-500 text-sm ml-2">
                    รายการนี้ใช้เลือกในหน้า จัดการสินค้า (จัดการ Stock) และใบสั่งซื้อ (PO) — สต็อกนับที่แต่ละ SKU
                </div>
            </div>

            <div class="card-block" style="margin-top:10px;">
                <div class="row">
                    <div class="dt-responsive table-responsive">
                        <table id="table_product_materials" style="width:100%;"
                            class="table table-striped table-bordered nowrap">
                            <thead class="thead_txt_center">
                                <tr style="width:100%;">
                                    <th style="text-align:center;">#</th>
                                    <th>รหัส SKU</th>
                                    <th>ชื่อวัตถุดิบ / สินค้าย่อย</th>
                                    <th>Barcode</th>
                                    <th style="text-align:right;">คงเหลือ</th>
                                    <th style="text-align:right;">Min Stock</th>
                                    <th style="text-align:center;">ใช้ในสินค้า</th>
                                    <th style="text-align:center;">Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody class="tbody_txt_center">
                                @foreach ($materials as $key => $item)
                                    @php
                                        $qty = $onHand[$item->id] ?? 0;
                                        $state = \App\Services\StockService::state($sellable[$item->id], (int) $item->alert_qty);
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td class="font-medium">{{ $item->sku_code ?: '-' }}</td>
                                        <td>{{ $item->materials_name }}</td>
                                        <td>{{ $item->barcode ?: '-' }}</td>
                                        <td style="text-align:right;">
                                            <span class="mt-badge {{ $state }}">{{ number_format($qty) }} {{ $item->unit_name }}</span>
                                            @if ($sellable[$item->id] != $qty)
                                                <div style="font-size:11px;color:#64748b;">หักยอดจองเหลือ {{ number_format($sellable[$item->id]) }}</div>
                                            @endif
                                        </td>
                                        <td style="text-align:right;">{{ number_format((int) $item->alert_qty) }}</td>
                                        <td style="text-align:center;">{{ $usedIn[$item->id] ?? 0 }}</td>
                                        <td style="text-align:center;">
                                            @if ($item->status == 1)
                                                <span class="text-success">เปิดการใช้งาน</span>
                                            @else
                                                <span class="text-danger">ปิดการใช้งาน</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-warning mr-2" data-tw-toggle="modal"
                                                data-tw-target="#edit_product_materials"
                                                onclick="edit_product_materials({{ $item->id }})"><i
                                                    class="fa-solid fa-pen-to-square"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {{-- END TABLE --}}

    @foreach (['add' => ['add_product_materials', 'add_materials', 'เพิ่มวัตถุดิบ / SKU'], 'edit' => ['edit_product_materials', 'edit_materials', 'แก้ไขวัตถุดิบ / SKU']] as $mode => [$modalId, $formId, $title])
    <div id="{{ $modalId }}" class="modal" data-tw-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog ">
            <div class="modal-content">
                <form id="{{ $formId }}" method="post">
                    <div class="modal-header">
                        <h2 class="font-medium text-base mr-auto">{{ $title }}</h2>
                        <a data-tw-dismiss="modal" href="javascript:;"> <i data-lucide="x"
                                class="w-8 h-8 text-slate-400"></i>
                        </a>
                    </div>
                    <div class="modal-body grid grid-cols-12 gap-4 gap-y-3 bg-slate-100/50">
                        @csrf
                        @if ($mode === 'edit')
                            <input type="hidden" name="materials_id" value="">
                        @endif
                        <div class="col-span-6">
                            <label class="form-label">รหัส SKU <span class="text-danger sku_code_err _err"></span></label>
                            <input name="sku_code" type="text" class="form-control" maxlength="50" placeholder="เช่น MDK001">
                        </div>
                        <div class="col-span-12">
                            <label class="form-label">ชื่อวัตถุดิบ / สินค้าย่อย * <span class="text-danger materials_name_err _err"></span></label>
                            <input name="materials_name" type="text" class="form-control" maxlength="255" placeholder="เช่น กาแฟภีม 39in1">
                        </div>
                        <div class="col-span-6">
                            <label class="form-label">Barcode <span class="text-danger barcode_err _err"></span></label>
                            <input name="barcode" type="text" class="form-control" maxlength="100">
                        </div>
                        <div class="col-span-4">
                            <label class="form-label">หน่วย</label>
                            <input name="unit_name" type="text" class="form-control" maxlength="50" placeholder="ห่อ">
                        </div>
                        <div class="col-span-4">
                            <label class="form-label" title="เมื่อคงเหลือหักยอดจอง ≤ ค่านี้ จะขึ้นสถานะ 'ใกล้หมด' (สีเหลือง) ในทุกหน้า">Min Stock <span class="text-danger alert_qty_err _err"></span></label>
                            <input name="alert_qty" type="number" min="0" step="1" class="form-control" value="0">
                        </div>
                        <div class="col-span-4">
                            <label class="form-label">สถานะ <span class="text-danger status_err _err"></span></label>
                            <select class="form-select" name="status">
                                <option value="1" selected>เปิดการใช้งาน</option>
                                <option value="0">ปิดการใช้งาน</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-20 mr-1">ยกเลิก</button>
                        <button type="submit" class="btn btn-outline-success w-20">ตกลง</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
@endsection

@section('script')
<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.2/js/dataTables.buttons.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#table_product_materials').DataTable({ order: [] });
        });
    </script>

    <script>
        function printErrorMsg($form, msg) {
            $form.find('._err').text('');
            $.each(msg, function(key, value) {
                $form.find('.' + key + '_err').text(`*${value}*`);
            });
        }

        function resetMaterialForm() {
            var $f = $('#add_materials');
            $f[0].reset();
            $f.find('._err').text('');
        }

        function submitMaterial(formSel, modalSel, url) {
            $(formSel).submit(function(e) {
                e.preventDefault();
                var $form = $(this);
                const myModal = tailwind.Modal.getInstance(document.querySelector(modalSel));
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: new FormData(this),
                    contentType: false,
                    processData: false,
                    success: function(data) {
                        if (data.status == "success") {
                            myModal.hide();
                            Swal.fire({
                                icon: 'success',
                                title: `บันทึกข้อมูลเรียบร้อย`,
                                confirmButtonColor: '#84CC18',
                                confirmButtonText: 'ยืนยัน',
                                timer: 3000,
                            }).then(() => window.location.reload());
                        } else {
                            printErrorMsg($form, data.error);
                        }
                    }
                });
            });
        }
        submitMaterial('#add_materials', '#add_product_materials', '{{ route('store_materials') }}');
        submitMaterial('#edit_materials', '#edit_product_materials', '{{ route('update_materials') }}');

        function edit_product_materials(id) {
            var $f = $('#edit_materials');
            $f.find('._err').text('');
            $.ajax({
                url: '{{ route('get_materials') }}',
                type: 'POST',
                data: { "_token": "{{ csrf_token() }}", id: id },
                success: function(data) {
                    ['materials_id', 'sku_code', 'materials_name', 'barcode', 'unit_name', 'alert_qty', 'status'].forEach(function(k) {
                        $f.find('[name=' + k + ']').val(k === 'materials_id' ? data.id : (data[k] === null ? '' : data[k]));
                    });
                }
            });
        }
    </script>
@endsection
