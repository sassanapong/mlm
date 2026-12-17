@extends('layouts.backend.app_new')
@php
    $SO = \App\Services\SalesOrderService::class;
    $PO = \App\Services\PurchaseOrderService::class;
    $who = function ($id) use ($users) { return $id ? ($users[$id] ?? ('#' . $id)) : '-'; };
    $dt = function ($v) { return $v ? date('d/m/Y H:i', strtotime($v)) : ''; };
    $wh = function ($id) use ($places) { return $id && isset($places['warehouse'][$id]) ? $places['warehouse'][$id]->w_code . ' : ' . $places['warehouse'][$id]->w_name : '-'; };
@endphp

@section('css')
@include('backend.sales_order._style')
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('sales_orders') }}">ใบสั่งขาย (SO)</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $so->so_no }}</li>
    </ol>
</nav>
@endsection

@section('content')
<div class="grid grid-cols-12 gap-5 mt-5">

    {{-- หัว + ปุ่ม --}}
    <div class="col-span-12 flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-medium mr-2">{{ $so->so_no }}</h2>
        <span class="so-badge {{ $so->status }}">{{ $SO::label($so->status) }}</span>
        <div class="ml-auto flex flex-wrap gap-2">
            @adminCan(['so.view', 'so.create', 'so.approve', 'so.deliver'])
                <a href="{{ route('sales_orders_pdf', $so->id) }}" target="_blank" class="btn btn-outline-secondary">พิมพ์ PDF</a>
            @endadminCan
            @if ($can['edit'])
                <a href="{{ route('sales_orders_edit', $so->id) }}" class="btn btn-outline-primary">แก้ไข</a>
            @endif
            @if ($can['submit'])
                <form method="post" action="{{ route('sales_orders_submit', $so->id) }}" onsubmit="return confirm('ส่งใบสั่งขายนี้เพื่อขออนุมัติ?')">
                    @csrf <button class="btn btn-primary">ส่งอนุมัติ</button>
                </form>
            @endif
            @if ($can['reject'])
                <form method="post" action="{{ route('sales_orders_reject', $so->id) }}" class="js-reason" data-field="reject_note" data-ask="เหตุผลที่ตีกลับ (ผู้สร้างจะเห็นข้อความนี้)">
                    @csrf <input type="hidden" name="reject_note"> <button class="btn btn-outline-warning">ตีกลับ</button>
                </form>
            @endif
            @if ($can['approve'])
                <form method="post" action="{{ route('sales_orders_approve', $so->id) }}" onsubmit="return confirm('อนุมัติใบสั่งขาย {{ $so->so_no }} ยอด {{ number_format($so->total, 2) }} บาท?')">
                    @csrf <button class="btn btn-success text-white">อนุมัติ</button>
                </form>
            @endif
            @if ($can['close'])
                <form method="post" action="{{ route('sales_orders_close', $so->id) }}" class="js-reason" data-field="close_note" data-ask="เหตุผลที่ปิดใบ (ไม่ส่งของส่วนที่เหลือ)">
                    @csrf <input type="hidden" name="close_note"> <button class="btn btn-outline-secondary">ปิดใบ</button>
                </form>
            @endif
            @if ($can['cancel'])
                <form method="post" action="{{ route('sales_orders_cancel', $so->id) }}" class="js-reason" data-field="cancel_note" data-ask="เหตุผลที่ยกเลิกใบสั่งขาย">
                    @csrf <input type="hidden" name="cancel_note"> <button class="btn btn-outline-danger">ยกเลิก SO</button>
                </form>
            @endif
        </div>
    </div>

    @if ($so->status === 'draft' && $so->reject_note)
        <div class="col-span-12 so-alert danger"><b>ถูกตีกลับโดย {{ $who($so->rejected_by) }}</b> {{ $dt($so->rejected_at) }} — {{ $so->reject_note }}</div>
    @endif
    @if ($so->status === 'cancelled')
        <div class="col-span-12 so-alert danger"><b>ยกเลิกโดย {{ $who($so->cancelled_by) }}</b> {{ $dt($so->cancelled_at) }} — {{ $so->cancel_note }}</div>
    @endif
    @if ($so->status === 'closed')
        <div class="col-span-12 so-alert info"><b>ปิดใบโดย {{ $who($so->closed_by) }}</b> {{ $dt($so->closed_at) }} — {{ $so->close_note }}</div>
    @endif
    @if ($selfApprovalBlocked)
        <div class="col-span-12 so-alert warn">คุณเป็นผู้สร้างหรือผู้ส่งอนุมัติ SO นี้ จึงอนุมัติเองไม่ได้ — ต้องให้ผู้มีสิทธิ์อนุมัติคนอื่นเป็นผู้อนุมัติ</div>
    @endif

    {{-- ข้อมูล --}}
    <div class="col-span-12 lg:col-span-6 so-card">
        <h3>ลูกค้า</h3>
        <dl class="so-kv">
            <dt>ชื่อ</dt><dd class="font-medium">{{ $so->customer_name }}</dd>
            <dt>ที่อยู่</dt><dd style="white-space:pre-line">{{ $so->customer_address ?: '-' }}</dd>
            <dt>เลขผู้เสียภาษี</dt><dd>{{ $so->customer_tax_id ?: '-' }}</dd>
            <dt>ผู้ติดต่อ / โทร</dt><dd>{{ $so->customer_contact ?: '-' }} {{ $so->customer_phone ? '· ' . $so->customer_phone : '' }}</dd>
            <dt>เงื่อนไขชำระ</dt><dd>{{ $so->payment_term ?: '-' }}</dd>
        </dl>
    </div>
    <div class="col-span-12 lg:col-span-6 so-card">
        <h3>เอกสาร</h3>
        <dl class="so-kv">
            <dt>วันที่สั่งขาย</dt><dd>{{ date('d/m/Y', strtotime($so->order_date)) }}</dd>
            <dt>กำหนดส่งของ</dt><dd>{{ $so->delivery_date ? date('d/m/Y', strtotime($so->delivery_date)) : '-' }}</dd>
            <dt>คลังตั้งต้น</dt><dd>{{ $wh($so->warehouse_id_fk) }}</dd>
            <dt>ผู้สร้าง</dt><dd>{{ $who($so->created_by) }} <span class="text-slate-500">{{ $dt($so->created_at) }}</span></dd>
            <dt>ส่งอนุมัติ</dt><dd>{{ $so->submitted_by ? $who($so->submitted_by) : '-' }} <span class="text-slate-500">{{ $dt($so->submitted_at) }}</span></dd>
            <dt>ผู้อนุมัติ</dt><dd>{{ $so->approved_by ? $who($so->approved_by) : '-' }} <span class="text-slate-500">{{ $dt($so->approved_at) }}</span></dd>
            @if ($so->note)<dt>หมายเหตุ</dt><dd style="white-space:pre-line">{{ $so->note }}</dd>@endif
        </dl>
    </div>

    {{-- รายการ --}}
    <div class="col-span-12 so-card overflow-auto">
        <h3>รายการสินค้า</h3>
        <table class="so-table">
            <thead>
                <tr>
                    <th>#</th><th>รหัสสินค้า</th><th>รายการ</th>
                    <th class="num">จำนวน</th><th class="num">ราคา/หน่วย</th><th class="num">จำนวนเงิน</th>
                    <th class="num">ส่งแล้ว</th><th class="num">ค้างส่ง</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $i => $it)
                    @php $remain = $it->qty - $it->delivered_qty; @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $it->sku_code ?: '-' }}</td>
                        <td>
                            {{ $it->name }}
                            @if ($it->product_id)
                                <div class="text-xs text-slate-500">ประกอบด้วย:
                                    @foreach ($SO::itemParts($it) as $part){{ $loop->first ? '' : ', ' }}{{ $part['sku_code'] ?: $part['name'] }} ×{{ $part['per'] }}@endforeach
                                </div>
                            @endif
                        </td>
                        <td class="num">{{ number_format($it->qty) }} {{ $it->unit_name }}</td>
                        <td class="num">{{ number_format($it->unit_price, 2) }}</td>
                        <td class="num">{{ number_format($it->amount, 2) }}</td>
                        <td class="num {{ $it->delivered_qty > 0 ? 'text-success' : '' }}">{{ number_format($it->delivered_qty) }}</td>
                        <td class="num {{ $remain > 0 && !in_array($so->status, ['cancelled', 'closed'], true) ? 'text-warning font-medium' : '' }}">{{ number_format($remain) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="num text-slate-500">รวมเป็นเงิน</td><td class="num">{{ number_format($so->subtotal, 2) }}</td><td colspan="2"></td></tr>
                @if ($so->discount > 0)
                    <tr><td colspan="5" class="num text-slate-500">ส่วนลด</td><td class="num">-{{ number_format($so->discount, 2) }}</td><td colspan="2"></td></tr>
                @endif
                <tr><td colspan="5" class="num text-slate-500">{{ $PO::VAT_MODES[$so->vat_mode] ?? '' }} {{ $so->vat_mode !== 'none' ? rtrim(rtrim(number_format($so->vat_rate, 2), '0'), '.') . '%' : '' }}</td><td class="num">{{ number_format($so->vat_amount, 2) }}</td><td colspan="2"></td></tr>
                <tr style="font-weight:700"><td colspan="5" class="num">ยอดรวมทั้งสิ้น</td><td class="num">{{ number_format($so->total, 2) }}</td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>

    {{-- ส่งของ --}}
    @if ($can['deliver'])
        <form method="post" action="{{ route('sales_orders_deliver', $so->id) }}" class="col-span-12 so-card overflow-auto" id="deliver_form">
            @csrf
            <h3>ส่งของ (ตัดสต็อก)</h3>
            <div class="grid grid-cols-12 gap-3 mb-3">
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">วันที่ส่ง</label>
                    <input type="date" name="delivered_date" id="dl_date" class="form-control" value="{{ old('delivered_date', now()->toDateString()) }}" required>
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">สาขา</label>
                    <select name="branch_id_fk" id="dl_branch" class="form-select" required>
                        <option value="">เลือกสาขา</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ old('branch_id_fk', $so->branch_id_fk) == $b->id ? 'selected' : '' }}>{{ $b->b_code }} : {{ $b->b_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="form-label">คลัง</label>
                    <select name="warehouse_id_fk" id="dl_warehouse" class="form-select" required>
                        <option value="">เลือกคลัง</option>
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}" data-branch="{{ $w->branch_id_fk }}" {{ old('warehouse_id_fk', $so->warehouse_id_fk) == $w->id ? 'selected' : '' }}>{{ $w->w_code }} : {{ $w->w_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-12 md:col-span-3">
                    <label class="form-label">ส่งไปที่ (เว้นว่าง = ที่อยู่ลูกค้า)</label>
                    <input type="text" name="ship_to" class="form-control" maxlength="1000" value="{{ old('ship_to') }}">
                </div>
            </div>
            <table class="so-table">
                <thead>
                    <tr><th>รายการ</th><th class="num">ค้างส่ง</th><th class="num">ส่งได้ในคลังนี้</th><th style="width:120px" class="num">ส่งครั้งนี้</th></tr>
                </thead>
                <tbody>
                    @foreach ($items as $it)
                        @php $remain = $it->qty - $it->delivered_qty; @endphp
                        @if ($remain > 0)
                            <tr data-item="{{ $it->id }}">
                                <td>{{ $it->sku_code ? $it->sku_code . ' - ' : '' }}{{ $it->name }}</td>
                                <td class="num">{{ number_format($remain) }} {{ $it->unit_name }}</td>
                                <td class="num dl-avail text-slate-500">-</td>
                                <td><input type="number" name="lines[{{ $it->id }}]" class="form-control text-right" min="0" max="{{ $remain }}" step="1" value="{{ old('lines.' . $it->id, $remain) }}"></td>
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
                <button class="btn btn-success text-white" onclick="return confirm('ยืนยันส่งของ? สต็อกจะถูกตัดทันที (ตัด lot ที่หมดอายุก่อน)')">ยืนยันส่งของ</button>
            </div>
            <div class="text-xs text-slate-500 mt-2">ใส่จำนวน 0 สำหรับรายการที่ยังไม่ส่ง · ตัดสต็อกตาม lot ที่หมดอายุก่อน (FEFO) และไม่ตัด lot ที่หมดอายุแล้ว
                · <b>สต็อกในคลังไม่พอจะส่งไม่ได้</b>
            </div>
        </form>
    @endif

    {{-- ประวัติการส่งของ (DO) --}}
    @if ($deliveries->count())
        <div class="col-span-12 so-card overflow-auto">
            <h3>ประวัติการส่งของ (DO)</h3>
            @foreach ($deliveries as $d)
                @php $isVoid = $d->status === 'void'; @endphp
                <div class="mb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium" @if ($isVoid) style="text-decoration:line-through;color:#94a3b8" @endif>{{ $d->delivery_no }}</span>
                        @if ($isVoid)<span class="so-badge cancelled">ยกเลิกแล้ว</span>@endif
                        <span class="text-slate-500 text-sm">
                            · {{ date('d/m/Y', strtotime($d->delivered_date)) }}
                            · {{ $wh($d->warehouse_id_fk) }}
                            · โดย {{ $who($d->delivered_by) }}
                        </span>
                        <span class="ml-auto flex gap-2">
                            @adminCanRoute(['sales_orders_delivery_pdf'])
                                <a href="{{ route('sales_orders_delivery_pdf', $d->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">พิมพ์ใบส่งของ</a>
                            @endadminCanRoute
                            @if ($can['void'] && !$isVoid)
                                <form method="post" action="{{ route('sales_orders_void_delivery', $d->id) }}" class="js-reason" data-field="void_note" data-ask="เหตุผลที่ยกเลิกใบส่งของ {{ $d->delivery_no }} (สต็อกจะถูกคืน)">
                                    @csrf <input type="hidden" name="void_note"> <button class="btn btn-sm btn-outline-danger">ยกเลิก DO</button>
                                </form>
                            @endif
                        </span>
                    </div>
                    @if ($d->ship_to)<div class="text-xs text-slate-500">ส่งไปที่: {{ $d->ship_to }}</div>@endif
                    <table class="so-table mt-1">
                        @foreach ($deliveryItems[$d->id] ?? [] as $di)
                            <tr class="{{ $isVoid ? 'void' : '' }}">
                                <td>
                                    {{ $di['sku_code'] ? $di['sku_code'] . ' - ' : '' }}{{ $di['name'] }}
                                    @if ($di['is_set'])
                                        <div class="text-xs text-slate-500">ตัดสต็อก:
                                            @foreach ($di['parts'] as $part){{ $loop->first ? '' : ', ' }}{{ $part['sku_code'] ?: $part['name'] }} {{ number_format($part['qty']) }} {{ $part['unit_name'] }}@endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="num">{{ number_format($di['qty']) }} {{ $di['unit_name'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @if ($d->note)<div class="text-xs text-slate-500 mt-1">{{ $d->note }}</div>@endif
                    @if ($isVoid)
                        <div class="so-alert danger mt-1"><b>ยกเลิกโดย {{ $who($d->voided_by) }}</b> {{ $dt($d->voided_at) }} — {{ $d->void_note }}</div>
                    @endif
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

    function dlFilter() {
        var b = $('#dl_branch').val();
        $('#dl_warehouse option[data-branch]').each(function () {
            var show = !b || $(this).data('branch') == b;
            $(this).prop('hidden', !show);
            if (!show && $(this).is(':selected')) $('#dl_warehouse').val('');
        });
    }

    // ยอดที่ส่งได้ของแต่ละบรรทัดในคลังที่เลือก (ณ วันที่ส่ง)
    function dlAvailable() {
        var wh = $('#dl_warehouse').val(), date = $('#dl_date').val();
        $('#deliver_form tr[data-item]').each(function () {
            var $td = $(this).find('.dl-avail');
            if (!wh) { $td.text('-'); return; }
            $td.text('...');
            $.get('{{ route('sales_orders_sku') }}', { item_id: $(this).data('item'), warehouse_id: wh, date: date }, function (res) {
                $td.text(Number(res.available).toLocaleString());
            }).fail(function () { $td.text('?'); });
        });
    }

    $('#dl_branch').on('change', function () { dlFilter(); dlAvailable(); });
    $('#dl_warehouse, #dl_date').on('change', dlAvailable);
    if ($('#dl_branch').length) { dlFilter(); dlAvailable(); }
</script>
@endsection
