@extends('layouts.backend.app_new')
@php
    $PO = \App\Services\PurchaseOrderService::class;
    $who = function ($id) use ($users) { return $id ? ($users[$id] ?? ('#' . $id)) : '-'; };
    $dt = function ($v) { return $v ? date('d/m/Y H:i', strtotime($v)) : ''; };
@endphp

@section('css')
@include('backend.purchase_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('purchase_orders') }}">ใบสั่งซื้อ (PO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $po->po_no }}</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">

    {{-- หัว + ปุ่ม --}}
    <div class="col-span-12 flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-medium mr-2">{{ $po->po_no }}</h2>
        <span class="po-badge {{ $po->status }}">{{ $PO::label($po->status) }}</span>
        <div class="ml-auto flex flex-wrap gap-2">
            <a href="{{ route('purchase_orders_pdf', $po->id) }}" target="_blank" class="btn btn-outline-secondary">พิมพ์ PDF</a>
            @if ($can['edit'])
                <a href="{{ route('purchase_orders_edit', $po->id) }}" class="btn btn-outline-primary">แก้ไข</a>
            @endif
            @if ($can['submit'])
                <form method="post" action="{{ route('purchase_orders_submit', $po->id) }}" onsubmit="return confirm('ส่งใบสั่งซื้อนี้เพื่อขออนุมัติ?')">
                    @csrf <button class="btn btn-primary">ส่งอนุมัติ</button>
                </form>
            @endif
            @if ($can['approve'])
                <form method="post" action="{{ route('purchase_orders_reject', $po->id) }}" class="js-reason" data-field="reject_note" data-ask="เหตุผลที่ตีกลับ (ผู้สร้างจะเห็นข้อความนี้)">
                    @csrf <input type="hidden" name="reject_note"> <button class="btn btn-outline-warning">ตีกลับ</button>
                </form>
                <form method="post" action="{{ route('purchase_orders_approve', $po->id) }}" onsubmit="return confirm('อนุมัติใบสั่งซื้อ {{ $po->po_no }} ยอด {{ number_format($po->total, 2) }} บาท?')">
                    @csrf <button class="btn btn-success text-white">อนุมัติ</button>
                </form>
            @endif
            @if ($can['cancel'])
                <form method="post" action="{{ route('purchase_orders_cancel', $po->id) }}" class="js-reason" data-field="cancel_note" data-ask="เหตุผลที่ยกเลิกใบสั่งซื้อ">
                    @csrf <input type="hidden" name="cancel_note"> <button class="btn btn-outline-danger">ยกเลิก PO</button>
                </form>
            @endif
        </div>
    </div>

    @if ($po->status === 'draft' && $po->reject_note)
        <div class="col-span-12 po-alert danger"><b>ถูกตีกลับโดย {{ $who($po->rejected_by) }}</b> {{ $dt($po->rejected_at) }} — {{ $po->reject_note }}</div>
    @endif
    @if ($po->status === 'cancelled')
        <div class="col-span-12 po-alert danger"><b>ยกเลิกโดย {{ $who($po->cancelled_by) }}</b> {{ $dt($po->cancelled_at) }} — {{ $po->cancel_note }}</div>
    @endif
    @if ($selfApprovalBlocked)
        <div class="col-span-12 po-alert warn">คุณเป็นผู้สร้างหรือผู้ส่งอนุมัติ PO นี้ จึงอนุมัติเองไม่ได้ — ต้องให้ผู้มีสิทธิ์อนุมัติคนอื่นเป็นผู้อนุมัติ</div>
    @endif

    {{-- ข้อมูล --}}
    <div class="col-span-12 lg:col-span-6 po-card">
        <h3>ผู้ขาย</h3>
        <dl class="po-kv">
            <dt>ชื่อ</dt><dd class="font-medium">{{ $po->supplier_name }}</dd>
            <dt>ที่อยู่</dt><dd style="white-space:pre-line">{{ $po->supplier_address ?: '-' }}</dd>
            <dt>เลขผู้เสียภาษี</dt><dd>{{ $po->supplier_tax_id ?: '-' }}</dd>
            <dt>ผู้ติดต่อ / โทร</dt><dd>{{ $po->supplier_contact ?: '-' }} {{ $po->supplier_phone ? '· ' . $po->supplier_phone : '' }}</dd>
            <dt>เงื่อนไขชำระ</dt><dd>{{ $po->payment_term ?: '-' }}</dd>
        </dl>
    </div>
    <div class="col-span-12 lg:col-span-6 po-card">
        <h3>เอกสาร</h3>
        <dl class="po-kv">
            <dt>วันที่สั่งซื้อ</dt><dd>{{ date('d/m/Y', strtotime($po->order_date)) }}</dd>
            <dt>กำหนดรับของ</dt><dd>{{ $po->expected_date ? date('d/m/Y', strtotime($po->expected_date)) : '-' }}</dd>
            <dt>คลังที่รับ</dt><dd>{{ $po->warehouse_id_fk && isset($places['warehouse'][$po->warehouse_id_fk]) ? $places['warehouse'][$po->warehouse_id_fk]->w_code . ' : ' . $places['warehouse'][$po->warehouse_id_fk]->w_name : '-' }}</dd>
            <dt>ผู้สร้าง</dt><dd>{{ $who($po->created_by) }} <span class="text-slate-500">{{ $dt($po->created_at) }}</span></dd>
            <dt>ส่งอนุมัติ</dt><dd>{{ $po->submitted_by ? $who($po->submitted_by) : '-' }} <span class="text-slate-500">{{ $dt($po->submitted_at) }}</span></dd>
            <dt>ผู้อนุมัติ</dt><dd>{{ $po->approved_by ? $who($po->approved_by) : '-' }} <span class="text-slate-500">{{ $dt($po->approved_at) }}</span></dd>
            @if ($po->note)<dt>หมายเหตุ</dt><dd style="white-space:pre-line">{{ $po->note }}</dd>@endif
        </dl>
    </div>

    {{-- รายการ --}}
    <div class="col-span-12 po-card overflow-auto">
        <h3>รายการสินค้า</h3>
        <table class="po-table">
            <thead>
                <tr>
                    <th>#</th><th>รหัส SKU</th><th>รายการ</th>
                    <th class="num">จำนวน</th><th class="num">ราคา/หน่วย</th><th class="num">จำนวนเงิน</th>
                    <th class="num">รับแล้ว</th><th class="num">ค้างรับ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $i => $it)
                    @php $remain = $it->qty - $it->received_qty; @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $it->sku_code ?: '-' }}</td>
                        <td>{{ $it->name }}</td>
                        <td class="num">{{ number_format($it->qty) }} {{ $it->unit_name }}</td>
                        <td class="num">{{ number_format($it->unit_price, 2) }}</td>
                        <td class="num">{{ number_format($it->amount, 2) }}</td>
                        <td class="num {{ $it->received_qty > 0 ? 'text-success' : '' }}">{{ number_format($it->received_qty) }}</td>
                        <td class="num {{ $remain > 0 && $po->status !== 'cancelled' ? 'text-warning font-medium' : '' }}">{{ number_format($remain) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="num text-slate-500">รวมเป็นเงิน</td><td class="num">{{ number_format($po->subtotal, 2) }}</td><td colspan="2"></td></tr>
                @if ($po->discount > 0)
                    <tr><td colspan="5" class="num text-slate-500">ส่วนลด</td><td class="num">-{{ number_format($po->discount, 2) }}</td><td colspan="2"></td></tr>
                @endif
                <tr><td colspan="5" class="num text-slate-500">{{ $PO::VAT_MODES[$po->vat_mode] ?? '' }} {{ $po->vat_mode !== 'none' ? rtrim(rtrim(number_format($po->vat_rate, 2), '0'), '.') . '%' : '' }}</td><td class="num">{{ number_format($po->vat_amount, 2) }}</td><td colspan="2"></td></tr>
                <tr style="font-weight:700"><td colspan="5" class="num">ยอดรวมทั้งสิ้น</td><td class="num">{{ number_format($po->total, 2) }}</td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>

    {{-- รับของ --}}
    @if ($can['receive'])
        <form method="post" action="{{ route('purchase_orders_receive', $po->id) }}" class="col-span-12 po-card overflow-auto" id="receive_form">
            @csrf
            <h3>รับของเข้าคลัง</h3>
            <div class="grid grid-cols-12 gap-3 mb-3">
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">วันที่รับ</label>
                    <input type="date" name="received_date" class="form-control" value="{{ old('received_date', now()->toDateString()) }}" required>
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">สาขา</label>
                    <select name="branch_id_fk" id="rc_branch" class="form-select" required>
                        <option value="">เลือกสาขา</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ old('branch_id_fk', $po->branch_id_fk) == $b->id ? 'selected' : '' }}>{{ $b->b_code }} : {{ $b->b_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">คลัง</label>
                    <select name="warehouse_id_fk" id="rc_warehouse" class="form-select" required>
                        <option value="">เลือกคลัง</option>
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}" data-branch="{{ $w->branch_id_fk }}" {{ old('warehouse_id_fk', $po->warehouse_id_fk) == $w->id ? 'selected' : '' }}>{{ $w->w_code }} : {{ $w->w_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">เลขที่ใบส่งของผู้ขาย</label>
                    <input type="text" name="supplier_doc_no" class="form-control" maxlength="100" value="{{ old('supplier_doc_no') }}">
                </div>
            </div>
            <table class="po-table">
                <thead>
                    <tr><th>รายการ</th><th class="num">ค้างรับ</th><th style="width:120px" class="num">รับครั้งนี้</th><th style="width:170px">เลข Lot</th><th style="width:160px">วันหมดอายุ</th></tr>
                </thead>
                <tbody>
                    @foreach ($items as $it)
                        @php $remain = $it->qty - $it->received_qty; @endphp
                        @if ($remain > 0)
                            <tr>
                                <td>{{ $it->sku_code ? $it->sku_code . ' - ' : '' }}{{ $it->name }}</td>
                                <td class="num">{{ number_format($remain) }} {{ $it->unit_name }}</td>
                                <td><input type="number" name="lines[{{ $it->id }}][qty]" class="form-control text-right" min="0" max="{{ $remain }}" step="1" value="{{ old('lines.' . $it->id . '.qty', $remain) }}"></td>
                                <td><input type="text" name="lines[{{ $it->id }}][lot_number]" class="form-control" maxlength="100" placeholder="{{ $po->po_no }}" value="{{ old('lines.' . $it->id . '.lot_number') }}"></td>
                                <td><input type="date" name="lines[{{ $it->id }}][lot_expired_date]" class="form-control" value="{{ old('lines.' . $it->id . '.lot_expired_date') }}"></td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
            <div class="mt-3">
                <label class="form-label">หมายเหตุ</label>
                <input type="text" name="note" class="form-control" maxlength="500" value="{{ old('note') }}">
            </div>
            <div class="flex justify-end mt-3">
                <button class="btn btn-success text-white" onclick="return confirm('ยืนยันรับของเข้าคลัง? สต็อกจะเพิ่มทันทีและแก้ไขย้อนหลังไม่ได้')">ยืนยันรับของเข้าคลัง</button>
            </div>
            <div class="text-xs text-slate-500 mt-2">เว้นว่างเลข Lot จะใช้เลขที่ PO แทน · ใส่จำนวน 0 สำหรับรายการที่ยังไม่มาส่ง</div>
        </form>
    @endif

    {{-- ประวัติการรับของ --}}
    @if ($receipts->count())
        <div class="col-span-12 po-card overflow-auto">
            <h3>ประวัติการรับของ</h3>
            @foreach ($receipts as $r)
                <div class="mb-3">
                    <div class="font-medium">{{ $r->receipt_no }}
                        <span class="text-slate-500 font-normal text-sm">
                            · {{ date('d/m/Y', strtotime($r->received_date)) }}
                            · {{ $places['warehouse'][$r->warehouse_id_fk]->w_name ?? '-' }}
                            · โดย {{ $who($r->received_by) }}
                            @if ($r->supplier_doc_no) · ใบส่งของ {{ $r->supplier_doc_no }} @endif
                        </span>
                    </div>
                    <table class="po-table mt-1">
                        @foreach ($receiptItems[$r->id] ?? [] as $ri)
                            <tr>
                                <td>{{ $ri->sku_code ? $ri->sku_code . ' - ' : '' }}{{ $ri->name }}</td>
                                <td class="num">{{ number_format($ri->qty) }} {{ $ri->unit_name }}</td>
                                <td>Lot {{ $ri->lot_number }}</td>
                                <td>{{ $ri->lot_expired_date ? 'หมดอายุ ' . date('d/m/Y', strtotime($ri->lot_expired_date)) : '' }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @if ($r->note)<div class="text-xs text-slate-500 mt-1">{{ $r->note }}</div>@endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@section('script')
@include('backend.admin_role._flash')
<script>
    $('.js-reason').on('submit', function (e) {
        var $f = $(this), field = $f.data('field');
        if ($f.find('[name=' + field + ']').val()) return true;
        e.preventDefault();
        var reason = window.prompt($f.data('ask'));
        if (reason === null) return false;
        reason = $.trim(reason);
        if (!reason) { Swal.fire({ icon: 'warning', title: 'กรุณาระบุเหตุผล' }); return false; }
        $f.find('[name=' + field + ']').val(reason);
        $f[0].submit(); // native submit (ไม่ผ่าน handler นี้ซ้ำ)
    });
    function rcFilter() {
        var b = $('#rc_branch').val();
        $('#rc_warehouse option[data-branch]').each(function () {
            var show = !b || $(this).data('branch') == b;
            $(this).prop('hidden', !show);
            if (!show && $(this).is(':selected')) $('#rc_warehouse').val('');
        });
    }
    $('#rc_branch').on('change', rcFilter); rcFilter();
</script>
@endsection
