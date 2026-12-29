# กฎเหล็ก: หน้า "สรุปโบนัสและเงื่อนไขการจ่าย" ต้องตรงกับระบบเสมอ

หน้าหลังบ้าน **เมนู "สรุปโบนัสและเงื่อนไขการจ่าย"** (`/admin/bonus_summary`) เป็นเอกสารกลางที่ฝ่ายบริหาร/แอดมินใช้อ่านกติกาโบนัส
ถ้าหน้านี้ไม่ตรงกับโค้ด คนจะตัดสินใจและตอบสมาชิกผิด จึงมีกฎดังนี้

## กฎ (บังคับ ไม่มีข้อยกเว้น)

1. **ทุกการแก้ที่กระทบโบนัส ต้องอัปเดตหน้านี้ใน commit/PR เดียวกัน** ห้ามแก้โค้ดโบนัสแล้วปล่อยหน้านี้ค้าง
2. **ต้องบันทึกประวัติการแก้ไขในตาราง "ประวัติการปรับแก้" ด้านล่างทุกครั้ง** ระบุ: วันที่, อะไรเปลี่ยน, เดิม → ใหม่, ไฟล์/commit, ใครสั่ง
3. **ต้องแก้วันที่ "สรุปจากโค้ดระบบ ณ วันที่ …"** (ตัวแปร `asOf` ใน `BonusSummaryController`) เป็นวันที่ที่แก้
4. ถ้าแก้ไม่ครบ (เช่น ยังไม่รู้ว่าอัตราตัวไหนใช้จริง) ให้บอกผู้ใช้ตรง ๆ ว่าหน้านี้ยังไม่ตรง อย่าเงียบ
5. ก่อนลงมือแก้โบนัส ให้เปิดหน้านี้เทียบก่อน ถ้าสิ่งที่จะทำขัดกับเงื่อนไขที่เขียนไว้ ต้องเตือนผู้ใช้ก่อน

## อะไรถือว่า "กระทบโบนัส" (ต้องอัปเดตหน้านี้)

- อัตรา % / สูตร / เพดาน / ภาษี ของโบนัสใด ๆ
- ผู้รับโบนัส: ตำแหน่งที่ได้/ถูกข้าม, จำนวนชั้น, สายที่เดิน (introduce_id / upline A-B), การเช็ควันหมดอายุ
- PV ที่เข้าคำนวณ Balance: ชนิด `jang_pv.type`, ใครบันทึก `jang_pv`, สถานะ `status_run_*`
- บันไดตำแหน่งและ PV อัพตำแหน่ง, การต่ออายุ (`expire_date*`), โปรอัพ STAR / สิทธิ์ HOLD
- เปิด/ปิดโบนัสทั้งตัว (เช่น คอมเมนต์ step ใน `RunPerDayController`, เมนู, route)
- ลำดับ/เวลา/เงื่อนไขของงานรายวัน (step 1–9), เพดานรายวัน
- ปลายทางเงิน: รหัส `ewallet.type` ของโบนัสแต่ละตัว, ตารางรายงาน, การเพิ่ม `bonus_total`
- ค่าใน `dataset_qualification` (เช่น `bonus_limit`) ที่หน้านี้อ้างถึง

## ที่ต้องแก้ในหน้า

| ส่วน | ไฟล์ |
|---|---|
| เนื้อหาและตาราง | `resources/views/backend/bonus_summary/index.blade.php` |
| วันที่ "ณ วันที่" และข้อมูลที่ดึงสด | `app/Http/Controllers/Backend/BonusSummaryController.php` |

- ตารางอัตรา Fast Start ดึงสดจาก `PositionService::referralBonusRate` และเพดาน Balance ดึงจาก `dataset_qualification.bonus_limit` (แก้ที่ต้นทางแล้วหน้าตามเอง แต่ต้องลงประวัติ + วันที่)
- **อัตรา Matching พิมพ์เองในหน้า** (ฝังในโค้ด `FC2024/RunPerDay_pv_ab03Controller::bonus_9_01`) ต้องแก้ทั้งสองที่

## ที่ซ่อนอัตราโบนัสในโค้ด (แก้ที่เดียวไม่พอ)

อัตรา Fast Start / ยืนยันสิทธิ์ มีสำเนาหลายที่ ต้องแก้ให้ตรงกันทุกที่:
`JPController` (calculateJangPvBonus), `PositionService::referralBonusRate`, `RegisterUrlController`,
`PublicRegisterService`, `BonusActiveController` (และป้ายแสดงผลฝั่งสมาชิก เช่น `BonusController` ของ Matching)

## ประวัติการปรับแก้

เพิ่มแถวใหม่ไว้ **บนสุด** ทุกครั้ง รูปแบบ: วันที่ (ปี-เดือน-วัน) | สิ่งที่แก้ | เดิม → ใหม่ | commit / ไฟล์ | ผู้สั่ง/เหตุผล

| วันที่ | สิ่งที่แก้ | เดิม → ใหม่ | commit / ไฟล์ | ผู้สั่ง / เหตุผล |
|---|---|---|---|---|
| 2026-12-29 | สิทธิ์โปรอัพ STAR: เพิ่มทางเลือก "รับ PV เข้าบัญชีตัวเอง" | สิทธิ์ HOLD ใช้ได้อย่างเดียวคืออัพ STAR ให้ลูกทีมไม่เกิน 5 ชั้น → เลือกรับ PV ของสินค้าเข้า PV สะสมตัวเองได้ (แล้วนำไปแจง/โอนตามปกติ ไม่จำกัด 5 ชั้น) บันทึก `jang_pv` type 6 ไม่เข้า Balance ไม่จ่ายโบนัสตอนรับ | commit "รับ PV จากสิทธิ์โปร" (branch feature/promo-right-take-pv): `PromoRightService::takeRightPv`, `JPController`, `routes/web-frontend.php`, `jp-clarify.blade.php`, `PromoRightReportController`, `bonus_summary/index.blade.php` | ผู้ใช้สั่ง: สมาชิกไม่นำสิทธิ์ไปปรับตำแหน่งแต่จะเอา PV ออกมาใช้ |
| 2026-12-28 | ใช้สิทธิ์โปรอัพ STAR (HOLD): ขยายผู้รับสิทธิ์ | เฉพาะลูกทีมสายตรง → ใต้สายผู้แนะนำไม่เกิน 5 ชั้น (นับตามสายจริง); อัตรา Fast Start เท่าเดิม ผู้ถือสิทธิ์ได้ตามชั้นของตัวเอง (120/5/5/3/2% สำหรับ VVIP ขึ้นไป) | commit เดียวกับแถวนี้ · `app/Services/PromoRightService.php`, `resources/views/frontend/jp-clarify.blade.php` | ลูกค้าขอ; ผู้ใช้ยืนยันหลังรับทราบอัตราที่ลดลงเมื่อใช้กับชั้น 2–5 |
| 2026-12-25 | SalePage: ตั้ง PV ต่อเซตโปรโมชันได้ | ฐานโบนัส = PV ตามสินค้า × จำนวน → ใช้ PV ของเซตถ้าตั้งไว้ (ว่าง = ตามสินค้าเหมือนเดิม, 0 = ไม่จ่าย) มีผลกับ Fast Start (PV เต็ม) และ PV รอบคืน (PV ÷ 2) เฉพาะออเดอร์ใหม่ | migration `2026_12_25_000001`, `SalePageOrderService`, `SalePageSettingController`, `salepage_setting/form.blade.php`, `bonus_summary/index.blade.php` | ลูกค้าต้องการแยก PV ของเซตออกจากราคา / ผู้ใช้สั่ง |
| 2026-12-10 | นำเข้า eWallet จากเอกเซล: เปลี่ยนเป็นหักภาษี 3% จากยอดในไฟล์ + เพิ่มรายงานสรุป Excel | จ่ายเต็มยอด ไม่หักภาษี (tax_total 0) → ยอดไฟล์ = ก่อนหักภาษี, tax_total = 3% (ปัดครึ่งขึ้น 2 ตำแหน่งต่อแถว), bonus_full = ยอดไฟล์, amt และ ewallet/ewallet_use บวกด้วยยอดสุทธิ, tax_percen = 3 | commit "นำเข้า eWallet หัก 3%" (branch feature/salepage): `EwalletImportService`, `EwalletImportController`, migration `2026_12_10_000002`, views `ewallet_import/*`, `bonus_summary/index.blade.php` | ผู้ใช้สั่ง: หัก 3% ตอนนำเข้า และมีรายงานแจ้งยอดชัดเจน |
| 2026-12-10 | เพิ่มเมนูนำเข้า eWallet จากเอกเซล (กระเป๋าเงิน → นำเข้า eWallet) ใช้จ่าย All Sale รายเดือน | All Sale แสดงแค่ "ปิด" → "ปิด (ไม่คำนวณอัตโนมัติ)" + จ่ายด้วยนำเข้าเอกเซล type 1 status 2 เต็มยอด ไม่หักภาษี บวก ewallet/ewallet_use ไม่เพิ่ม bonus_total ตรวจตาราง+ยืนยันก่อนจ่าย กันจ่ายซ้ำ (ไฟล์/รหัสซ้ำ/note เดิม) | commit "นำเข้า eWallet จากเอกเซล" (branch feature/salepage): `EwalletImportController`, `EwalletImportService`, migration `2026_12_10_000001`, `bonus_summary/index.blade.php` | ผู้ใช้สั่ง: ให้ลูกค้านำเข้า eWallet เองจากเอกเซล |
| 2026-12-11 | โบนัสออเดอร์ SalePage: เลิกเช็ค Active (expire_date) ของผู้รับ Fast Start | ผู้รับที่ expire_date ว่าง/หมดอายุ ได้ 0 และไม่เลื่อนชั้น → ได้โบนัสตามอัตราปกติ (ข้ามเฉพาะไม่มีชื่อ/cancel/MC) | (ยังไม่ commit) `SalePageBonusService`, `bonus_summary/index.blade.php`, `docs/salepage-affiliate-bonus.md` | ผู้ใช้สั่ง |
| 2026-12-09 | โบนัสออเดอร์ SalePage: ข้าม cancel/MC ไม่นับเป็นชั้น + เพิ่มกติกา SalePage ในหน้าสรุป (Active, PV÷2 เข้า Balance, จ่ายเมื่อสลิปผ่าน) | Fast Start SalePage ข้ามเฉพาะไม่มีชื่อ (MC นับเป็นชั้น จ่าย 0) → ข้ามไม่มีชื่อ/cancel/MC ไม่นับเป็นชั้น เหมือนแจง/ซื้อโปร | (ยังไม่ commit) `SalePageBonusService`, `bonus_summary/index.blade.php`, `docs/salepage-affiliate-bonus.md` | ผู้ใช้สั่ง ให้ตรงกฎ main |
| 2026-12-09 | หน้าสรุป: ติดป้าย "แจ้ง Dev" ในข้อสังเกต (แก้เฉพาะเอกสาร ไม่เปลี่ยนกติกา) | ไม่มีป้าย → ป้ายที่ข้อ วันหมดอายุไม่สม่ำเสมอ / ตารางอัตราซ้ำหลายที่ / ยืนยันสิทธิ์ไม่เพิ่ม bonus_total | (ยังไม่ commit) `bonus_summary/index.blade.php` | ผู้ใช้สั่ง |
| 2026-12-09 | อัปเดตข้อสังเกตหน้าสรุป: ความหมาย `jang_pv.type` (แก้เฉพาะเอกสาร ไม่เปลี่ยนกติกา) | "type 1,2,5,6 ยังหาจุดบันทึกไม่พบ" → 1 ยืนยันสิทธิ์ (`JPController::jang_pv_active`), 2 แจง Cashback (`jang_pv_cash_back`), 5 ซื้อสินค้า (`ConfirmCartController::run_payment`, `ApiFunction7Controller`), 6 โอน PV (`tranfer_pv`), 9 ตัด PV manual (`ReducePvManualController`) | (ยังไม่ commit) `bonus_summary/index.blade.php` | ผู้ใช้ชี้ข้อค้างในหน้า |
| 2026-12-09 | Fast Start ของ แจง / ซื้อโปร: ข้ามผู้รับตำแหน่ง MC เพิ่ม ให้ทุกเส้นทาง (สมัคร/แจง/ซื้อโปร) ข้ามเหมือนกัน | นับ MC เป็น 1 ชั้น (จ่าย 0 แล้วชั้นถัดไปเลื่อน) → ข้าม MC ไม่นับเป็นชั้น เดินขึ้นต่อ (รวมข้ามไม่มีชื่อ/cancel/MC ครบทุกเส้นทาง) | (ยังไม่ commit) `JPController::findJangPvBonusUser`, `ConfirmCartController` (jang_pv_upgrad, runbonus_faststart) | ผู้ใช้สั่ง |
| 2026-12-09 | Fast Start ของ แจง / ซื้อโปร: ข้ามผู้รับสถานะ cancel เพิ่ม (ไม่นับเป็นชั้น เดินขึ้นต่อ) | ข้ามเฉพาะคนไม่มีชื่อ → ข้ามคนไม่มีชื่อ **หรือ** status_customer = cancel; เพิ่ม guard กันวนไม่รู้จบเมื่อสายหมด | (ยังไม่ commit) `JPController::findJangPvBonusUser`, `ConfirmCartController` (jang_pv_upgrad, runbonus_faststart) | ผู้ใช้สั่ง |
| 2026-12-08 | สร้างหน้า "สรุปโบนัสและเงื่อนไขการจ่าย" (ฐานข้อมูลสรุปชุดแรก) และตั้งกฎนี้ | – → หน้าใหม่ในเมนูหลังบ้านต่อจาก "การเรียนรู้" | `b20b3e5d` + ย้ายเมนู/แก้ข้อความ (ยังไม่ commit ณ ตอนเขียน), `BonusSummaryController`, `bonus_summary/index.blade.php` | ผู้ใช้สั่ง เพื่อให้มีเอกสารเงื่อนไขโบนัสทั้งระบบ |
| 2026-12-08 | ใช้สิทธิ์โปรอัพ STAR บันทึก `jang_pv` ให้รหัสปลายทาง | ไม่บันทึก (Fast จ่ายและอัพ STAR แต่ PV ไม่เข้า Balance) → บันทึก `jang_pv` type 3, PV ของสินค้า, ตำแหน่ง STAR, ผูก `code_order`; ลบแถวนี้ด้วยถ้าขั้นตอนหลังล้มเหลว | `bfc0b6ee` `app/Services/PromoRightService.php` | ลูกค้าแจ้ง PV ไม่เข้า Balance; ตรวจข้อมูลจริงพบรหัส A625351 ขาด 400 PV |
| 2026-12-08 | เตรียมสคริปต์เติม PV ย้อนหลังของ A625351 (ข้อมูล ไม่ใช่การเปลี่ยนกติกา) | เพิ่มแถว `jang_pv` 400 PV (type 3) ให้รหัส A625351 เข้ารอบคำนวณคืนถัดไป | `3f9ae2e4` `database/sql_patches/2026-12-08_backfill_jang_pv_A625351.sql` | แก้ผลกระทบของบั๊กข้างบน (ให้ผู้ดูแลระบบรันบนฐานจริงเอง) |
| 2026-12-05 | ย้อนกลับการปรับ % Matching ชั้น 3–5 | 15/3/2 → กลับเป็น 10/5/5 (รวมชั้น 1–5 = 15/10/10/5/5) | `a125d798` (revert ของ `03a1eb0c`) | ผู้ใช้สั่งย้อนกลับ |
| 2026-12-05 | เพิ่มโปรอัพ STAR แบบ promo_type + สิทธิ์ HOLD + รายงานแอดมิน | – → ซื้อทันที (MB–VVIP) / บังคับ HOLD (STAR ขึ้นไป) / ใช้สิทธิ์กับลูกทีม | `25c9b0ae` `PromoRightService`, `PositionService`, `ConfirmCartController` ฯลฯ | ผู้ใช้สั่งเพิ่มโปรโมชั่น |
| 2026-12-01 | ปรับ % Matching ชั้น 3–5 (ภายหลังย้อนกลับ) | 10/5/5 → 15/3/2 (ป้ายฝั่งสมาชิกเปลี่ยนไปอ่านจากค่าที่บันทึกไว้) | `03a1eb0c` `RunPerDay_pv_ab03Controller`, `BonusController` | ผู้ใช้สั่ง (รวมทุกชั้นยัง 45%) |

> หมายเหตุ: ประวัติก่อนวันที่ 2026-12-01 ยังไม่ได้ย้อนบันทึก (เริ่มบันทึกจากวันที่ตั้งกฎนี้)
