@php
    $PO = \App\Services\PurchaseOrderService::class;
    $creator = $users[$so->created_by] ?? null;
    $approver = $users[$so->approved_by] ?? null;
    $fullname = function ($u) { return $u ? trim(($u->name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->username : ''; };
    $minRows = 12;
@endphp
<html>
<head>
<style>
    body { font-family: thsarabun; font-size: 15pt; color: #111; }
    .head td { vertical-align: top; }
    .company { font-size: 20pt; font-weight: bold; }
    .doc-title { font-size: 24pt; font-weight: bold; text-align: right; }
    .muted { color: #555; }
    table { border-collapse: collapse; width: 100%; }
    .box { border: 0.6pt solid #333; }
    .box td { padding: 4px 8px; vertical-align: top; }
    .items th { background: #e9ecef; border: 0.6pt solid #333; padding: 4px 6px; font-weight: bold; }
    .items td { border-left: 0.6pt solid #333; border-right: 0.6pt solid #333; padding: 2px 6px; }
    .items tr.last td { border-bottom: 0.6pt solid #333; }
    .num { text-align: right; }
    .center { text-align: center; }
    .totals td { padding: 3px 6px; }
    .sign td { text-align: center; padding-top: 34px; width: 33%; }
    .cancelled { color: #b91c1c; font-size: 18pt; font-weight: bold; text-align: center; border: 1pt solid #b91c1c; padding: 4px; }
</style>
</head>
<body>

@if ($so->status === 'cancelled')
    <div class="cancelled">ยกเลิกแล้ว — {{ $so->cancel_note }}</div>
@elseif (in_array($so->status, ['draft', 'pending']))
    <div class="cancelled" style="color:#92400e;border-color:#92400e">ฉบับร่าง — ยังไม่ได้รับการอนุมัติ</div>
@endif

<table class="head">
    <tr>
        <td style="width:60%">
            <div class="company">{{ $company['name'] }}</div>
            @if ($company['address'])<div>{!! nl2br(e($company['address'])) !!}</div>@endif
            @if ($company['tax_id'])<div>เลขประจำตัวผู้เสียภาษี {{ $company['tax_id'] }}</div>@endif
            @if ($company['phone'])<div>โทร {{ $company['phone'] }}</div>@endif
        </td>
        <td style="width:40%; text-align:right">
            <div class="doc-title">ใบสั่งขาย</div>
            <div class="doc-title" style="font-size:14pt;font-weight:normal">SALES ORDER</div>
        </td>
    </tr>
</table>

<table class="box" style="margin-top:8px">
    <tr>
        <td style="width:60%; border-right:0.6pt solid #333">
            <b>ลูกค้า</b> {{ $so->customer_name }}<br>
            @if ($so->customer_address){!! nl2br(e($so->customer_address)) !!}<br>@endif
            @if ($so->customer_tax_id)เลขประจำตัวผู้เสียภาษี {{ $so->customer_tax_id }}<br>@endif
            @if ($so->customer_contact || $so->customer_phone)ติดต่อ {{ $so->customer_contact }} {{ $so->customer_phone ? 'โทร ' . $so->customer_phone : '' }}@endif
        </td>
        <td style="width:40%">
            <b>เลขที่</b> {{ $so->so_no }}<br>
            <b>วันที่</b> {{ date('d/m/Y', strtotime($so->order_date)) }}<br>
            <b>กำหนดส่ง</b> {{ $so->delivery_date ? date('d/m/Y', strtotime($so->delivery_date)) : '-' }}<br>
            <b>เงื่อนไขชำระ</b> {{ $so->payment_term ?: '-' }}<br>
            @if ($warehouse)<b>คลังต้นทาง</b> {{ $warehouse->w_name }}@endif
        </td>
    </tr>
</table>

<table class="items" style="margin-top:8px">
    <thead>
        <tr>
            <th style="width:7%">ลำดับ</th>
            <th style="width:15%">รหัสสินค้า</th>
            <th>รายการ</th>
            <th style="width:13%">จำนวน</th>
            <th style="width:14%">ราคา/หน่วย</th>
            <th style="width:15%">จำนวนเงิน</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $i => $it)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $it->sku_code }}</td>
                <td>{{ $it->name }}</td>
                <td class="num">{{ number_format($it->qty) }} {{ $it->unit_name }}</td>
                <td class="num">{{ number_format($it->unit_price, 2) }}</td>
                <td class="num">{{ number_format($it->amount, 2) }}</td>
            </tr>
        @endforeach
        @for ($k = count($items); $k < $minRows; $k++)
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
        @endfor
        <tr class="last"><td></td><td></td><td></td><td></td><td></td><td></td></tr>
    </tbody>
</table>

<table class="totals" style="margin-top:4px">
    <tr>
        <td rowspan="5" style="width:58%; vertical-align:top" class="box">
            <b>หมายเหตุ</b><br>{!! nl2br(e($so->note)) !!}
        </td>
        <td class="num">รวมเป็นเงิน</td><td class="num" style="width:20%">{{ number_format($so->subtotal, 2) }}</td>
    </tr>
    <tr><td class="num">ส่วนลด</td><td class="num">{{ number_format($so->discount, 2) }}</td></tr>
    <tr><td class="num">{{ $so->vat_mode === 'none' ? 'ภาษีมูลค่าเพิ่ม' : ($PO::VAT_MODES[$so->vat_mode] . ' ' . rtrim(rtrim(number_format($so->vat_rate, 2), '0'), '.') . '%') }}</td><td class="num">{{ number_format($so->vat_amount, 2) }}</td></tr>
    <tr><td class="num"><b>ยอดรวมทั้งสิ้น</b></td><td class="num"><b>{{ number_format($so->total, 2) }}</b></td></tr>
    <tr><td colspan="2" class="num">({{ $PO::bahtText((float) $so->total) }})</td></tr>
</table>

<table class="sign" style="margin-top:20px">
    <tr>
        <td>.................................................<br>ผู้จัดทำ<br>{{ $fullname($creator) }}<br>วันที่ {{ date('d/m/Y', strtotime($so->created_at)) }}</td>
        <td>.................................................<br>ผู้อนุมัติ<br>{{ $fullname($approver) }}<br>วันที่ {{ $so->approved_at ? date('d/m/Y', strtotime($so->approved_at)) : '......../......../........' }}</td>
        <td>.................................................<br>ลูกค้า (ยืนยันรับใบสั่งขาย)<br>&nbsp;<br>วันที่ ......../......../........</td>
    </tr>
</table>

</body>
</html>
