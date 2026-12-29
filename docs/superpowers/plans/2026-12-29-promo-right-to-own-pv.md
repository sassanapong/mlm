# Promo Right → Own PV Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans (native, ทำในเซสชันเดียว)

**Goal:** สมาชิกรับ PV ของสิทธิ์โปรอัพ STAR เข้า PV สะสมตัวเอง

**Architecture:** เมธอดใหม่ใน `PromoRightService` + route POST เดียว + ตัวเลือกในกล่อง "จัดการโปร"

**Tech Stack:** Laravel 8, Blade, jQuery

**Spec:** `docs/superpowers/specs/2026-12-29-promo-right-to-own-pv-design.md`

## Global Constraints

- `jang_pv.type = 6`, `status = 'Success'`, ผู้ทำ = ผู้รับ = เจ้าของสิทธิ์ (ไม่เข้า Balance)
- ไม่แตะ `ewallet`, `pv_all`, `pv_upgrad`, ตำแหน่ง, วันหมดอายุ, ออเดอร์
- ไม่มี migration
- หน้าสรุปโบนัส + `asOf` + ประวัติปรับแก้ อยู่ใน commit เดียวกับโค้ด

## Review Focus

1. กดซ้ำ / สองแท็บ: PV บวกครั้งเดียว
2. สิทธิ์ของคนอื่น: ปฏิเสธ
3. สิทธิ์หมดอายุ: ปฏิเสธ
4. สินค้าไม่มี PV: ปฏิเสธ สิทธิ์ยัง `held`
5. บันทึก `jang_pv` ล้มเหลว: สิทธิ์ยัง `held`, PV ไม่เพิ่ม

## Task 1: Service + route

**Files:** `app/Services/PromoRightService.php`, `app/Http/Controllers/Frontend/JPController.php`, `routes/web-frontend.php`, Test `tests/Feature/PromoRightTakePvTest.php`

**Produces:** `PromoRightService::takeRightPv($ownerUserName, $rightId): array{status,message}`; route `take_promo_right_pv` (POST `right_id`, middleware `prevent-repeated-clicks`); `activeRights()` เพิ่มคอลัมน์ `pv`

- [ ] เขียนเทสต์ตาม Review Focus 1–5 และกรณีสำเร็จ (PV +400, สิทธิ์ `used`, แถว type 6) แล้วรันให้ล้มเหลว
- [ ] เขียนเมธอด: ตัดสิทธิ์แบบ `WHERE status='held'` → บันทึก `jang_pv` → บวก `customers.pv` เป็นขั้นสุดท้าย
- [ ] เพิ่ม controller/route แล้วรันเทสต์ให้ผ่าน

## Task 2: หน้าจอ

**Files:** `resources/views/frontend/jp-clarify.blade.php`, `app/Http/Controllers/Backend/PromoRightReportController.php`

- [ ] ตัวเลือก "ใช้อัพ STAR ให้ลูกทีม" / "รับ PV เข้าบัญชีตัวเอง" + ยืนยันก่อนส่ง
- [ ] รายงานแอดมินแสดง "รับเป็น PV" เมื่อ `used` และ `used_for_user_name == owner_user_name`

## Task 3: เอกสารกติกา

**Files:** `resources/views/backend/bonus_summary/index.blade.php`, `app/Http/Controllers/Backend/BonusSummaryController.php`, `docs/bonus-summary-rules.md`

- [ ] อัปเดตหัวข้อโปรอัพ STAR, ความหมาย type 6, `asOf`, แถวประวัติ
