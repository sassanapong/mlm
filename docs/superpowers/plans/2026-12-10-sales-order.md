# ใบสั่งขาย (SO) + รายงาน SO — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** ระบบใบสั่งขายส่ง (SO) ฝั่งแอดมิน: ร่าง→อนุมัติ→ส่งของ (DO) ตัดสต็อก FIFO จากคลังที่เลือก, ยกเลิก DO คืนสต็อก, PDF, รายงาน + Excel

**Architecture:** ลอกโครง PO (`PurchaseOrderService` / `PurchaseOrderController` / views `backend/purchase_order`) เป็น `SalesOrderService` / `SalesOrderController` / `backend/sales_order`. งานสต็อกเพิ่มใน `StockService` (issue / restore / withLock) โดยไม่เปลี่ยนพฤติกรรมการตัดสต็อกออเดอร์หน้าร้าน. ใช้ query builder (`DB::table`) ตามแบบโค้ดเดิม

**Tech Stack:** Laravel 8, PHP 8.2, MySQL, mPDF (`PDF` facade), maatwebsite/excel 3.1, PHPUnit (sqlite :memory: ตาม `phpunit.xml`)

**Spec:** `docs/superpowers/specs/2026-12-10-sales-order-design.md`

## Global Constraints
- ห้ามรัน test / migration / เขียนข้อมูลใดๆ ลงฐาน `.env` (mlm_demo บน 203.146.127.157) — test ใช้ sqlite :memory: เท่านั้น. ตารางเก่าบางตัวเป็น MyISAM ย้อนกลับไม่ได้
- ทำบน branch `Branch_jack_dev` ตรงๆ (ผู้ใช้เลือก). ขั้น "Commit" = `git add <เฉพาะไฟล์ของ task>` แล้ว `git commit` — ห้าม `git add -A`/`.`, ห้าม push. ผู้ใช้มีงานค้างไม่ commit ใน `app/Http/Controllers/Frontend/OrderController.php`, `app/Services/StockService.php` (allowNegative/validateItems), `resources/views/backend/stock/takeout/index.blade.php` — ห้าม commit ส่วนนั้นและห้ามแก้ทับ
- เลขที่: SO `SO-YYYYMM-0001`, DO `DO-YYYYMM-0001` ผ่าน `PurchaseOrderService::nextNo($table, $column, $prefix)` (ใช้ซ้ำ ไม่ copy)
- ยอดเงินใช้ `PurchaseOrderService::totals()` และ VAT_MODES เดิม; บาทเป็นตัวอักษรใช้ฟังก์ชันเดิมของ PO; หัวบริษัทใช้ `PurchaseOrderService::company()`
- สถานะ SO: `draft, pending, approved, partial, delivered, closed, cancelled` ป้ายไทย: ร่าง / รออนุมัติ / อนุมัติแล้ว รอส่งของ / ส่งของบางส่วน / ส่งของครบ / ปิดใบ / ยกเลิก
- หน่วยในใบ SO = `matreials.unit_name` เสมอ (ไม่รับจากฟอร์ม)
- ยอดที่ส่งได้ = Σ `db_stocks.amt` ของ lot ในคลังที่เลือก ที่ `amt > 0`, `deleted_at IS NULL`, `lot_number <> 'NO-LOT'`, และ (`lot_expired_date IS NULL` หรือ `>= delivered_date`)
- movement ของ SO: `ref_table='sales_orders'`, `ref_table_id`=SO id, `doc_no`=so_no, `ref_doc`=delivery_no; ส่งของ `in_out=2`, คืนจาก void `in_out=1`
- สิทธิ์: `so.view, so.create, so.approve, so.deliver, so.void, so.report` ในกลุ่ม `sales_order` (label "ขายส่ง (SO)")
- ข้อความ error/UI เป็นภาษาไทย สไตล์เดียวกับ PO

## Review Focus
1. SKU เดียวกันอยู่ 2 บรรทัดในใบ SO → ตอนส่งของ การตรวจยอดต้องรวมต่อ SKU ไม่ใช่ต่อบรรทัด (test ใน Task 4)
2. lot ที่หมดอายุ "วันเดียวกับวันส่ง" ยังนับว่าส่งได้; lot หมดอายุก่อนวันส่งไม่ถูกหยิบแม้จะเป็น FIFO แรก (test ใน Task 2)
3. ใบที่ subtotal = 0 หรือส่วนลด ≥ subtotal → การเฉลี่ยมูลค่าในรายงานต้องไม่หารศูนย์ (test ใน Task 5)
4. ยกเลิก DO ของใบที่ส่งครบแล้ว → สถานะถอยกลับ partial/approved ถูกต้อง; ยกเลิก DO ของใบ closed ต้องถูกปฏิเสธ (test ใน Task 4)
5. ส่งของไม่ผ่าน (ของไม่พอบรรทัดหลัง) → ไม่มีอะไรถูกเขียนเลย: db_stocks, movement, DO, delivered_qty คงเดิม (test ใน Task 4)

---

### Task 1: Migration + test harness

**Files:**
- Create: `database/migrations/2026_12_10_000001_create_sales_orders.php`
- Create: `tests/Support/SalesOrderTestSchema.php` (trait)
- Test: `tests/Feature/SalesOrder/MigrationTest.php`

**Interfaces:**
- Produces: ตาราง `sales_orders`, `sales_order_items`, `sales_order_deliveries`, `sales_order_delivery_items` (คอลัมน์ตาม spec ส่วน "ตาราง" ทุกตัว; `$table->engine = 'InnoDB'`; `if (!Schema::hasTable(...))` แบบไฟล์ PO; `down()` drop ทั้ง 4). `sales_order_items.delivered_qty` int default 0; `sales_order_deliveries.status` string default `'active'`; `sales_order_delivery_items.detail` text (JSON)
- Produces: trait `Tests\Support\SalesOrderTestSchema` ที่ใช้ร่วมกับ `RefreshDatabase`:
  - `setUpLegacyTables(): void` — สร้างตารางเก่าขั้นต่ำบน sqlite: `matreials` (id, materials_name, sku_code, unit_name, alert_qty, deleted_at, timestamps), `db_stocks` (คอลัมน์ทั้งหมดที่ `StockService::receive/shortageLot` insert + deleted_at, product_unit_id_fk nullable), `db_stock_movement` (คอลัมน์ที่ `StockService::receive` insert + product_unit_id_fk), `warehouse` (id, branch_id_fk, status, deleted_at), `branchs` ถ้า controller ใช้, `app_settings` (key, value). สร้างก่อน migration SO
  - `makeSku(string $code, string $unit = 'ห่อ'): int`
  - `makeLot(int $sku, int $warehouseId, int $amt, ?string $exp = null, string $lot = 'L1', int $branchId = 1): int`
  - `actingAdmin(int $id, bool $super = false): void` — `auth('admin')->setUser(new \Illuminate\Auth\GenericUser(['id'=>$id]))`; ถ้า `AdminPermission::isSuper()` อ่านตาราง/คอนฟิก ให้ seed ตามที่มันอ่าน (ดู `app/Services/AdminPermission.php`)

- [ ] **Step 1:** เขียน `MigrationTest::test_sales_order_tables_exist` — use trait, assert `Schema::hasTable` ทั้ง 4 ตาราง และ `Schema::hasColumns('sales_order_deliveries', ['status','void_note','voided_by','voided_at'])`, `hasColumns('sales_orders', ['closed_by','closed_at','close_note','delivery_date'])`
- [ ] **Step 2:** `php vendor/bin/phpunit tests/Feature/SalesOrder/MigrationTest.php` → FAIL (ตารางไม่มี)
- [ ] **Step 3:** เขียน migration + trait
- [ ] **Step 4:** รันซ้ำ → PASS. ถ้า migration เก่าตัวอื่นพังบน sqlite ให้ trait รันเฉพาะ `--path` ของ migration `2026_12_02_000002`, `2026_12_02_000003`, `2026_12_10_000001` แทน `RefreshDatabase` ทั้งชุด
- [ ] **Step 5:** Commit (ข้าม — ไม่ใช่ git repo)

### Task 2: StockService — withLock, ref movement, available, issue, restore

**Files:**
- Modify: `app/Services/StockService.php` (`movement` บรรทัด ~507, `syncOrder` ~371, เพิ่มเมธอดใหม่ท้ายส่วน "รับเข้า")
- Test: `tests/Feature/SalesOrder/StockIssueTest.php`

**Interfaces:**
- Produces:
  - `StockService::withLock(callable $fn, int $timeout = 10)` — ถ้า driver = mysql: `SELECT GET_LOCK('stock_write', ?)`; ได้ 0/null → throw `RuntimeException('ระบบกำลังตัดสต็อกรายการอื่นอยู่ กรุณาลองใหม่อีกครั้ง')`; `RELEASE_LOCK` ใน `finally`. driver อื่น (sqlite test) เรียก `$fn()` ตรงๆ. คืนค่าของ `$fn`. ต้อง re-entrant ภายใน request (นับ depth ใน static) เพื่อไม่ล็อกซ้อนตัวเอง
  - `StockService::available(int $materialId, int $warehouseId, string $onDate): int` — สูตรตาม Global Constraints
  - `StockService::issue(int $materialId, int $branchId, int $warehouseId, int $amt, string $onDate, array $ref): array` — ตัด FIFO (`lot_expired_date IS NULL` ท้ายสุด, แล้ว id) เฉพาะ lot ที่นับใน `available`; ถ้าไม่พอ throw (ผู้เรียกต้องเช็คก่อนแล้ว นี่คือกันพลาด). คืน `[['stock_id'=>int,'lot_number'=>?string,'lot_expired_date'=>?string,'amt'=>int], ...]`. เขียน movement `in_out=2` ต่อ lot
  - `StockService::restore(array $detail, array $ref): void` — คืน amt เข้า stock_id เดิม; ถ้า lot หาย/ถูก soft delete → `receive()` สร้าง lot เลขเดิม/วันหมดอายุเดิม ในคลังเดิม (อ่าน branch/warehouse จาก `$ref['branch_id']`, `$ref['warehouse_id']`) ; เขียน movement `in_out=1`
  - `$ref` keys: `table, id, doc_no, ref_doc, doc_date, note`
  - `movement($lot, int $amt, int $inOut, array $ref, string $note)` — เปลี่ยนจากรับ `$order`; `deduct`/`giveBack` เดิมส่ง `['table'=>'db_orders','id'=>$order->id,'doc_no'=>$order->code_order,'ref_doc'=>$order->code_order]` → ผลลัพธ์ในตารางเหมือนเดิมทุกคอลัมน์
  - `syncOrder` ครอบด้วย `withLock` (นอก `DB::transaction`) ; `syncOrderSafe` ยังกลืน exception เหมือนเดิม

- [ ] **Step 1: tests**
  - `test_available_excludes_expired_negative_and_nolot` — lot A 10 (exp เมื่อวาน), B 5 (exp วันนี้), C 7 (no exp), NO-LOT −3, lot คลังอื่น 100 → `available(sku, wh, today) === 12`
  - `test_issue_takes_fifo_by_expiry_and_skips_expired` — lots: exp+1วัน 4, exp+30วัน 10, ไม่มี exp 10, หมดอายุแล้ว 50; `issue(..., 6, today, ref)` → detail = [4 จาก lot exp+1, 2 จาก exp+30]; lot หมดอายุยังเป็น 50; มี movement 2 แถว `in_out=2, ref_table='sales_orders', ref_doc='DO-TEST'`
  - `test_issue_throws_when_short` — available 3, issue 5 → RuntimeException และ db_stocks ไม่เปลี่ยน
  - `test_restore_returns_to_same_lots` — issue แล้ว restore detail → amt กลับเท่าเดิม, movement `in_out=1`
  - `test_restore_recreates_missing_lot` — issue, soft delete lot, restore → มี lot ใหม่ lot_number/exp เดิม amt = ที่คืน
  - `test_order_movement_unchanged` — เรียก `movement` ผ่านเส้นทาง order (ใช้ reflection เรียก protected `movement` ด้วย ref ของ order ปลอม) → แถวมี `ref_table='db_orders'`, `doc_no`=code_order
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** implement ตาม Interfaces
- [ ] **Step 4:** รัน → PASS และรันทั้งชุด `php vendor/bin/phpunit` → PASS
- [ ] **Step 5:** Commit (ข้าม)

### Task 3: SalesOrderService — save + สถานะ

**Files:**
- Create: `app/Services/SalesOrderService.php`
- Test: `tests/Feature/SalesOrder/SalesOrderFlowTest.php`

**Interfaces:**
- Consumes: `PurchaseOrderService::nextNo`, `::totals`, `::VAT_MODES`, `::adminId`, `AdminPermission::isSuper()`
- Produces:
  - `const STATUSES` (key => [ป้ายไทย, css class]) ตาม Global Constraints; `label(string): string`
  - `save(array $data, ?int $soId = null): int` — แก้ได้เฉพาะ draft; header ฟิลด์ customer_* , order_date, delivery_date, payment_term, branch_id_fk, warehouse_id_fk, discount, vat_mode, vat_rate, note; `items[]` = `materials_id, qty, unit_price` (sku_code/name/unit_name อ่านจาก `matreials` เสมอ). ต้องมี ≥1 บรรทัด qty>0; customer_name ต้องไม่ว่าง
  - `submit(int)`, `approve(int)`, `reject(int, string)`, `cancel(int, string)`, `close(int, string)` — `transition()` แบบ PO; approve กันอนุมัติใบตัวเองยกเว้น super; cancel ได้เมื่อไม่มี delivered_qty > 0; close จาก `partial` เท่านั้น
  - `lastPrice(int $materialId): ?float` — unit_price ล่าสุดจาก `sales_order_items` ของใบที่ไม่ cancelled
  - `customers(): array` — DISTINCT customer_name (+ address/tax/contact/phone ล่าสุด) สำหรับ autocomplete

- [ ] **Step 1: tests**
  - `test_save_locks_unit_to_sku` — ส่ง `unit_name => 'ลัง'` มา → บันทึกเป็น `'ห่อ'` ของ SKU; so_no ตรง `/^SO-\d{6}-0001$/`; total ตรงกับ `totals()` (qty 3 × 100, discount 20, vat exclude 7 → total 299.60)
  - `test_save_rejects_empty_items` และ `test_edit_only_in_draft`
  - `test_creator_cannot_approve_own` / `test_super_can_approve_own`
  - `test_cancel_blocked_after_delivery` (ตั้ง delivered_qty ตรง) และ `test_close_only_from_partial`
  - `test_last_price_ignores_cancelled`
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** implement
- [ ] **Step 4:** รัน → PASS
- [ ] **Step 5:** Commit (ข้าม)

### Task 4: ส่งของ (DO) + ยกเลิก DO

**Files:**
- Modify: `app/Services/SalesOrderService.php`
- Test: `tests/Feature/SalesOrder/DeliveryTest.php`

**Interfaces:**
- Consumes: `StockService::withLock/available/issue/restore` (Task 2)
- Produces:
  - `deliver(int $soId, array $header, array $lines): string` — `$header`: branch_id_fk, warehouse_id_fk, delivered_date, ship_to, note; `$lines`: `[sales_order_item_id => qty]`. ทั้งหมดอยู่ใน `withLock(fn => transition($soId, ['approved','partial'], ...))`. ลำดับ: ตรวจคลังอยู่ในสาขา → ตรวจไม่เกินค้างส่ง → **รวม qty ต่อ materials_id แล้วเทียบ `available` ทุก SKU** → ถ้าไม่พอ throw `'"<ชื่อ>" ในคลังนี้ส่งได้ <n> <หน่วย>'` ก่อนเขียนใดๆ → nextNo DO → insert หัว → issue ต่อบรรทัด + insert delivery_items (detail JSON) → เพิ่ม delivered_qty → สถานะ partial/delivered. คืน delivery_no
  - `voidDelivery(int $deliveryId, string $note): void` — ต้องมี note; DO ต้อง `active`; SO ต้องไม่ `closed`; ภายใต้ withLock + transaction: `restore` ทุกบรรทัด (note `'ยกเลิกใบส่งของ ' . delivery_no`), ลด delivered_qty, DO → `void` + voided_by/at, สถานะ SO ใหม่: ไม่มี delivered เลย → `approved`, ไม่ครบ → `partial`, ครบ → `delivered`

- [ ] **Step 1: tests**
  - `test_deliver_partial_then_full` — SO 10 ชิ้น, lot 20; ส่ง 4 → `partial`, DO-…-0001, stock 16; ส่ง 6 → `delivered`, stock 10
  - `test_deliver_rejects_over_remaining`
  - `test_same_sku_two_lines_checked_together` — 2 บรรทัด SKU เดียวกัน 3+3, available 5 → throw; ไม่มีอะไรเปลี่ยน
  - `test_failed_delivery_writes_nothing` — บรรทัดแรกพอ บรรทัดสองไม่พอ → count db_stocks amt, db_stock_movement, sales_order_deliveries, delivered_qty คงเดิม
  - `test_warehouse_must_belong_to_branch`
  - `test_void_restores_stock_and_status` — ส่งครบแล้ว void DO เดียว → stock กลับ, SO → `approved`; กรณีมี 2 DO void ตัวหลัง → `partial`
  - `test_void_rejected_when_closed` และ `test_void_twice_rejected`
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** implement
- [ ] **Step 4:** รัน → PASS
- [ ] **Step 5:** Commit (ข้าม)

### Task 5: ข้อมูลรายงาน + Export Excel

**Files:**
- Modify: `app/Services/SalesOrderService.php`
- Create: `app/Exports/SalesOrderReportExport.php`
- Test: `tests/Feature/SalesOrder/ReportTest.php`

**Interfaces:**
- Produces: `SalesOrderService::report(array $filters): array` — filters: `date_from, date_to` (order_date), `status` (ว่าง = ทุกสถานะที่นับ), `customer` (like). คืน:
  - `cards`: `count, pending_count, sales, delivered_value, outstanding_value`
  - `by_customer`: [customer_name, count, sales, delivered_value, outstanding_value]
  - `by_sku`: [sku_code, name, unit_name, qty, delivered_qty, outstanding_qty, sales]
  - `outstanding`: ใบ approved/partial [so_no, order_date, delivery_date, customer_name, total, outstanding_value]
  - นิยามตาม spec ส่วน "รายงาน": นับ approved/partial/delivered/closed; factor = subtotal > 0 ? total/subtotal : 0; มูลค่าบรรทัด = qty×unit_price×factor; ใบ closed: sales = delivered_value, outstanding = 0; delivered_qty นับจาก `sales_order_items.delivered_qty` (หลังหัก void แล้วโดยธรรมชาติ)
- Produces: `SalesOrderReportExport implements FromArray/WithMultipleSheets` (ดูแบบใน `app/Exports/OrderExport.php`) — 3 ชีต: ตามลูกค้า, ตาม SKU, ใบค้างส่ง; รับ `$filters` ใน constructor เรียก `report()`

- [ ] **Step 1: tests**
  - `test_cards_prorate_discount_and_vat` — SO: 2 บรรทัด 100×5 และ 50×10 (subtotal 1000), discount 100, vat exclude 7 → total 963; ส่งบรรทัดแรกครบ → delivered_value 481.50, outstanding 481.50, sales 963
  - `test_closed_counts_only_delivered` — ใบ closed ส่ง 4/10 → sales = delivered_value, outstanding 0
  - `test_draft_pending_cancelled_excluded` — pending_count = 1, ไม่รวมใน sales
  - `test_zero_subtotal_no_division_error` — ใบราคา 0 → ไม่ error, มูลค่า 0
  - `test_export_has_three_sheets` — `Excel::fake()` หรือเรียก `sheets()` แล้ว count = 3
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** implement
- [ ] **Step 4:** รัน → PASS
- [ ] **Step 5:** Commit (ข้าม)

### Task 6: Controller, routes, permissions, เมนู, หน้า index/form/show

**Files:**
- Create: `app/Http/Controllers/Backend/SalesOrderController.php`
- Create: `resources/views/backend/sales_order/{_style,index,form,show}.blade.php` (ลอกจาก `backend/purchase_order/*` แล้วปรับ)
- Modify: `routes/web-backend.php` (บล็อก `// BEGIN ใบสั่งขาย (SO)` ต่อจาก `// END ใบสั่งซื้อ (PO)` บรรทัด ~217)
- Modify: `config/admin_permissions.php` (กลุ่ม `sales_order` ต่อจากกลุ่ม `purchase`)
- Modify: `resources/views/backend/navbar/navbar.blade.php` + `navbar_mobile.blade.php` (ต่อจากบล็อก PO บรรทัด ~195-231)
- Test: `tests/Feature/SalesOrder/RoutesPermissionTest.php`

**Interfaces:**
- Consumes: `SalesOrderService` ทั้งหมด (Task 3-5)
- Produces: route names (prefix เหมือน PO):
  `sales_orders` (index), `sales_orders_create`, `sales_orders_store`, `sales_orders_report`, `sales_orders_report_excel`, `sales_orders_sku` (JSON `{last_price, on_hand, unit_name}`), `sales_orders_show`, `sales_orders_edit`, `sales_orders_update`, `sales_orders_submit`, `sales_orders_approve`, `sales_orders_reject`, `sales_orders_cancel`, `sales_orders_close`, `sales_orders_deliver`, `sales_orders_void_delivery` (`sales_orders/delivery/{id}/void`), `sales_orders_pdf`, `sales_orders_delivery_pdf` (`sales_orders/delivery/{id}/pdf`)
- Permission mapping:
  - `so.view`: sales_orders, sales_orders_show, sales_orders_pdf, sales_orders_delivery_pdf
  - `so.create`: sales_orders, sales_orders_show, sales_orders_create, sales_orders_store, sales_orders_edit, sales_orders_update, sales_orders_submit, sales_orders_cancel, sales_orders_sku
  - `so.approve`: sales_orders, sales_orders_show, sales_orders_approve, sales_orders_reject, sales_orders_cancel, sales_orders_close
  - `so.deliver`: sales_orders, sales_orders_show, sales_orders_deliver, sales_orders_delivery_pdf
  - `so.void`: sales_orders, sales_orders_show, sales_orders_void_delivery
  - `so.report`: sales_orders_report, sales_orders_report_excel
- เมนู: "ใบสั่งขาย (SO)", "สร้างใบสั่งขาย", "รายงานการขายส่ง" ด้วย `@adminCanRoute`
- หน้า show: ปุ่มตาม `$can` (แบบ PO controller 139-179) + ฟอร์มส่งของ (เลือกสาขา→คลัง กรองตาม branch, แสดง available ต่อบรรทัดของคลังที่เลือกผ่าน `sales_orders_sku?warehouse_id=`), ตารางประวัติ DO (void ขีดฆ่า + หมายเหตุ), ปุ่มยกเลิก DO พร้อมช่องหมายเหตุ
- ฟอร์ม: autocomplete ลูกค้าจาก `customers()`; ช่องหน่วยแสดงอย่างเดียว (readonly) มาจาก SKU; แสดงยอดคงเหลือรวมของ SKU

- [ ] **Step 1: tests**
  - `test_all_so_routes_registered` — ทุกชื่อใน Produces มีใน `Route::has`
  - `test_every_so_route_is_in_permissions` — ทุก route ที่ขึ้นต้น `sales_orders` อยู่ใน `config('admin_permissions')` อย่างน้อย 1 item
  - `test_store_then_show_renders` — actingAdmin super, POST `sales_orders_store` → redirect show; GET show → 200 และเห็น so_no (ถ้า layout `app_new` ต้องพึ่งตารางเก่าที่ไม่มีบน sqlite ให้ลดเป็นทดสอบ controller คืน view name + data แทน และจดไว้)
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** implement
- [ ] **Step 4:** รัน → PASS; `php artisan route:list --name=sales_orders` แสดงครบ 18 route; `php artisan view:cache` ไม่ error แล้ว `php artisan view:clear`
- [ ] **Step 5:** Commit (ข้าม)

### Task 7: PDF ใบสั่งขาย / ใบส่งของ + หน้ารายงาน

**Files:**
- Create: `resources/views/backend/sales_order/{pdf,delivery_pdf,report}.blade.php`
- Modify: `app/Http/Controllers/Backend/SalesOrderController.php` (pdf, deliveryPdf, report, reportExcel)
- Test: `tests/Feature/SalesOrder/PdfReportTest.php`

**Interfaces:**
- Consumes: `SalesOrderService::report()`, `SalesOrderReportExport`, `PurchaseOrderService::company()` และฟังก์ชันบาทตัวอักษร
- pdf: แบบ `purchase_order/pdf.blade.php` หัวเรื่อง "ใบสั่งขาย / SALES ORDER", ข้อมูลลูกค้าแทนผู้ขาย
- delivery_pdf: หัวเรื่อง "ใบส่งของ / DELIVERY ORDER", เลข DO, อ้างอิง SO, ที่อยู่ส่ง, รายการ (SKU, ชื่อ, lot, วันหมดอายุ, จำนวน, หน่วย) **ไม่มีราคา**, ช่องเซ็น ผู้ส่งของ / ผู้รับของ / วันที่; DO ที่ void แสดงตรา "ยกเลิก"
- report: ตัวกรอง + การ์ด 4 ใบ + 3 ตาราง แบบ `purchase_order/report.blade.php` + ปุ่ม "Export Excel" ส่งตัวกรองเดิม; ไฟล์ชื่อ `sales-order-report-YYYYMMDD.xlsx`

- [ ] **Step 1: tests**
  - `test_delivery_pdf_has_no_prices` — render view `backend.sales_order.delivery_pdf` ด้วยข้อมูลทดสอบ → ไม่มีข้อความ unit_price ที่ใส่ไว้ (เช่น "123.45") และมี lot_number
  - `test_report_excel_downloads` — `Excel::fake()`, GET `sales_orders_report_excel` → `Excel::assertDownloaded(...)`
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** implement
- [ ] **Step 4:** รัน → PASS
- [ ] **Step 5:** Commit (ข้าม)

### Task 8: สรุปสต็อกนับการส่งของ SO เป็น "ขายออก"

**Files:**
- Modify: `app/Http/Controllers/Backend/StockSummaryController.php:34-40`
- Test: `tests/Feature/SalesOrder/StockSummarySoldTest.php`

- [ ] **Step 1: test** `test_sold_includes_sales_orders_net_of_void` — movement: db_orders out 5, sales_orders out 4, sales_orders in 1 (void) → sold ของ SKU = 8. (แยก query `$sold` ออกเป็นเมธอด `protected static function soldQty(array $ids, string $from, string $to): array` เพื่อทดสอบได้)
- [ ] **Step 2:** รัน → FAIL
- [ ] **Step 3:** เปลี่ยน `->where('ref_table', 'db_orders')` เป็น `->whereIn('ref_table', ['db_orders', 'sales_orders'])` ในเมธอดใหม่
- [ ] **Step 4:** รัน → PASS; รันทั้งชุด `php vendor/bin/phpunit` → PASS
- [ ] **Step 5:** Commit (ข้าม)

### Task 9: ส่งมอบ (ไม่เขียนฐานจริง)

- [ ] **Step 1:** รันทั้งชุด `php vendor/bin/phpunit` → PASS ทั้งหมด
- [ ] **Step 2:** `php artisan migrate --pretend --path=database/migrations/2026_12_10_000001_create_sales_orders.php` — แสดง SQL เท่านั้น (pretend ไม่เขียน) เพื่อให้ผู้ใช้ตรวจ
- [ ] **Step 3:** สรุปให้ผู้ใช้: คำสั่งที่ต้องรันเอง (`php artisan migrate`), ให้เช็ค `SHOW TABLE STATUS WHERE Name IN ('db_stocks','db_stock_movement')` เพื่อยืนยัน engine, และต้องให้สิทธิ์ `so.*` กับบทบาทแอดมินในหน้าจัดการสิทธิ์
