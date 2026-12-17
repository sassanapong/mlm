@extends('layouts.backend.app_new')
@php
    $isEdit = (bool) $so->id;
    $oldItems = old('items');
    $rows = $oldItems !== null
        ? collect($oldItems)->map(function ($r) { return (object) $r; })->values()
        : $items->map(function ($i) {
            // บรรทัดเก่าแบบ SKU ไม่มี product_id: แสดงชื่อเดิมไว้ให้เลือกสินค้า (set) ใหม่
            return (object) ['product_id' => $i->product_id, 'unit_name' => $i->unit_name, 'qty' => $i->qty, 'unit_price' => $i->unit_price,
                'legacy_name' => $i->product_id ? null : $i->name];
        });
    $vatMode = old('vat_mode', $so->vat_mode);
@endphp

@section('css')
@include('backend.sales_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('sales_orders') }}">ใบสั่งขาย (SO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $isEdit ? 'แก้ไข ' . $so->so_no : 'สร้างใบสั่งขาย' }}</li>
    </ol>
</nav>
@endsection

@section('content')
<form method="post" action="{{ $isEdit ? route('sales_orders_update', $so->id) : route('sales_orders_store') }}" id="so_form">
    @csrf
    <div class="grid grid-cols-12 gap-5 mt-5">

        @if ($so->reject_note)
            <div class="col-span-12 so-alert danger"><b>ถูกตีกลับ:</b> {{ $so->reject_note }}</div>
        @endif

        {{-- ลูกค้า --}}
        <div class="col-span-12 lg:col-span-7 so-card">
            <h3>ลูกค้า (Customer)</h3>
            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-12">
                    <label class="form-label">ชื่อลูกค้า <span class="text-danger">*</span></label>
                    <input type="text" name="customer_name" class="form-control" list="customer_list" value="{{ old('customer_name', $so->customer_name) }}" required maxlength="255">
                    <datalist id="customer_list">
                        @foreach ($customers as $s)<option value="{{ $s["customer_name"] }}">@endforeach
                    </datalist>
                </div>
                <div class="col-span-12">
                    <label class="form-label">ที่อยู่</label>
                    <textarea name="customer_address" class="form-control" rows="2">{{ old('customer_address', $so->customer_address) }}</textarea>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">เลขประจำตัวผู้เสียภาษี</label>
                    <input type="text" name="customer_tax_id" class="form-control" value="{{ old('customer_tax_id', $so->customer_tax_id) }}" maxlength="30">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">เบอร์โทร</label>
                    <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone', $so->customer_phone) }}" maxlength="50">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">ผู้ติดต่อ</label>
                    <input type="text" name="customer_contact" class="form-control" value="{{ old('customer_contact', $so->customer_contact) }}" maxlength="255">
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">เงื่อนไขการชำระ</label>
                    <input type="text" name="payment_term" class="form-control" value="{{ old('payment_term', $so->payment_term) }}" maxlength="100" placeholder="เช่น เครดิต 30 วัน">
                </div>
            </div>
        </div>

        {{-- เอกสาร --}}
        <div class="col-span-12 lg:col-span-5 so-card">
            <h3>ข้อมูลเอกสาร</h3>
            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-6">
                    <label class="form-label">วันที่สั่งขาย <span class="text-danger">*</span></label>
                    <input type="date" name="order_date" class="form-control" value="{{ old('order_date', $so->order_date) }}" required>
                </div>
                <div class="col-span-6">
                    <label class="form-label">กำหนดส่งของ</label>
                    <input type="date" name="delivery_date" class="form-control" value="{{ old('delivery_date', $so->delivery_date) }}">
                </div>
                <div class="col-span-6">
                    <label class="form-label">สาขาตั้งต้น (ส่งของ)</label>
                    <select name="branch_id_fk" id="so_branch" class="form-select">
                        <option value="">-</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ old('branch_id_fk', $so->branch_id_fk) == $b->id ? 'selected' : '' }}>{{ $b->b_code }} : {{ $b->b_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-6">
                    <label class="form-label">คลังตั้งต้น (ส่งของ)</label>
                    <select name="warehouse_id_fk" id="so_warehouse" class="form-select">
                        <option value="">-</option>
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}" data-branch="{{ $w->branch_id_fk }}" {{ old('warehouse_id_fk', $so->warehouse_id_fk) == $w->id ? 'selected' : '' }}>{{ $w->w_code }} : {{ $w->w_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12">
                    <label class="form-label">หมายเหตุ</label>
                    <textarea name="note" class="form-control" rows="3">{{ old('note', $so->note) }}</textarea>
                </div>
            </div>
        </div>

        {{-- รายการ --}}
        <div class="col-span-12 so-card overflow-auto">
            <h3>รายการสินค้า</h3>
            <div class="text-slate-500 text-xs mb-2">
                เลือกจากสินค้า (set) ในเมนูสินค้า แบบเดียวกับที่ลูกค้าซื้อหน้าบ้าน ตอนส่งของระบบจะตัดสต็อก SKU ที่ผูกไว้กับ set ให้เอง
                — แสดงเฉพาะสินค้าที่ผูกวัตถุดิบ/SKU แล้ว ไม่เจอสินค้าที่ต้องการ? ผูก SKU ให้สินค้านั้นในเมนูสินค้าก่อน แล้วรีเฟรชหน้านี้
            </div>
            <table class="so-table" id="so_items">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th>สินค้า (set)</th>
                        <th style="width:90px">หน่วย</th>
                        <th style="width:110px" class="num">จำนวน</th>
                        <th style="width:130px" class="num">ราคา/หน่วย</th>
                        <th style="width:130px" class="num">จำนวนเงิน</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <button type="button" class="btn btn-outline-secondary btn-sm mt-3" id="so_add_row">+ เพิ่มรายการ</button>

            <div class="flex justify-end mt-4">
                <table style="min-width:340px; font-size:14px">
                    <tr><td class="text-slate-500 py-1">รวมเป็นเงิน</td><td class="num" id="t_subtotal">0.00</td></tr>
                    <tr>
                        <td class="text-slate-500 py-1">ส่วนลด</td>
                        <td class="num"><input type="number" step="0.01" min="0" name="discount" id="so_discount" class="form-control text-right" style="width:140px;display:inline-block" value="{{ old('discount', $so->discount) }}"></td>
                    </tr>
                    <tr>
                        <td class="text-slate-500 py-1">
                            <select name="vat_mode" id="so_vat_mode" class="form-select form-select-sm" style="width:auto;display:inline-block">
                                @foreach (\App\Services\PurchaseOrderService::VAT_MODES as $k => $label)
                                    <option value="{{ $k }}" {{ $vatMode === $k ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" min="0" max="100" name="vat_rate" id="so_vat_rate" class="form-control form-control-sm" style="width:64px;display:inline-block" value="{{ old('vat_rate', $so->vat_rate) }}"> %
                        </td>
                        <td class="num" id="t_vat">0.00</td>
                    </tr>
                    <tr style="font-weight:700; font-size:16px"><td class="py-2">ยอดรวมทั้งสิ้น</td><td class="num" id="t_total">0.00</td></tr>
                </table>
            </div>
        </div>

        <div class="col-span-12 flex justify-end gap-2">
            <a href="{{ $isEdit ? route('sales_orders_show', $so->id) : route('sales_orders') }}" class="btn btn-outline-secondary w-24">ยกเลิก</a>
            <button type="submit" name="action" value="draft" class="btn btn-outline-primary">บันทึกร่าง</button>
            <button type="submit" name="action" value="submit" class="btn btn-primary" onclick="return confirm('บันทึกและส่งอนุมัติ? หลังส่งแล้วจะแก้ไขไม่ได้จนกว่าจะถูกตีกลับ')">บันทึก & ส่งอนุมัติ</button>
        </div>
    </div>
</form>
@endsection

@section('script')
@include('backend.admin_role._flash')
<script>
    var soSeq = 0;

    function money(n) {
        return (Math.round(n * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var soProducts = @json($products);

    function soProduct(id) {
        id = parseInt(id, 10);
        return soProducts.find(function (m) { return m.id === id; }) || null;
    }

    function soAddRow(d) {
        d = d || {};
        var i = soSeq++, n = 'items[' + i + ']';
        var $tr = $('<tr>' +
            '<td class="row-no"></td>' +
            '<td><select class="form-select i-mat"></select><div class="i-hint text-xs text-slate-500 mt-1"></div></td>' +
            '<td><input type="text" class="form-control i-unit" readonly tabindex="-1" style="background:#f1f5f9"></td>' +
            '<td><input type="number" min="1" step="1" class="form-control text-right i-qty"></td>' +
            '<td><input type="number" min="0" step="0.01" class="form-control text-right i-price"></td>' +
            '<td class="num i-amount">0.00</td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger i-del">&times;</button></td>' +
            '</tr>');
        var $sel = $tr.find('.i-mat').attr('name', n + '[product_id]');
        $sel.append('<option value="">— เลือกสินค้า (set) —</option>');
        soProducts.forEach(function (m) {
            if (!m.active && m.id !== parseInt(d.product_id, 10)) return;
            $('<option>').val(m.id).text(m.label + (m.active ? '' : ' (ปิดใช้งาน)')).appendTo($sel);
        });
        $sel.val(d.product_id && soProduct(d.product_id) ? String(d.product_id) : '');
        $tr.data('legacy', d.legacy_name || '');
        $tr.find('.i-unit').val((soProduct(d.product_id) || {}).unit_name || (d.legacy_name ? '' : d.unit_name) || '');
        $tr.find('.i-qty').attr('name', n + '[qty]').val(d.qty || '');
        $tr.find('.i-price').attr('name', n + '[unit_price]').val(d.unit_price !== undefined ? d.unit_price : '');
        $('#so_items tbody').append($tr);
        soShowHint($tr);
        soRecalc();
    }

    function soShowHint($tr) {
        var m = soProduct($tr.find('.i-mat').val());
        if (!m) {
            var legacy = $tr.data('legacy');
            $tr.find('.i-hint').text(legacy ? 'รายการเดิม (SKU): ' + legacy + ' — กรุณาเลือกสินค้า (set) แทน' : '');
            return null;
        }
        $tr.find('.i-hint').text('ประกอบด้วย ' + m.components + ' · ทำได้จากสต็อกรวม ' + Number(m.on_hand).toLocaleString() + (m.unit_name ? ' ' + m.unit_name : ''));
        return m;
    }

    function soRecalc() {
        var sub = 0;
        $('#so_items tbody tr').each(function (idx) {
            var $r = $(this);
            $r.find('.row-no').text(idx + 1);
            var amt = (parseInt($r.find('.i-qty').val(), 10) || 0) * (parseFloat($r.find('.i-price').val()) || 0);
            amt = Math.round(amt * 100) / 100;
            $r.find('.i-amount').text(money(amt));
            sub += amt;
        });
        var disc = parseFloat($('#so_discount').val()) || 0, rate = parseFloat($('#so_vat_rate').val()) || 0;
        var base = Math.max(0, sub - disc), mode = $('#so_vat_mode').val(), vat = 0, total = base;
        if (mode === 'exclude') { vat = Math.round(base * rate) / 100; total = base + vat; }
        else if (mode === 'include') { vat = Math.round(base * rate / (100 + rate) * 100) / 100; }
        $('#so_vat_rate').prop('disabled', mode === 'none');
        $('#t_subtotal').text(money(sub));
        $('#t_vat').text(money(vat));
        $('#t_total').text(money(total));
    }

    function filterWarehouses() {
        var b = $('#so_branch').val();
        $('#so_warehouse option[data-branch]').each(function () {
            var show = !b || $(this).data('branch') == b;
            $(this).prop('hidden', !show);
            if (!show && $(this).is(':selected')) $('#so_warehouse').val('');
        });
    }

    $(function () {
        var rows = @json($rows);
        (rows.length ? rows : [{}]).forEach(soAddRow);

        $('#so_add_row').on('click', function () { soAddRow(); });
        $(document).on('click', '.i-del', function () {
            if ($('#so_items tbody tr').length > 1) { $(this).closest('tr').remove(); soRecalc(); }
        });
        $(document).on('input change', '.i-qty, .i-price, #so_discount, #so_vat_mode, #so_vat_rate', soRecalc);
        $(document).on('change', '.i-mat', function () {
            var $r = $(this).closest('tr'), m = soShowHint($r);
            if (!m) { $r.find('.i-unit').val(''); return; }
            $r.find('.i-unit').val(m.unit_name || '');
            $.get('{{ route('sales_orders_sku') }}', { product_id: m.id }, function (res) {
                // ราคาตั้งต้น: ราคาขาย SO ล่าสุดของ set นี้ ถ้ายังไม่เคยขาย ใช้ราคาขายในเมนูสินค้า
                var price = res.last_price !== null ? res.last_price : res.selling_price;
                if (price === null) return;
                if (!$r.find('.i-price').val()) $r.find('.i-price').val(price);
                $r.find('.i-hint').text($r.find('.i-hint').text() + (res.last_price !== null ? ' · ราคาขายล่าสุด ' : ' · ราคาขาย ') + money(price));
                soRecalc();
            });
        });
        var soCustomers = @json($customers);
        $('input[name=customer_name]').on('change', function () {
            var c = soCustomers.find(function (x) { return x.customer_name === $(this).val(); }.bind(this));
            if (!c) return;
            ['customer_address', 'customer_tax_id', 'customer_contact', 'customer_phone'].forEach(function (k) {
                var $f = $('[name=' + k + ']');
                if (!$f.val()) $f.val(c[k] || '');
            });
        });
        $('#so_branch').on('change', filterWarehouses);
        filterWarehouses();
    });
</script>
@endsection
