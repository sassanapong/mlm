@extends('layouts.backend.app_new')
@php
    $isEdit = (bool) $po->id;
    $oldItems = old('items');
    $rows = $oldItems !== null
        ? collect($oldItems)->map(function ($r) { return (object) $r; })->values()
        : $items->map(function ($i) { return (object) ['materials_id' => $i->materials_id, 'unit_name' => $i->unit_name, 'qty' => $i->qty, 'unit_price' => $i->unit_price]; });
    $vatMode = old('vat_mode', $po->vat_mode);
@endphp

@section('css')
@include('backend.purchase_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('purchase_orders') }}">ใบสั่งซื้อ (PO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $isEdit ? 'แก้ไข ' . $po->po_no : 'สร้างใบสั่งซื้อ' }}</li>
    </ol>
</nav>
@endsection

@section('content')
<form method="post" action="{{ $isEdit ? route('purchase_orders_update', $po->id) : route('purchase_orders_store') }}" id="po_form">
    @csrf
    <div class="grid grid-cols-12 gap-5 mt-5">

        @if ($po->reject_note)
            <div class="col-span-12 po-alert danger"><b>ถูกตีกลับ:</b> {{ $po->reject_note }}</div>
        @endif

        {{-- ผู้ขาย --}}
        <div class="col-span-12 lg:col-span-7 po-card">
            <h3>ผู้ขาย (Supplier)</h3>
            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-12">
                    <label class="form-label">ชื่อผู้ขาย <span class="text-danger">*</span></label>
                    <input type="text" name="supplier_name" class="form-control" list="supplier_list" value="{{ old('supplier_name', $po->supplier_name) }}" required maxlength="255">
                    <datalist id="supplier_list">
                        @foreach ($suppliers as $s)<option value="{{ $s }}">@endforeach
                    </datalist>
                </div>
                <div class="col-span-12">
                    <label class="form-label">ที่อยู่</label>
                    <textarea name="supplier_address" class="form-control" rows="2">{{ old('supplier_address', $po->supplier_address) }}</textarea>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">เลขประจำตัวผู้เสียภาษี</label>
                    <input type="text" name="supplier_tax_id" class="form-control" value="{{ old('supplier_tax_id', $po->supplier_tax_id) }}" maxlength="30">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">เบอร์โทร</label>
                    <input type="text" name="supplier_phone" class="form-control" value="{{ old('supplier_phone', $po->supplier_phone) }}" maxlength="50">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">ผู้ติดต่อ</label>
                    <input type="text" name="supplier_contact" class="form-control" value="{{ old('supplier_contact', $po->supplier_contact) }}" maxlength="255">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">เงื่อนไขการชำระ</label>
                    <input type="text" name="payment_term" class="form-control" value="{{ old('payment_term', $po->payment_term) }}" maxlength="100" placeholder="เช่น เครดิต 30 วัน">
                </div>
            </div>
        </div>

        {{-- เอกสาร --}}
        <div class="col-span-12 lg:col-span-5 po-card">
            <h3>ข้อมูลเอกสาร</h3>
            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-6">
                    <label class="form-label">วันที่สั่งซื้อ <span class="text-danger">*</span></label>
                    <input type="date" name="order_date" class="form-control" value="{{ old('order_date', $po->order_date) }}" required>
                </div>
                <div class="col-span-6">
                    <label class="form-label">กำหนดรับของ</label>
                    <input type="date" name="expected_date" class="form-control" value="{{ old('expected_date', $po->expected_date) }}">
                </div>
                <div class="col-span-6">
                    <label class="form-label">สาขาที่รับ</label>
                    <select name="branch_id_fk" id="po_branch" class="form-select">
                        <option value="">-</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ old('branch_id_fk', $po->branch_id_fk) == $b->id ? 'selected' : '' }}>{{ $b->b_code }} : {{ $b->b_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-6">
                    <label class="form-label">คลังที่รับ</label>
                    <select name="warehouse_id_fk" id="po_warehouse" class="form-select">
                        <option value="">-</option>
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}" data-branch="{{ $w->branch_id_fk }}" {{ old('warehouse_id_fk', $po->warehouse_id_fk) == $w->id ? 'selected' : '' }}>{{ $w->w_code }} : {{ $w->w_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12">
                    <label class="form-label">หมายเหตุ</label>
                    <textarea name="note" class="form-control" rows="3">{{ old('note', $po->note) }}</textarea>
                </div>
            </div>
        </div>

        {{-- รายการ --}}
        <div class="col-span-12 po-card overflow-auto">
            <h3>รายการสินค้า</h3>
            <div class="text-slate-500 text-xs mb-2">
                เลือกจากรายการวัตถุดิบ/SKU (ใช้สต็อกร่วมกับหน้าจัดการสินค้า) — ยังไม่มีในรายการ? เพิ่มที่
                <a href="{{ route('materials') }}" target="_blank" class="text-primary">จัดการสินค้า &gt; วัตถุดิบ / SKU</a> แล้วรีเฟรชหน้านี้
            </div>
            <table class="po-table" id="po_items">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th>วัตถุดิบ / SKU</th>
                        <th style="width:90px">หน่วย</th>
                        <th style="width:110px" class="num">จำนวน</th>
                        <th style="width:130px" class="num">ราคา/หน่วย</th>
                        <th style="width:130px" class="num">จำนวนเงิน</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <button type="button" class="btn btn-outline-secondary btn-sm mt-3" id="po_add_row">+ เพิ่มรายการ</button>

            <div class="flex justify-end mt-4">
                <table style="min-width:340px; font-size:14px">
                    <tr><td class="text-slate-500 py-1">รวมเป็นเงิน</td><td class="num" id="t_subtotal">0.00</td></tr>
                    <tr>
                        <td class="text-slate-500 py-1">ส่วนลด</td>
                        <td class="num"><input type="number" step="0.01" min="0" name="discount" id="po_discount" class="form-control text-right" style="width:140px;display:inline-block" value="{{ old('discount', $po->discount) }}"></td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 py-1">
                            <select name="vat_mode" id="po_vat_mode" class="form-select form-select-sm" style="width:auto;display:inline-block">
                                @foreach (\App\Services\PurchaseOrderService::VAT_MODES as $k => $label)
                                    <option value="{{ $k }}" {{ $vatMode === $k ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" min="0" max="100" name="vat_rate" id="po_vat_rate" class="form-control form-control-sm" style="width:64px;display:inline-block" value="{{ old('vat_rate', $po->vat_rate) }}"> %
                        </td>
                        <td class="num" id="t_vat">0.00</td>
                    </tr>
                    <tr style="font-weight:700; font-size:16px"><td class="py-2">ยอดรวมทั้งสิ้น</td><td class="num" id="t_total">0.00</td></tr>
                </table>
            </div>
        </div>

        <div class="col-span-12 flex justify-end gap-2">
            <a href="{{ $isEdit ? route('purchase_orders_show', $po->id) : route('purchase_orders') }}" class="btn btn-outline-secondary w-24">ยกเลิก</a>
            <button type="submit" name="action" value="draft" class="btn btn-outline-primary">บันทึกร่าง</button>
            <button type="submit" name="action" value="submit" class="btn btn-primary" onclick="return confirm('บันทึกและส่งอนุมัติ? หลังส่งแล้วจะแก้ไขไม่ได้จนกว่าจะถูกตีกลับ')">บันทึก & ส่งอนุมัติ</button>
        </div>
    </div>
</form>
@endsection

@section('script')
@include('backend.admin_role._flash')
<script>
    var poSeq = 0;

    function money(n) {
        return (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var poMaterials = @json($materials);

    function poMaterial(id) {
        id = parseInt(id, 10);
        return poMaterials.find(function (m) { return m.id === id; }) || null;
    }

    function poAddRow(d) {
        d = d || {};
        var i = poSeq++, n = 'items[' + i + ']';
        var $tr = $('<tr>' +
            '<td class="row-no"></td>' +
            '<td><select class="form-select i-mat"></select><div class="i-hint text-xs text-slate-500 mt-1"></div></td>' +
            '<td><input type="text" class="form-control i-unit" maxlength="50"></td>' +
            '<td><input type="number" min="0" step="1" class="form-control text-right i-qty"></td>' +
            '<td><input type="number" min="0" step="0.01" class="form-control text-right i-price"></td>' +
            '<td class="num i-amount">0.00</td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger i-del">&times;</button></td>' +
            '</tr>');
        var $sel = $tr.find('.i-mat').attr('name', n + '[materials_id]');
        $sel.append('<option value="">— เลือกวัตถุดิบ / SKU —</option>');
        poMaterials.forEach(function (m) {
            if (!m.active && m.id !== parseInt(d.materials_id, 10)) return;
            $('<option>').val(m.id).text(m.label + (m.active ? '' : ' (ปิดใช้งาน)')).appendTo($sel);
        });
        $sel.val(d.materials_id ? String(d.materials_id) : '');
        $tr.find('.i-unit').attr('name', n + '[unit_name]').val(d.unit_name || '');
        $tr.find('.i-qty').attr('name', n + '[qty]').val(d.qty || '');
        $tr.find('.i-price').attr('name', n + '[unit_price]').val(d.unit_price !== undefined ? d.unit_price : '');
        $('#po_items tbody').append($tr);
        poShowHint($tr);
        poRecalc();
    }

    function poShowHint($tr) {
        var m = poMaterial($tr.find('.i-mat').val());
        $tr.find('.i-hint').text(m ? 'คงเหลือ ' + Number(m.on_hand).toLocaleString() + (m.unit_name ? ' ' + m.unit_name : '') : '');
        return m;
    }

    function poRecalc() {
        var sub = 0;
        $('#po_items tbody tr').each(function (idx) {
            var $r = $(this);
            $r.find('.row-no').text(idx + 1);
            var amt = (parseInt($r.find('.i-qty').val(), 10) || 0) * (parseFloat($r.find('.i-price').val()) || 0);
            amt = Math.round(amt * 100) / 100;
            $r.find('.i-amount').text(money(amt));
            sub += amt;
        });
        var disc = parseFloat($('#po_discount').val()) || 0, rate = parseFloat($('#po_vat_rate').val()) || 0;
        var base = Math.max(0, sub - disc), mode = $('#po_vat_mode').val(), vat = 0, total = base;
        if (mode === 'exclude') { vat = Math.round(base * rate) / 100; total = base + vat; }
        else if (mode === 'include') { vat = Math.round(base * rate / (100 + rate) * 100) / 100; }
        $('#po_vat_rate').prop('disabled', mode === 'none');
        $('#t_subtotal').text(money(sub));
        $('#t_vat').text(money(vat));
        $('#t_total').text(money(total));
    }

    function filterWarehouses() {
        var b = $('#po_branch').val();
        $('#po_warehouse option[data-branch]').each(function () {
            var show = !b || $(this).data('branch') == b;
            $(this).prop('hidden', !show);
            if (!show && $(this).is(':selected')) $('#po_warehouse').val('');
        });
    }

    $(function () {
        var rows = @json($rows);
        (rows.length ? rows : [{}]).forEach(poAddRow);

        $('#po_add_row').on('click', function () { poAddRow(); });
        $(document).on('click', '.i-del', function () {
            if ($('#po_items tbody tr').length > 1) { $(this).closest('tr').remove(); poRecalc(); }
        });
        $(document).on('input change', '.i-qty, .i-price, #po_discount, #po_vat_mode, #po_vat_rate', poRecalc);
        $(document).on('change', '.i-mat', function () {
            var $r = $(this).closest('tr'), m = poShowHint($r);
            if (!m) return;
            $r.find('.i-unit').val(m.unit_name || '');
            $.get('{{ route('purchase_orders_sku') }}', { materials_id: m.id }, function (res) {
                if (res.last_price === null) return;
                if (!$r.find('.i-price').val()) $r.find('.i-price').val(res.last_price);
                $r.find('.i-hint').text($r.find('.i-hint').text() + ' · ราคาซื้อล่าสุด ' + money(res.last_price));
                poRecalc();
            });
        });
        $('#po_branch').on('change', filterWarehouses);
        filterWarehouses();
    });
</script>
@endsection
