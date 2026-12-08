@extends('layouts.backend.app_new')

@section('head')
<meta charset="UTF-8">
@endsection

@section('head_text')
<nav aria-label="breadcrumb" class="-intro-x mr-auto hidden sm:flex">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="#">รายงาน</a></li>
        <li class="breadcrumb-item active" aria-current="page">สรุปโบนัสและเงื่อนไขการจ่าย</li>
    </ol>
</nav>
@endsection

@section('content')
<style>
    .bs-wrap { max-width: 1100px; }
    .bs-card { border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 12px; background: #fff; }
    .bs-card > summary { cursor: pointer; padding: 14px 16px; list-style: none; display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; }
    .bs-card > summary::-webkit-details-marker { display: none; }
    .bs-card > summary::before { content: '▸'; color: #64748b; }
    .bs-card[open] > summary::before { content: '▾'; }
    .bs-card .bs-body { padding: 4px 18px 18px; border-top: 1px solid #f1f5f9; }
    .bs-title { font-weight: 600; font-size: 15px; }
    .bs-sub { color: #64748b; font-size: 13px; }
    .bs-tag { font-size: 12px; padding: 2px 8px; border-radius: 999px; white-space: nowrap; }
    .bs-on { background: #dcfce7; color: #166534; }
    .bs-off { background: #fee2e2; color: #991b1b; }
    .bs-unk { background: #fef9c3; color: #854d0e; }
    .bs-body h4 { font-weight: 600; margin: 14px 0 6px; }
    .bs-body ul { margin: 0; padding-left: 20px; list-style: disc; }
    .bs-body li { margin: 3px 0; }
    .bs-body ol { margin: 0; padding-left: 22px; list-style: decimal; }
    .bs-tbl { border-collapse: collapse; margin: 6px 0; font-size: 13px; }
    .bs-tbl th, .bs-tbl td { border: 1px solid #e2e8f0; padding: 5px 12px; text-align: center; }
    .bs-tbl th { background: #f8fafc; }
    .bs-tbl td.l, .bs-tbl th.l { text-align: left; }
    .bs-tbl .z { color: #94a3b8; }
    .bs-note { background: #f8fafc; border-left: 3px solid #94a3b8; padding: 8px 12px; margin: 8px 0; font-size: 13px; }
    .bs-warn { background: #fffbeb; border-left: 3px solid #f59e0b; padding: 8px 12px; margin: 6px 0; font-size: 13px; }
    .bs-sum th, .bs-sum td { text-align: left; }
    .bs-scroll { overflow-x: auto; }
</style>

<div class="bs-wrap">
    <div class="intro-y box p-5 mt-5">
        <div class="bs-title" style="font-size:18px;">สรุปโบนัสและเงื่อนไขการจ่าย</div>
        <div class="bs-sub mt-1">
            สรุปจากโค้ดระบบ ณ วันที่ {{ $asOf }} (อ่านอย่างเดียว) ตารางอัตรา Fast Start และเพดาน Balance ดึงจากระบบจริง
            ส่วนที่เหลือเป็นข้อความสรุป ถ้าแก้กติกาโบนัสต้องกลับมาปรับหน้านี้ด้วย
        </div>

        <div class="bs-scroll mt-4">
            <table class="bs-tbl bs-sum" style="width:100%;">
                <thead>
                    <tr><th>#</th><th>โบนัส</th><th>สถานะ</th><th>จ่ายเมื่อไร</th><th>อัตราโดยย่อ</th><th>ประเภท eWallet</th></tr>
                </thead>
                <tbody>
                    <tr><td>1</td><td>ขยายธุรกิจ (Fast Start)</td><td><span class="bs-tag bs-on">ใช้อยู่</span></td><td>ทันที</td><td>5 ชั้น ตามตำแหน่งผู้รับ (ดูตาราง)</td><td>10</td></tr>
                    <tr><td>2</td><td>STAR ReCash</td><td><span class="bs-tag bs-on">ใช้อยู่</span></td><td>ทันที</td><td>ส่วนต่าง 120% − % ชั้น 1</td><td>16</td></tr>
                    <tr><td>3</td><td>ยืนยันสิทธิ์ (บริหาร team สายชั้น)</td><td><span class="bs-tag bs-on">ใช้อยู่</span></td><td>ทันที</td><td>5 ชั้น ตารางเดียวกับข้อ 1</td><td>8</td></tr>
                    <tr><td>4</td><td>Balance ซ้าย/ขวา (W/S)</td><td><span class="bs-tag bs-on">ใช้อยู่</span></td><td>รอบรายวัน</td><td>50% ของ PV ขาอ่อน</td><td>12</td></tr>
                    <tr><td>5</td><td>Matching</td><td><span class="bs-tag bs-on">ใช้อยู่</span></td><td>รอบรายวัน</td><td>15 / 10 / 10 / 5 / 5 %</td><td>13</td></tr>
                    <tr><td>6</td><td>โปรอัพ STAR</td><td><span class="bs-tag bs-on">ใช้อยู่</span></td><td>ซื้อ / ใช้สิทธิ์</td><td>ตัวกระตุ้นข้อ 1 (ไม่ใช่โบนัสแยก)</td><td>–</td></tr>
                </tbody>
            </table>
        </div>
        <div class="bs-note">ทุกโบนัสหักภาษี 3% ก่อนเข้า eWallet</div>
    </div>

    {{-- ====================== โบนัสที่ใช้อยู่ ====================== --}}
    <div class="mt-5 mb-2 bs-title">โบนัสที่ใช้อยู่</div>

    {{-- 1 Fast Start --}}
    <details class="bs-card">
        <summary>
            <span class="bs-title">1. โบนัสขยายธุรกิจ (Fast Start)</span>
            <span class="bs-tag bs-on">ใช้อยู่</span>
            <span class="bs-sub">จ่ายทันที · eWallet type 10</span>
        </summary>
        <div class="bs-body">
            <h4>จ่ายเมื่อไร (ทริกเกอร์)</h4>
            <ul>
                <li>แจงอัพตำแหน่ง (หน้าแจง PV)</li>
                <li>สมัครผ่านลิงก์ และสมัครผ่าน /join</li>
                <li>ซื้อสินค้าโปร $ / โปรอัพ STAR ที่ได้ผลทันที</li>
                <li>ใช้สิทธิ์โปร (HOLD) กับรหัสลูกทีม</li>
                <li>ซื้อบิลชนิด PV (จ่ายโบนัสอย่างเดียว ไม่อัพตำแหน่งในขั้นนี้)</li>
            </ul>
            <h4>ผู้รับ และฐานคำนวณ</h4>
            <ul>
                <li>เดินขึ้นตามสายผู้แนะนำ (introduce_id) 5 ชั้น เริ่มที่ผู้แนะนำของรหัสที่ถูกแจง/สมัคร</li>
                <li>ฐานคำนวณ = PV ของรายการ (ไม่ใช่จำนวนเงิน)</li>
                <li>ไม่ตรวจวันหมดอายุของผู้รับ (ตรวจเฉพาะ STAR ReCash)</li>
            </ul>
            <h4>อัตรา % ของ PV ตามตำแหน่งผู้รับ (ดึงจากระบบจริง)</h4>
            <div class="bs-scroll">
                <table class="bs-tbl">
                    <thead>
                        <tr><th>ชั้น</th>@foreach ($positions as $p)<th>{{ $p }}{{ $p === 'VVIP' ? ' ขึ้นไป' : '' }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                        @foreach ($fastStart as $level => $row)
                            <tr>
                                <td>{{ $level }}</td>
                                @foreach ($positions as $p)
                                    <td class="{{ $row[$p] == 0 ? 'z' : '' }}">{{ rtrim(rtrim(number_format($row[$p], 2), '0'), '.') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="bs-note">ตำแหน่งนอกเหนือจาก MC/MB/MO/VIP (VVIP, STAR, MG ฯลฯ) นับเป็น "VVIP ขึ้นไป" ทั้งหมด</div>
            <h4>ภาษีและปลายทาง</h4>
            <ul>
                <li>หักภาษี 3% · เข้า eWallet type 10 · เพิ่ม ewallet, ewallet_use และ bonus_total</li>
                <li>ไม่มีเพดานต่อรายการ</li>
            </ul>
            <h4>ตำแหน่งและการต่ออายุที่มากับการแจง</h4>
            <ul>
                <li>บันไดตำแหน่งตาม pv_upgrad สะสม: MC 0 / MB 20 / MO 270 / VIP 900 / VVIP 2,700 (ไม่ลดตำแหน่ง)</li>
                <li>ต่ออายุครั้งละ 33 วัน: PV น้อยกว่า 20 ไม่ต่อ · 20 ถึงน้อยกว่า 270 ต่อ expire_date · 270 ขึ้นไป ต่อ expire_date, expire_date_bonus, expire_date_bonus_balance</li>
            </ul>
            <div class="bs-warn">
                <b>ข้อสังเกต:</b> เส้นทางต่างกันเดินสายไม่เหมือนกัน — แจง/ซื้อโปร นับ MC เป็น 1 ชั้น (ได้ 0%) แต่สมัครลิงก์, /join และยืนยันสิทธิ์ข้าม MC ไปเลย
                ผู้รับจึงต่างกันในสถานการณ์เดียวกัน · ตารางอัตรานี้มีสำเนาในโค้ด 4–5 ที่ (แก้ที่เดียวไม่พอ)
            </div>
        </div>
    </details>

    {{-- 2 STAR ReCash --}}
    <details class="bs-card">
        <summary>
            <span class="bs-title">2. STAR ReCash</span>
            <span class="bs-tag bs-on">ใช้อยู่</span>
            <span class="bs-sub">จ่ายทันที · eWallet type 16</span>
        </summary>
        <div class="bs-body">
            <h4>กติกา</h4>
            <ul>
                <li>เมื่อผู้รับชั้น 1 เป็น MB / MO / VIP (ได้ 50 / 70 / 90%) ส่วนที่ขาดถึง 120% จะวิ่งขึ้นสายไปให้ผู้อื่น</li>
                <li>ส่วนต่าง = 120 − %ชั้น 1 ของ PV รายการนั้น (ถ้าชั้น 1 ได้ 120% หรือ 0% จะไม่มีส่วนต่าง)</li>
                <li>ผู้รับ = <b>คนแรก</b>ที่เดินขึ้นสายผู้แนะนำแล้วเจอตำแหน่ง STAR ขึ้นไป (STAR, MDK STAR, MG, ME, MR, MD ฯลฯ), ไม่ cancel และ expire_date_bonus ยังไม่หมด</li>
                <li>ถ้าไม่มีใครเข้าเงื่อนไข บันทึกสถานะ notfound และไม่จ่าย</li>
            </ul>
            <h4>ถูกเรียกจาก</h4>
            <ul>
                <li>แจงอัพตำแหน่ง · สมัครผ่านลิงก์ · สมัครผ่าน /join · แจงยืนยันสิทธิ์</li>
            </ul>
            <div class="bs-warn">
                <b>ข้อสังเกต:</b> ซื้อโปร $ / โปรอัพ STAR / ใช้สิทธิ์โปร <b>ไม่จ่าย</b> STAR ReCash · ผู้รับอาจเป็นคนที่ได้โบนัสชั้น 2–5 อยู่แล้ว (จ่ายซ้อน)
            </div>
        </div>
    </details>

    {{-- 3 ยืนยันสิทธิ์ --}}
    <details class="bs-card">
        <summary>
            <span class="bs-title">3. โบนัสยืนยันสิทธิ์ (บริหาร team สายชั้น)</span>
            <span class="bs-tag bs-on">ใช้อยู่</span>
            <span class="bs-sub">จ่ายทันที · eWallet type 8</span>
        </summary>
        <div class="bs-body">
            <ul>
                <li>ทริกเกอร์: สมาชิกกดแจงยืนยันสิทธิ์/รักษาสภาพ แพ็กเกจ PV 27 / 90 / 130 (หน้าสมาชิกเปิดเฉพาะ 27 และ 130)</li>
                <li>ผู้รับ: 5 ชั้นตามสายผู้แนะนำ ข้ามคนไม่มีชื่อ / MC / cancel (ไม่นับเป็นชั้น) ไม่ตรวจวันหมดอายุ</li>
                <li>อัตรา: ตารางเดียวกับโบนัสข้อ 1 ฐานคำนวณ = PV ของแพ็กเกจ</li>
                <li>ผลต่อสมาชิก: 27 ต่อ expire_date 33 วัน · 90 ต่อ expire_date + expire_date_bonus_balance · 130 ต่อทั้ง 3 วัน</li>
                <li>หักภาษี 3% · เพิ่ม ewallet และ ewallet_use</li>
            </ul>
            <div class="bs-warn"><b>ข้อสังเกต:</b> ข้อนี้ไม่เพิ่ม bonus_total (ต่างจากโบนัสข้อ 1 และ STAR ReCash)</div>
        </div>
    </details>

    {{-- 4 Balance --}}
    <details class="bs-card">
        <summary>
            <span class="bs-title">4. โบนัส Balance ซ้าย/ขวา (W/S)</span>
            <span class="bs-tag bs-on">ใช้อยู่</span>
            <span class="bs-sub">รอบรายวัน · eWallet type 12</span>
        </summary>
        <div class="bs-body">
            <h4>ผู้รับ</h4>
            <ul>
                <li>สถานะ normal และตำแหน่งไม่ใช่ MC / MB</li>
                <li>ไม่ตรวจวันหมดอายุ (โค้ดตรวจถูกคอมเมนต์ปิดไว้)</li>
            </ul>
            <h4>การคำนวณ</h4>
            <ol>
                <li>PV ที่เกิดวันนั้นของแต่ละขา (A/B) รวมกับยอดยกมา (carry-over)</li>
                <li>ขาที่น้อยกว่า = ขาอ่อน · ขาที่มากกว่า = ขาแข็ง (เท่ากันให้ A เป็นแข็ง)</li>
                <li>ถ้าขาใดขาหนึ่งเป็น 0 ไม่จ่าย แต่ยกยอดไป</li>
                <li>จ่าย <b>50% ของขาอ่อน</b> (ขาแข็งไม่จ่าย) ส่วนต่างขาแข็ง = ยอดยกไปวันถัดไป (ไม่มีวันหมด ไม่มีล้างเศษ)</li>
                <li>ไม่เกินเพดานต่อวันต่อคนตามตำแหน่ง แล้วหักภาษี 3%</li>
            </ol>
            <h4>เพดานต่อวันต่อคน (ดึงจากระบบจริง)</h4>
            <div class="bs-scroll">
                <table class="bs-tbl">
                    <thead><tr><th>ตำแหน่ง</th>@foreach ($limits as $l)<th>{{ $l->code }}</th>@endforeach</tr></thead>
                    <tbody><tr><td>บาท/วัน</td>@foreach ($limits as $l)<td class="{{ $l->bonus_limit == 0 ? 'z' : '' }}">{{ number_format($l->bonus_limit) }}</td>@endforeach</tr></tbody>
                </table>
            </div>
            <h4>PV ที่เข้า Balance (ตาราง jang_pv)</h4>
            <ul>
                <li>นับ type 1–4 ทุกตำแหน่ง · type 5 นับเฉพาะ MC · type 6 (โอน PV) ไม่นับ</li>
                <li>ที่ยืนยันจากโค้ด: type 3 = แจง / ใช้สิทธิ์โปร / สินค้า $ · type 4 = สมัคร</li>
                <li>PV ถูกดันขึ้นสายตามสาย upline (A/B) ทุกคนที่สถานะ normal ไม่เช็คตำแหน่ง/วันหมดอายุตอนดัน</li>
            </ul>
            <h4>ปลายทาง</h4>
            <ul><li>step 7 จ่ายครั้งละ 50 ราย เข้า eWallet type 12 note "โบนัส บาลานซ์ อ่อน+แข็ง"</li></ul>
        </div>
    </details>

    {{-- 5 Matching --}}
    <details class="bs-card">
        <summary>
            <span class="bs-title">5. โบนัส Matching</span>
            <span class="bs-tag bs-on">ใช้อยู่</span>
            <span class="bs-sub">รอบรายวัน · eWallet type 13</span>
        </summary>
        <div class="bs-body">
            <ul>
                <li>ฐานคำนวณ = ยอด Balance (ก่อนหักภาษี) ของลูกสายที่ได้ Balance ในวันนั้น</li>
                <li>เดินขึ้นตามสายผู้แนะนำ (introduce_id) 5 ชั้น เริ่มจากผู้แนะนำของคนที่ได้ Balance</li>
                <li>ผู้รับต้อง expire_date_bonus ยังไม่หมดอายุ</li>
            </ul>
            <div class="bs-scroll">
                <table class="bs-tbl">
                    <thead><tr><th>ชั้น</th><th>อัตรา</th><th class="l">ตำแหน่งที่ถูกข้าม (ไม่นับเป็นชั้น)</th></tr></thead>
                    <tbody>
                        <tr><td>1</td><td>15%</td><td class="l">MC, MB</td></tr>
                        <tr><td>2</td><td>10%</td><td class="l">MC, MB, MO (VIP ได้รับ)</td></tr>
                        <tr><td>3</td><td>10%</td><td class="l">MC, MB, MO, VIP</td></tr>
                        <tr><td>4</td><td>5%</td><td class="l">MC, MB, MO, VIP</td></tr>
                        <tr><td>5</td><td>5%</td><td class="l">MC, MB, MO, VIP</td></tr>
                    </tbody>
                </table>
            </div>
            <ul>
                <li>หักภาษี 3% ของยอดแต่ละชั้น · จ่ายรวมต่อคนต่อวัน (ครั้งละ 500 ราย) เข้า eWallet type 13</li>
                <li>ไม่มีเพดานเพิ่มเติม (เพดานอยู่ที่ฐาน Balance ที่ถูกจำกัดแล้ว)</li>
            </ul>
            <div class="bs-note">อัตรา Matching ฝังอยู่ในโค้ด (FC2024/RunPerDay_pv_ab03Controller) หน้านี้พิมพ์ตัวเลขไว้เอง ถ้าแก้อัตราในโค้ดต้องแก้ตารางนี้ด้วย</div>
            <div class="bs-warn">
                <b>ข้อสังเกต:</b> Balance ไม่เช็ควันหมดอายุ แต่ Matching เช็ค expire_date_bonus — คนที่หมดอายุจะได้ Balance แต่ไม่ได้ Matching ·
                Balance จ่ายให้ MO/VIP แต่ Matching ข้าม MO/VIP ในบางชั้น
            </div>
        </div>
    </details>

    {{-- 6 โปรอัพ STAR --}}
    <details class="bs-card">
        <summary>
            <span class="bs-title">6. โปรอัพ STAR (สิทธิ์ HOLD)</span>
            <span class="bs-tag bs-on">ใช้อยู่</span>
            <span class="bs-sub">ตัวกระตุ้นโบนัสข้อ 1 · ไม่ใช่โบนัสแยก</span>
        </summary>
        <div class="bs-body">
            <ul>
                <li>เปิดใช้ที่สินค้า: แอดมินตั้ง promo_type = star_upgrade ในหน้าสินค้า (โหมดโฮต้อง hold_days อย่างน้อย 1)</li>
                <li>ตำแหน่ง MB / MO / VIP / VVIP: ซื้อได้ <b>1 ชิ้น/1 ครั้งต่อรหัส</b> (นับออเดอร์สถานะ 4–7) ได้ผลทันที: อัพเป็น STAR + จ่าย Fast 5 ชั้น + ต่ออายุ 33 วัน</li>
                <li>ตำแหน่ง STAR ขึ้นไป: บังคับ HOLD ได้ "สิทธิ์" ไม่อัพตำแหน่ง ไม่จ่าย Fast ในตอนซื้อ</li>
                <li>ตำแหน่ง MC: ซื้อไม่ได้</li>
                <li>ห้ามซื้อรวมสินค้าอื่นในบิลเดียว · ห้ามซื้อให้รหัสอื่น · PV สินค้าโปรไม่สะสม pv_upgrad ตามบิล</li>
            </ul>
            <h4>ใช้สิทธิ์ (เมนูจัดการโปรในหน้าแจง PV)</h4>
            <ol>
                <li>สิทธิ์ต้องสถานะถืออยู่ และยังไม่หมดอายุ</li>
                <li>รหัสปลายทางต้องเป็นลูกทีมสายตรงของผู้ถือสิทธิ์ ไม่ cancel และตำแหน่ง MB / MO / VIP / VVIP</li>
                <li>ระบบตัดสิทธิ์เป็นใช้แล้ว สร้างออเดอร์ 0 บาทให้รหัสปลายทาง และบันทึก jang_pv (type 3, PV ของสินค้า) เพื่อให้เข้า Balance</li>
                <li>รหัสปลายทางอัพเป็น STAR และจ่าย Fast 5 ชั้น (ผู้ถือสิทธิ์เป็นชั้น 1 ได้ 120%) ถ้าล้มเหลวจะย้อนและลบออเดอร์ที่สร้าง</li>
            </ol>
            <div class="bs-note">รายงานดูได้ที่เมนู "รายงานสิทธิ์โปรอัพ STAR"</div>
        </div>
    </details>

    {{-- ====================== โฟลรายวัน ====================== --}}
    <div class="mt-5 mb-2 bs-title">โฟลการจ่ายรายวัน (Balance และ Matching)</div>
    <div class="intro-y box p-5">
        <ul>
            <li>ไม่มี scheduler ในโปรเจกต์ ต้องมีตัวยิง URL ภายนอก <code>RunbonusPerday2024</code></li>
            <li>ยิงได้เฉพาะ <b>00:00–06:00</b> · คำนวณของ "เมื่อวาน" (หรือส่ง date_run เอง)</li>
            <li>ยิง 1 ครั้งทำ 1 step ต้องยิงซ้ำจนครบ step 9 · ถ้ารายการค้าง (pending) จะรัน step เดิมซ้ำ</li>
            <li>ผลของแต่ละ step บันทึกที่ตาราง <code>log_run_bonus_2024</code></li>
        </ul>
        <div class="bs-scroll">
            <table class="bs-tbl mt-3" style="width:100%;">
                <thead><tr><th>Step</th><th class="l">ทำอะไร</th><th class="l">หมายเหตุ</th></tr></thead>
                <tbody>
                    <tr><td>1</td><td class="l">ล้างข้อมูลของวันนั้น (log_pv_per_day, report ฯลฯ) และรีเซ็ตสถานะ jang_pv</td><td class="l">ตรวจ code ซ้ำก่อน</td></tr>
                    <tr><td>2</td><td class="l">ดัน PV จาก jang_pv ขึ้นสาย upline</td><td class="l">ครั้งละ 200 รหัส</td></tr>
                    <tr><td>3</td><td class="l">สรุป PV ซ้าย/ขวา (A/B) ของแต่ละคน</td><td class="l">ไม่พบความเคลื่อนไหว = fail</td></tr>
                    <tr><td>4</td><td class="l">คำนวณ Balance (จับคู่ขาอ่อน 50%)</td><td class="l">สร้างแถวรอจ่าย</td></tr>
                    <tr><td>5</td><td class="l">ผ่านทันที (ว่าง)</td><td class="l">โค้ด Matching เดิมย้ายไป step 8</td></tr>
                    <tr><td>6</td><td class="l">เช็คเพดานรวมรายวัน (PV × 1.65)</td><td class="l">บันทึกค่าไว้ดู แต่ <b>บังคับผ่านเสมอ</b> (ปิดตามคำสั่ง)</td></tr>
                    <tr><td>7</td><td class="l"><b>จ่าย Balance</b> เข้า eWallet type 12</td><td class="l">ครั้งละ 50 ราย · กันจ่ายซ้ำ</td></tr>
                    <tr><td>8</td><td class="l">คำนวณ Matching 5 ชั้น</td><td class="l">—</td></tr>
                    <tr><td>9</td><td class="l"><b>จ่าย Matching</b> เข้า eWallet type 13</td><td class="l">ครั้งละ 500 ราย · กันจ่ายซ้ำ</td></tr>
                </tbody>
            </table>
        </div>
        <div class="bs-note">
            PV ในตาราง jang_pv ถูกจัดเข้ารอบตามวันที่ created_at ซึ่งในฐานข้อมูลเก็บเป็นเวลา UTC (เวลาไทย − 7 ชั่วโมง)
            ควรระวังเรื่องวันที่เมื่อตรวจรายการที่เกิดช่วงเช้ามืดเวลาไทย
        </div>
    </div>

    {{-- ====================== ที่ปิดอยู่ ====================== --}}
    <div class="mt-5 mb-2 bs-title">โบนัสที่ปิดอยู่ / ไม่แน่ใจ</div>
    <div class="intro-y box p-5">
        <div class="bs-scroll">
            <table class="bs-tbl bs-sum" style="width:100%;">
                <thead><tr><th>โบนัส</th><th>สถานะ</th><th>หลักฐานจากโค้ด</th></tr></thead>
                <tbody>
                    <tr><td>All Sale (รายเดือน)</td><td><span class="bs-tag bs-off">ปิด</span></td>
                        <td>ชุดคำนวณมี dd() ขวางทั้ง step · เมนูหน้าบ้าน/หลังบ้านถูกคอมเมนต์ · ช่วงวันที่ฝังเป็น ส.ค. 2026 · ยังมี route เรียกมือ</td></tr>
                    <tr><td>Uni 24 ชั้น (4% ต่อชั้น)</td><td><span class="bs-tag bs-off">ปิดการจ่าย</span></td>
                        <td>step/route ที่จ่ายถูกคอมเมนต์ · เมนูหน้าบ้านปิด · <u>รายงานหลังบ้านยังเปิด</u> (ดูข้อมูลย้อนหลัง)</td></tr>
                    <tr><td>ลิขสิทธิ์ / ลิขสิทธิ์ 10 ชั้น</td><td><span class="bs-tag bs-off">ปิด</span></td>
                        <td>ตัวเรียกถูกคอมเมนต์ · เมนูหลังบ้านปิด</td></tr>
                    <tr><td>ส่วนลดตอนซื้อ + Easy Cashback ส่วนต่าง</td><td><span class="bs-tag bs-off">ปิด</span></td>
                        <td>ตั้ง discount = 0 และ status_es = 0 ตายตัว · รายงานหลังบ้านยังดูข้อมูลเก่าได้</td></tr>
                    <tr><td>Cashback แจง PV (4 ชั้น 10/5/5/5%)</td><td><span class="bs-tag bs-unk">ไม่แน่ใจ</span></td>
                        <td>ตัวเลือกในหน้าแจงถูกคอมเมนต์ แต่ route ยังอยู่ ไม่รู้ว่ามีการยิงตรงหรือไม่</td></tr>
                    <tr><td>ReCashBack รายรอบ</td><td><span class="bs-tag bs-unk">ไม่แน่ใจ</span></td>
                        <td>เรียกมือเท่านั้น ช่วงวันที่ฝังเป็น ม.ค. 2026 · รายงานหลังบ้านยังมี</td></tr>
                    <tr><td>API เก่า /api/payment_submit</td><td><span class="bs-tag bs-unk">ไม่แน่ใจ</span></td>
                        <td>ยังมีสูตรส่วนลดและ Easy Cashback ในโค้ด ไม่พบตัวเรียกใน repo (ระบบภายนอกอาจยิงอยู่)</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ====================== ข้อสังเกต ====================== --}}
    <div class="mt-5 mb-2 bs-title">ข้อสังเกตที่ควรรู้ (ความไม่สอดคล้องในโค้ด)</div>
    <div class="intro-y box p-5 mb-5">
        <ol>
            <li><b>เพดานรวมรายวันปิดอยู่</b> (PV × 1.65) และโค้ดปรับสัดส่วนเมื่อเกินเพดานจึงไม่ทำงาน</li>
            <li><b>วันหมดอายุไม่สม่ำเสมอ:</b> Balance ไม่เช็ค · Matching เช็ค expire_date_bonus · Fast Start 5 ชั้นไม่เช็ค · STAR ReCash เช็ค</li>
            <li><b>ผู้รับ Fast Start ต่างกันตามเส้นทาง</b> (นับ/ข้าม MC และ cancel ไม่เหมือนกัน)</li>
            <li><b>ตารางอัตรา Fast Start ซ้ำหลายที่</b> (JPController, PositionService, RegisterUrlController, PublicRegisterService, BonusActiveController) แก้ที่เดียวไม่พอ</li>
            <li>ซื้อโปร / ใช้สิทธิ์โปร ไม่จ่าย STAR ReCash (แจง/สมัครจ่าย)</li>
            <li>โบนัสยืนยันสิทธิ์ไม่เพิ่ม bonus_total</li>
            <li>ความหมาย jang_pv type 1, 2, 5, 6 ยังหาจุดบันทึกในโค้ดไม่พบ (ที่ยืนยันแล้ว: 3 และ 4)</li>
        </ol>
    </div>
</div>
@endsection
