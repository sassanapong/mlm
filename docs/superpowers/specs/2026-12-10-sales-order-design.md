# ระบบใบสั่งขาย (SO) + รายงาน SO — Design

วันที่: 2026-12-10

## เจตนา / ทำไม
ปัจจุบันระบบขายได้ทางเดียวคือสมาชิกสั่งผ่านหน้าร้าน (`db_orders`). ต้องการเอกสารขายส่งแยกต่างหาก
สำหรับขายให้ตัวแทน หรือลูกค้าใครก็ได้ ที่ไม่ผ่านหน้าร้าน ให้แอดมินออก SO, อนุมัติ, ส่งของ (ตัดสต็อกจริง)
และดูรายงานยอดขายส่งได้ — ทำงานคู่กับระบบ PO ที่มีอยู่ (PO = ของเข้า, SO = ของออก)

## เป้าหมาย
- แอดมินสร้าง/แก้ไข/ส่งอนุมัติ/อนุมัติ/ตีกลับ/ยกเลิก SO ได้ โครงเดียวกับ PO
- ส่งของได้หลายรอบ (ใบส่งของ DO) ตัดสต็อกตอนส่งของ จากคลังที่เลือก แบบ FIFO ตามวันหมดอายุ
- PDF ใบสั่งขาย และ PDF ใบส่งของ (หัวบริษัทเดียวกับ PO, จำนวนเงินเป็นตัวอักษรไทย)
- รายงาน SO: การ์ดสรุป, ยอดตามลูกค้า, ยอดตาม SKU, ใบค้างส่ง + Export Excel
- สิทธิ์แยก `so.view / so.create / so.approve / so.deliver / so.void / so.report`

## ไม่ทำ (non-goals)
- ไม่ผูก PV / โบนัส / คอมมิชชั่น / สมาชิก MLM
- ไม่แตะ `db_orders`, `db_order_products_list` และรายงานยอดขายหน้าร้านเดิม
- ไม่ทำทะเบียนลูกค้า (customer master) — พิมพ์ลงใบ + autocomplete จากใบเก่า (เหมือน supplier ใน PO)
- ไม่ทำระบบรับชำระเงิน/ลูกหนี้/ใบกำกับภาษี (ทำเพิ่มทีหลังได้)
- ไม่ทำรับคืนสินค้าจากลูกค้า (return) — ต่างจาก "ยกเลิกใบส่งของ" ที่ใช้แก้ DO ที่ออกผิด (ดูด้านล่าง)
- ไม่ทำการขายหลายหน่วย (ลัง/แพ็ค) — ขายเป็นหน่วยของ SKU เท่านั้น (ผู้ใช้เลือก)

## Anti-goals (ถือว่าล้มเหลวแม้ใช้งานได้)
- สต็อกใน `db_stocks` ไม่ตรงกับของที่ส่งออกจริง หรือ DO ล้มกลางทางแล้วสต็อกถูกตัดไปครึ่งเดียว
- SO ไปโผล่ในรายงานยอดขาย/PV ของสมาชิก หรือทำให้การตัดสต็อกอัตโนมัติของออเดอร์หน้าร้านผิด

## ข้อจำกัด
- Laravel 8, query builder (`DB::table`) + Service class, Blade `layouts.backend.app_new` — ตามแบบ PO
- ตารางเก่า (`db_stocks`, `db_stock_movement`, `db_orders` …) อาจเป็น MyISAM → transaction/lockForUpdate
  ไม่ย้อนกลับให้. ตาราง SO ใหม่สร้างเป็น InnoDB ชัดเจน; ฝั่งสต็อกต้อง **ตรวจความพอทั้งหมดก่อนเขียนจริง**
  (validate-then-write) เพื่อไม่ให้ล้มกลางทาง. ห้ามทดสอบเขียนลงตาราง MyISAM ของจริง
- สิทธิ์: ทุก route ต้องลงใน `config/admin_permissions.php` ไม่งั้นถูกปฏิเสธ (deny by default)

## แนวทางที่พิจารณา
- **ก. ลอกโครง PO กลับทิศสต็อก, ตัดสต็อกตอนส่งของ (DO), ส่งทยอยได้** — ✅ เลือก
  เหตุผล: ขายส่งมักส่งไม่ครบรอบเดียว, สต็อกตรงกับของออกจริง, ผู้ใช้คุ้นกับ PO อยู่แล้ว. แลกกับงานเยอะสุด
- ข. เหมือน ก. แต่ตัดสต็อกตอนอนุมัติทีเดียว ไม่มี DO — เร็วกว่าแต่ส่งทยอยไม่ได้ ของออกไม่ตรงต้องแก้มือ
- ค. ใส่ใน `db_orders` เป็นออเดอร์พิเศษ — ตกไป: MyISAM + เสี่ยงไปกระทบ PV/โบนัส

## การออกแบบ

### สถานะ
`draft` → `pending` (ส่งอนุมัติ) → `approved` → `partial` (ส่งบางส่วน) → `delivered` (ส่งครบ)
- ตีกลับ: `pending` → `draft` ต้องใส่ `reject_note`
- ยกเลิก: จาก draft/pending/approved และยังไม่มีการส่งของเลย ต้องใส่ `cancel_note`
- ปิดใบ (close): จาก `partial` — ส่งไม่ครบแต่จะไม่ส่งต่อแล้ว ต้องใส่หมายเหตุ → สถานะ `closed`
  (ไม่มีใน PO; เพิ่มเพราะขายส่งมักลูกค้าลดจำนวนกลางทาง)
- แก้ไขได้เฉพาะ `draft`
- ผู้สร้าง/ผู้ส่งอนุมัติ อนุมัติใบตัวเองไม่ได้ ยกเว้น super admin (กฎเดียวกับ PO)

### เลขที่เอกสาร
- SO: `SO-YYYYMM-0001`, ใบส่งของ: `DO-YYYYMM-0001` — ใช้ `nextNo` แบบเดียวกับ PO (ปี ค.ศ., รันรายเดือน)

### ตาราง (migration ใหม่ `2026_12_10_000001_create_sales_orders.php`, InnoDB)
- `sales_orders`: id, so_no (unique), status, order_date, delivery_date (กำหนดส่ง),
  customer_name, customer_address, customer_tax_id, customer_contact, customer_phone, payment_term,
  branch_id_fk, warehouse_id_fk (คลังตั้งต้น), subtotal, discount, vat_mode (none|exclude|include), vat_rate,
  vat_amount, total, note, created_by, submitted_by/at, approved_by/at, reject_note, rejected_by/at,
  cancelled_by/at, cancel_note, closed_by/at, close_note, timestamps
- `sales_order_items`: sales_order_id, materials_id, sku_code, name, unit_name, qty, unit_price, amount, delivered_qty
- `sales_order_deliveries` (หัว DO): delivery_no (unique), sales_order_id, status (`active`|`void`), delivered_date, branch_id_fk,
  warehouse_id_fk, ship_to (ที่อยู่ส่ง, default จากใบ SO), note, delivered_by, void_note, voided_by/at, timestamps
- `sales_order_delivery_items`: delivery_id, sales_order_item_id, materials_id, qty,
  detail (JSON รายการ lot ที่ถูกตัด: stock_id, lot_number, lot_expired_date, amt)

### สินค้าในใบ
> **เปลี่ยนแปลง 2026-12-14:** SO เลือกเป็น**สินค้า (set) จากเมนู Product** แทน SKU ให้ตรงกับที่ลูกค้าซื้อหน้าบ้าน
> (migration `2026_12_14_000001_add_products_to_sales_order_items`)
> - `sales_order_items.product_id` + `components` (JSON ส่วนประกอบ ณ วันบันทึก: materials_id, qty ต่อ set, sku_code, name, unit_name);
>   บรรทัด set เก็บ `materials_id = 0`; รหัส/ชื่อ/หน่วยมาจาก `products.product_code` / `products_details.product_name` (lang 1) / `dataset_product_unit`
> - ให้เลือกเฉพาะสินค้าที่ผูก SKU ใน `product_materals` แล้ว (ไม่สนใจสวิตช์ `stock_auto_deduct` ของหน้าบ้าน)
> - ส่งของ: แตก set เป็น SKU × จำนวนต่อ set แล้วตัด FEFO ทีละ SKU; `sales_order_delivery_items` หนึ่งแถวต่อ SKU (`qty` = จำนวน SKU, `set_qty` = จำนวน set)
>   `delivered_qty` นับเป็น set; ยกเลิก DO ลดตาม `set_qty`
> - ราคาตั้งต้น = ราคาขาย SO ล่าสุดของ set นั้น ถ้าไม่มีใช้ `products_cost.selling_price`
> - บรรทัดเก่าแบบ SKU (`product_id` null) ยังเปิดดู/ส่งของ/ยกเลิก DO ได้ตามเดิม; แก้ร่างเก่าต้องเลือก set ใหม่
>
> ข้อด้านล่างคือแบบเดิม (SKU) เก็บไว้อ้างอิง
- เลือกจาก SKU (`matreials`) แบบเดียวกับ PO — สต็อกนับที่ SKU อยู่แล้ว
- **หน่วยล็อกตามหน่วยของ SKU** (`matreials.unit_name`) แก้ไม่ได้ในฟอร์ม; service เขียน unit_name จาก SKU เสมอ
  (ต่างจาก PO ที่ปล่อย free text) — qty = หน่วยเดียวกับที่ตัดสต็อก (ผู้ใช้เลือก)
- ราคาต่อหน่วย prefill จากราคาขาย SO ล่าสุดของ SKU นั้น (route `sales_orders_sku`), แก้ได้
- แสดงยอดคงเหลือของ SKU ในหน้าฟอร์ม (ใช้ `StockService::onHand`)

### การส่งของ / ตัดสต็อก
- ในหน้า show ของใบที่ `approved`/`partial`: ฟอร์มส่งของ เลือกสาขา+คลัง, ใส่จำนวนส่งแต่ละบรรทัด
  (ห้ามเกินที่ค้างส่ง), วันที่ส่ง, ที่อยู่ส่ง, หมายเหตุ
- เพิ่ม `StockService::issue(materialId, branchId, warehouseId, amt, ref)`: ตัด FIFO ตามวันหมดอายุ **เฉพาะคลังที่เลือก**
  คืนค่า array lot ที่ตัด; เขียน `db_stock_movement` `in_out=2`, `ref_table='sales_orders'`, doc_no = so_no, ref_doc = delivery_no
- ปรับ `StockService::movement` ให้รับ ref (table/id/doc) แทนการผูก `$order` ตายตัว (ของเดิมยังทำงานเหมือนเดิม)
- **ยอดที่ส่งได้** (my call) = ผลรวม lot ในคลังที่เลือกที่ `amt > 0`, ไม่ใช่ `NO-LOT`, และยังไม่หมดอายุ
  (`lot_expired_date IS NULL` หรือ `>= วันที่ส่ง`). lot หมดอายุไม่ถูกหยิบ. SO ไม่ไปชดเชย/เติม lot `NO-LOT` ที่ติดลบ
- **ห้ามส่งเกินยอดที่ส่งได้**: ตรวจยอดทุกบรรทัด (รวม SKU ซ้ำในใบ) ก่อนเขียนอะไรเลย ไม่พอ → แจ้ง error ไม่บันทึก
  (ไม่ใช้ `NO-LOT`; ต่างจากออเดอร์หน้าร้าน เพราะแอดมินเป็นคนกดส่งของเองและควรเห็นของจริง)
- **กันตัดชนกัน** (my call): เพราะ `db_stocks` อาจเป็น MyISAM (lockForUpdate ไม่มีผล) ใช้ MySQL named lock
  `GET_LOCK('stock_write', 10)` / `RELEASE_LOCK` ครอบช่วง "ตรวจ + ตัด" ของ SO และครอบ `deduct`/`giveBack` เดิมของออเดอร์หน้าร้าน
  ด้วย (ผ่าน helper เดียว `StockService::withLock`). พฤติกรรมหน้าร้านไม่เปลี่ยน แค่ต่อคิวกัน. ถ้ารอล็อกไม่ได้ → SO แจ้งให้ลองใหม่;
  หน้าร้านใช้ `syncOrderSafe` อยู่แล้ว (ล้มไม่กระทบการจ่ายเงิน, `reconcile` ตามเก็บ). ขั้นแรกของการลงมือให้เช็ค
  `SHOW TABLE STATUS` ของ `db_stocks`/`db_stock_movement` แล้วบันทึกผลไว้ในแผน
- หลังบันทึก: เพิ่ม delivered_qty, สถานะ → partial / delivered

### ยกเลิกใบส่งของ (void DO) — ผู้ใช้เลือก
- ปุ่ม "ยกเลิกใบส่งของ" ในหน้า show ต่อ DO ที่ `active`, ต้องใส่ `void_note`, สิทธิ์ `so.void`
- คืนสต็อกเข้า lot เดิมตาม `detail` JSON ของแต่ละบรรทัด (ภายใต้ล็อกเดียวกัน), เขียน movement `in_out=1`
  ref_table `sales_orders` หมายเหตุ "ยกเลิกใบส่งของ DO-…"
- ลด delivered_qty ของบรรทัด SO, คำนวณสถานะใหม่ (delivered → partial → approved ถ้าไม่เหลือ DO ที่ active)
- ยกเลิกได้เฉพาะเมื่อ SO ยังไม่ `closed`; DO ที่ void ยังแสดงในประวัติ (ขีดฆ่า) และ PDF พิมพ์ซ้ำได้พร้อมตรา "ยกเลิก"
- ถ้า lot เดิมหายหรือถูก soft delete ไปแล้ว (my call): ห้ามข้ามแบบ `giveBack` เดิม เพราะสต็อกจะหาย —
  ให้สร้าง lot ใหม่เลขเดิม วันหมดอายุเดิม ในคลังเดิม แล้วคืนเข้า lot นั้น

### PDF
- ใบสั่งขาย (SO) และใบส่งของ (DO, ไม่มีราคา มีช่องเซ็นผู้ส่ง/ผู้รับ) — ใช้ mPDF + หัวบริษัทจาก `app_settings company.*` เดิม

### รายงาน SO (`sales_orders_report`)
- ตัวกรอง: ช่วงวันที่ (order_date), สถานะ, ลูกค้า
- การ์ดสรุป: จำนวนใบ, ยอดขาย, มูลค่าส่งแล้ว, มูลค่าค้างส่ง — นิยาม (my call):
  - นับเฉพาะใบ approved / partial / delivered / closed (ไม่นับ draft, pending, cancelled; แสดงจำนวนใบ pending แยก)
  - ยอดขาย = `total` (หลังส่วนลด รวม VAT); ใบ closed นับเฉพาะส่วนที่ส่งจริง
  - มูลค่าส่งแล้ว/ค้างส่ง = Σ(qty × unit_price) ต่อบรรทัด × (total ÷ subtotal) เพื่อเฉลี่ยส่วนลด+VAT ให้รวมกันได้เท่ายอดขาย
  - ส่วนที่ไม่ได้ส่งของใบ closed ไม่นับเป็นค้างส่ง; DO ที่ void ไม่นับ
- ตาราง: ยอดตามลูกค้า, ยอดตาม SKU (qty สั่ง/ส่งแล้ว/ค้าง), รายการใบค้างส่ง (approved/partial)
- Export Excel ด้วย maatwebsite (`app/Exports/SalesOrderReportExport.php`) ตามตัวกรองเดียวกัน

### ไฟล์ที่จะเพิ่ม/แก้
- ใหม่: migration, `app/Services/SalesOrderService.php`, `app/Http/Controllers/Backend/SalesOrderController.php`,
  `resources/views/backend/sales_order/{index,form,show,pdf,delivery_pdf,report,_style}.blade.php`,
  `app/Exports/SalesOrderReportExport.php`
- แก้: `routes/web-backend.php` (กลุ่ม route `sales_orders*` ถัดจาก PO), `config/admin_permissions.php` (กลุ่ม `sales_order`),
  `navbar.blade.php` + `navbar_mobile.blade.php` (เมนู ใบสั่งขาย / สร้างใบสั่งขาย / รายงานการขายส่ง),
  `app/Services/StockService.php` (เพิ่ม `issue`, `withLock`, คืนสต็อก DO; ปรับ `movement`; ครอบ `deduct`/`giveBack` ด้วยล็อก),
  `StockSummaryController` (my call: นับ movement `ref_table='sales_orders'` เป็น "ขายออก" ด้วย — สุทธิหลังหัก void)

## ที่ปล่อยให้ผู้สร้างตัดสินใจ
- ดึงโค้ดซ้ำระหว่าง PO/SO (nextNo, VAT, baht text) ออกมาเป็น helper ร่วมหรือไม่ — ทำได้ถ้าไม่เปลี่ยนพฤติกรรม PO
- รายละเอียดหน้าตา/การจัดวาง ให้ตามสไตล์ PO
