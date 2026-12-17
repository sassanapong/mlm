@php
    $deliverer = $users[$do->delivered_by] ?? null;
    $fullname = function ($u) { return $u ? trim(($u->name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->username : ''; };
    $minRows = 12;
    $void = $do->status === 'void';
    // ไม่มีราคา; สินค้า (set) = แถวหัวของ set (มีลำดับ) แล้วตามด้วย SKU ส่วนประกอบแถวละ lot
    // บรรทัดเก่าแบบ SKU = แถวละ lot (มีลำดับ) เหมือนเดิม
    $rows = [];
    $no = 0;
    foreach ($lines as $line) {
        if ($line['is_set']) {
            $rows[] = ['no' => ++$no, 'sku' => $line['sku_code'], 'name' => $line['name'], 'lot' => '', 'exp' => null, 'qty' => $line['qty'], 'unit' => $line['unit_name'], 'sub' => false, 'head' => true];
        }
        foreach ($line['parts'] as $part) {
            $lots = $part['lots'] ?: [['lot_number' => '-', 'lot_expired_date' => null, 'amt' => $part['qty']]];
            foreach ($lots as $l) {
                $rows[] = ['no' => $line['is_set'] ? null : ++$no, 'sku' => $part['sku_code'], 'name' => $part['name'],
                    'lot' => $l['lot_number'] ?? '-', 'exp' => $l['lot_expired_date'] ?? null, 'qty' => $l['amt'] ?? 0,
                    'unit' => $part['unit_name'], 'sub' => $line['is_set'], 'head' => false];
            }
        }
    }
@endphp
<html>
<head>
<style>
    body { font-family: thsarabun; font-size: 15pt; color: #111; }
    .head td { vertical-align: top; }
    .company { font-size: 20pt; font-weight: bold; }
    .doc-title { font-size: 24pt; font-weight: bold; text-align: right; }
    table { border-collapse: collapse; width: 100%; }
    .box { border: 0.6pt solid #333; }
    .box td { padding: 4px 8px; vertical-align: top; }
    .items th { background: #e9ecef; border: 0.6pt solid #333; padding: 4px 6px; font-weight: bold; }
    .items td { border-left: 0.6pt solid #333; border-right: 0.6pt solid #333; padding: 2px 6px; }
    .items tr.last td { border-bottom: 0.6pt solid #333; }
    .num { text-align: right; }
    .center { text-align: center; }
    .sign td { text-align: center; padding-top: 40px; width: 33%; }
    .cancelled { color: #b91c1c; font-size: 22pt; font-weight: bold; text-align: center; border: 1.5pt solid #b91c1c; padding: 4px; }
</style>
</head>
<body>

@if ($void)
    <div class="cancelled">ยกเลิก @if ($do->void_note) — {{ $do->void_note }} @endif</div>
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
            <div class="doc-title">ใบส่งของ</div>
            <div class="doc-title" style="font-size:14pt;font-weight:normal">DELIVERY ORDER</div>
        </td>
    </tr>
</table>

<table class="box" style="margin-top:8px">
    <tr>
        <td style="width:60%; border-right:0.6pt solid #333">
            <b>ลูกค้า</b> {{ $so->customer_name }}<br>
            <b>ที่อยู่ส่ง</b> {!! nl2br(e($do->ship_to ?: $so->customer_address)) !!}<br>
            @if ($so->customer_contact || $so->customer_phone)ติดต่อ {{ $so->customer_contact }} {{ $so->customer_phone ? 'โทร ' . $so->customer_phone : '' }}@endif
        </td>
        <td style="width:40%">
            <b>เลขที่ DO</b> {{ $do->delivery_no }}<br>
            <b>อ้างอิง SO</b> {{ $so->so_no }}<br>
            <b>วันที่ส่ง</b> {{ date('d/m/Y', strtotime($do->delivered_date)) }}<br>
            @if ($warehouse)<b>คลัง</b> {{ $warehouse->w_name }}@endif
        </td>
    </tr>
</table>

<table class="items" style="margin-top:8px">
    <thead>
        <tr>
            <th style="width:7%">ลำดับ</th>
            <th style="width:14%">รหัสสินค้า</th>
            <th>รายการ</th>
            <th style="width:14%">Lot</th>
            <th style="width:14%">วันหมดอายุ</th>
            <th style="width:14%">จำนวน</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $r)
            <tr>
                <td class="center">{{ $r['no'] }}</td>
                <td @if ($r['sub']) style="padding-left:14px;color:#444" @endif>{{ $r['sku'] }}</td>
                <td @if ($r['head']) style="font-weight:bold" @elseif ($r['sub']) style="padding-left:14px;color:#444" @endif>{{ $r['sub'] ? '- ' : '' }}{{ $r['name'] }}</td>
                <td>{{ $r['lot'] }}</td>
                <td class="center">{{ $r['head'] ? '' : ($r['exp'] ? date('d/m/Y', strtotime($r['exp'])) : '-') }}</td>
                <td class="num" @if ($r['head']) style="font-weight:bold" @endif>{{ number_format($r['qty']) }} {{ $r['unit'] }}</td>
            </tr>
        @endforeach
        @for ($k = count($rows); $k < $minRows; $k++)
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
        @endfor
        <tr class="last"><td></td><td></td><td></td><td></td><td></td><td></td></tr>
    </tbody>
</table>

@if ($do->note)
<div style="margin-top:6px"><b>หมายเหตุ</b> {!! nl2br(e($do->note)) !!}</div>
@endif

<table class="sign" style="margin-top:20px">
    <tr>
        <td>.................................................<br>ผู้ส่งของ<br>{{ $fullname($deliverer) }}<br>วันที่ ......../......../........</td>
        <td>.................................................<br>ผู้รับของ<br>&nbsp;<br>วันที่ ......../......../........</td>
        <td>วันที่<br>{{ date('d/m/Y', strtotime($do->delivered_date)) }}</td>
    </tr>
</table>

</body>
</html>
