-- ============================================================================
-- เติมย้อนหลัง PV โปร 400 PV ของรหัส A625351 (ออเดอร์ใช้สิทธิ์ ON691207-000004)
--
-- สาเหตุ: PromoRightService::useRight จ่าย Fast + อัพตำแหน่งแล้ว แต่ไม่ได้บันทึก jang_pv
--         PV จึงไม่เข้า Balance (log_pv_per_day) -- แก้โค้ดแล้ว (commit bfc0b6ee)
--         สคริปต์นี้เติมรายการที่ขาดของรหัสนี้ (มีรายการเดียว)
--
-- วิธีทำงาน: เพิ่มแถว jang_pv 1 แถว (type 3, status_run_pv_upline = pending)
--            งานรันรายวัน bonus_allsale_permounth_03 จะหยิบไปดัน PV ขึ้นสายบนเอง
--            PV นี้จะถูกนับเป็นของ "วันที่ created_at" ไม่ใช่วันที่ 7 ธ.ค.
--
-- ข้อควรระวัง:
--   * ต้องรันก่อนงานรายวันรอบเที่ยงคืนของวันที่ต้องการ (งานรันประมาณ 00:05 น. เวลาไทย)
--   * created_at ในตาราง jang_pv เก็บเป็นเวลา UTC (เวลาไทย - 7 ชม.)
--     สคริปต์ใช้ UTC_TIMESTAMP() ให้ตรงกับที่ระบบบันทึกปกติ
--     ถ้ารันหลังงานรายวันของวันนั้นทำงานไปแล้ว แถวนี้จะค้าง pending ไม่ถูกคำนวณ
--   * รันซ้ำได้ปลอดภัย: ไม่เพิ่มซ้ำถ้ามีแถวของออเดอร์นี้อยู่แล้ว
--   * ทำตามลำดับ: ขั้นที่ 1 (ตรวจก่อน) -> ขั้นที่ 2 (เติม) -> ขั้นที่ 3 (ตรวจหลัง)
-- ============================================================================


-- ---------- ขั้นที่ 1: ตรวจก่อนเติม (ผลที่ถูกต้อง: ออเดอร์เป็น hold/PV 0, jang_pv ของออเดอร์นี้ = 0 แถว) ----------
SELECT code_order, customers_user_name, pv_total, order_status_id_fk, type_order
FROM db_orders WHERE code_order = 'ON691207-000004';

SELECT COUNT(*) AS jang_pv_rows_of_this_order
FROM jang_pv WHERE code_order = 'ON691207-000004';

SELECT id, owner_user_name, status, used_for_user_name, used_code_order
FROM promo_rights WHERE used_code_order = 'ON691207-000004';

SELECT user_name, qualification_id, upline_id, type_upline, status_customer
FROM customers WHERE user_name = 'A625351';


-- ---------- ขั้นที่ 2: เติมรายการ ----------
START TRANSACTION;

INSERT INTO jang_pv
    (code, code_order, customer_username, to_customer_username,
     old_position, position, pv_old, pv, pv_balance,
     type, status, note_orther, created_at, updated_at)
SELECT
    'PJ691207-900001',
    'ON691207-000004',
    '1192017',                -- เจ้าของสิทธิ์
    'A625351',                -- รหัสปลายทางที่ใช้สิทธิ์
    'MB',                     -- ตำแหน่งก่อนอัพ
    'STAR',                   -- ตำแหน่งหลังอัพ (ตามสิทธิ์โปรอัพ STAR)
    IFNULL((SELECT pv FROM customers WHERE user_name = '1192017'), 0),
    400,
    IFNULL((SELECT pv FROM customers WHERE user_name = '1192017'), 0),
    3,
    'Success',
    'เติมย้อนหลัง PV โปรใช้สิทธิ์ (บั๊ก useRight ไม่บันทึก jang_pv)',
    UTC_TIMESTAMP(),
    UTC_TIMESTAMP()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM jang_pv WHERE code_order = 'ON691207-000004')
  AND NOT EXISTS (SELECT 1 FROM jang_pv WHERE code = 'PJ691207-900001');

-- ต้องได้ "1 row affected" (ถ้าได้ 0 แปลว่ามีแถวอยู่แล้ว ไม่ต้อง COMMIT ซ้ำ)
SELECT ROW_COUNT() AS inserted_rows;

COMMIT;


-- ---------- ขั้นที่ 3: ตรวจหลังเติม (ต้องเห็น 1 แถว status_run_pv_upline = pending) ----------
SELECT id, code, code_order, customer_username, to_customer_username,
       position, pv, type, status, status_run_pv_upline, status_run_bonus7, created_at
FROM jang_pv WHERE code_order = 'ON691207-000004';


-- ---------- (หลังงานรายวันรันเสร็จ) ตรวจว่า PV เข้า Balance แล้ว ----------
-- ต้องเห็น PV 400 ของ A625351 ในทุกแถวของสายบน และ status_run_pv_upline เปลี่ยนเป็น success
-- SELECT user_name, user_name_recive, pv, type, date_action
-- FROM log_pv_per_day
-- WHERE user_name_recive = 'A625351' AND pv = 400;
--
-- SELECT status_run_pv_upline FROM jang_pv WHERE code_order = 'ON691207-000004';


-- ---------- ย้อนกลับ (เฉพาะกรณีเติมผิดและงานรายวันยังไม่รัน) ----------
-- DELETE FROM jang_pv
-- WHERE code = 'PJ691207-900001' AND code_order = 'ON691207-000004'
--   AND status_run_pv_upline = 'pending';
