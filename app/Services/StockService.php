<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * ระบบสต็อกสินค้า
 *
 * โครงสร้าง:
 *   สินค้าขาย (products) ──< product_materals >── SKU (matreials) ──< db_stocks (lot / คลัง)
 *   เช่น  XL9 แบบลัง  = MDK001 กาแฟภีม 39in1 × 20 ห่อ
 *
 * - สต็อกนับที่ SKU ไม่ใช่ที่สินค้าขาย (SKU เดียวใช้ได้หลายสินค้า เช่น ขายแบบห่อ และแบบลัง)
 * - ตัดสต็อกเฉพาะสินค้าที่เปิด "ตัดสต็อกอัตโนมัติ" (products.stock_auto_deduct)
 * - ยอดจอง (reserved): บิลที่ชำระแล้วแต่ยังไม่ส่ง (RESERVE_STATUSES) + SO ที่อนุมัติแล้วส่วนที่ยังไม่ส่ง
 *   คำนวณสดจากเอกสาร ไม่เก็บเป็นตัวเลขแยก (db_stocks/db_orders เป็น MyISAM rollback ไม่ได้ ยอดที่เก็บแยกจะเพี้ยน)
 * - ตัดสต็อกจริงเมื่อส่งของ: บิล = กรอกเลขขนส่ง (shipOrder), SO = ออกใบส่งของ / คืนเมื่อบิลถูกยกเลิก (CANCEL_STATUSES)
 * - ตัดแบบ FIFO ตามวันหมดอายุ lot; สต็อกไม่พอ = ส่งของไม่ได้ (ไม่ให้ยอดคงเหลือติดลบ)
 * - stock.allow_negative (ค่าเริ่มต้น เปิด) = ลูกค้า "สั่ง" เกินสต็อกได้ ไม่ถูกบล็อกที่ตะกร้า/ชำระเงิน (ไม่มีผลกับการส่งของ)
 * - บิลก่อนเปิดใช้ระบบ (id <= stock.order_cutoff_id) จะไม่ถูกตัดย้อนหลัง
 */
class StockService
{
    const RESERVE_STATUSES = [4, 5, 6]; // ชำระแล้ว ยังไม่ส่ง = จอง
    const SHIPPED_STATUS = 7;           // กรอกเลขขนส่งแล้ว = ตัดสต็อกจริง
    const CANCEL_STATUSES = [2, 3, 8];
    const SHORTAGE_LOT = 'NO-LOT';

    protected static $cutoff = null;
    protected static $allowNegative = null;

    /**
     * อนุญาตให้ขายเกินสต็อก (สต็อกติดลบได้) — app_settings: stock.allow_negative
     * ไม่มีค่า / '1' = อนุญาต (ค่าเริ่มต้น), '0' = ห้ามสั่งเกินสต็อก
     */
    public static function allowNegative(): bool
    {
        if (static::$allowNegative === null) {
            $v = DB::table('app_settings')->where('key', 'stock.allow_negative')->value('value');
            static::$allowNegative = $v === null || (string) $v !== '0';
        }
        return static::$allowNegative;
    }

    /** ล้างค่า setting ที่ cache ไว้ใน process (ใช้ใน test หรือหลังเปลี่ยน app_settings) */
    public static function flushSettings(): void
    {
        static::$allowNegative = null;
    }

    /* ------------------------------------------------------------------
     | อ่านข้อมูลสต็อก
     * ------------------------------------------------------------------ */

    /** ยอดคงเหลือรวมทุก lot/คลัง [materials_id => amt] */
    public static function onHand(array $materialIds): array
    {
        if (!$materialIds) {
            return [];
        }
        $rows = DB::table('db_stocks')
            ->whereNull('deleted_at')
            ->whereIn('materials_id_fk', array_unique($materialIds))
            ->groupBy('materials_id_fk')
            ->select('materials_id_fk', DB::raw('SUM(amt) as amt'))
            ->pluck('amt', 'materials_id_fk')
            ->all();

        $out = [];
        foreach ($materialIds as $id) {
            $out[$id] = (int) ($rows[$id] ?? 0);
        }
        return $out;
    }

    /**
     * ยอดสั่ง (จองไว้) ที่ยังไม่ได้ส่งของ [materials_id => ['order' => บิลหน้าบ้าน, 'so' => ใบสั่งขาย, 'total' => รวม]]
     */
    public static function reserved(array $materialIds): array
    {
        if (!$materialIds) {
            return [];
        }

        $codes = DB::table('db_orders as o')
            ->leftJoin('stock_order_deductions as d', 'd.order_id', '=', 'o.id')
            ->where('o.id', '>', static::cutoffOrderId())
            ->whereIn('o.order_status_id_fk', self::RESERVE_STATUSES)
            ->where(function ($q) {
                $q->whereNull('d.id')->orWhere('d.status', '!=', 'deducted');
            })
            ->pluck('o.code_order')->all();
        $order = static::orderNeed($codes);

        $so = [];
        $items = DB::table('sales_order_items as i')
            ->join('sales_orders as s', 's.id', '=', 'i.sales_order_id')
            ->whereIn('s.status', ['approved', 'partial'])
            ->whereColumn('i.delivered_qty', '<', 'i.qty')
            ->get(['i.*']);
        foreach ($items as $item) {
            $left = (int) $item->qty - (int) $item->delivered_qty;
            foreach (SalesOrderService::itemParts($item) as $part) {
                $mid = $part['materials_id'];
                $so[$mid] = ($so[$mid] ?? 0) + $left * $part['per'];
            }
        }

        $out = [];
        foreach ($materialIds as $id) {
            $o = $order[$id] ?? 0;
            $s = $so[$id] ?? 0;
            $out[$id] = ['order' => $o, 'so' => $s, 'total' => $o + $s];
        }
        return $out;
    }

    /** ยอดที่ยังขายได้ = คงเหลือ - จองไว้ [materials_id => amt] (ติดลบได้ถ้ารับออเดอร์เกินสต็อก) */
    public static function sellable(array $materialIds): array
    {
        $out = static::onHand($materialIds);
        foreach (static::reserved($materialIds) as $id => $r) {
            $out[$id] -= $r['total'];
        }
        return $out;
    }

    /** SKU ที่บิลหน้าบ้านต้องใช้รวมกัน (เฉพาะสินค้าที่เปิดตัดสต็อก) [materials_id => amt] */
    protected static function orderNeed(array $codeOrders): array
    {
        $lines = [];
        foreach (array_chunk($codeOrders, 1000) as $chunk) {
            $rows = DB::table('db_order_products_list')
                ->whereIn('code_order', $chunk)
                ->whereNull('deleted_at')
                ->groupBy('product_id_fk')
                ->select('product_id_fk', DB::raw('SUM(amt) as amt'))
                ->pluck('amt', 'product_id_fk');
            foreach ($rows as $pid => $amt) {
                $lines[$pid] = ($lines[$pid] ?? 0) + (int) $amt;
            }
        }

        $need = [];
        foreach (static::components(array_keys($lines)) as $pid => $parts) {
            foreach ($parts as $mid => $qty) {
                $need[$mid] = ($need[$mid] ?? 0) + $qty * $lines[$pid];
            }
        }
        return array_filter($need, function ($amt) {
            return $amt > 0;
        });
    }

    /** ส่วนประกอบของสินค้า [product_id => [materials_id => qty ต่อชุด]] */
    public static function components(array $productIds, bool $onlyAutoDeduct = true): array
    {
        if (!$productIds) {
            return [];
        }
        $q = DB::table('product_materals as pm')
            ->join('products as p', 'p.id', '=', 'pm.product_id')
            ->whereIn('pm.product_id', array_unique($productIds))
            ->whereNull('pm.deleted_at')
            ->where('pm.matreials_count', '>', 0)
            ->select('pm.product_id', 'pm.matreials_id', 'pm.matreials_count');
        if ($onlyAutoDeduct) {
            $q->where('p.stock_auto_deduct', 1);
        }

        $out = [];
        foreach ($q->get() as $r) {
            $out[$r->product_id][$r->matreials_id] = ($out[$r->product_id][$r->matreials_id] ?? 0) + (int) $r->matreials_count;
        }
        return $out;
    }

    /**
     * จำนวนชุดที่ขายได้ของสินค้าที่เปิดตัดสต็อก [product_id => int]
     * (สินค้าที่ไม่ได้เปิดตัดสต็อกจะไม่อยู่ในผลลัพธ์ = ไม่จำกัด)
     */
    public static function availableSets(array $productIds): array
    {
        $components = static::components($productIds);
        $materialIds = [];
        foreach ($components as $items) {
            $materialIds = array_merge($materialIds, array_keys($items));
        }
        $stock = static::sellable($materialIds);

        $out = [];
        foreach ($components as $pid => $items) {
            $sets = PHP_INT_MAX;
            foreach ($items as $mid => $qty) {
                $sets = min($sets, intdiv(max(0, $stock[$mid] ?? 0), $qty));
            }
            $out[$pid] = $sets === PHP_INT_MAX ? 0 : $sets;
        }
        return $out;
    }

    /**
     * ตรวจตะกร้า [product_id => qty] ว่าสต็อกพอหรือไม่ (รวม SKU ที่ใช้ร่วมกันหลายสินค้า)
     * คืนข้อความ error หรือ null ถ้าผ่าน
     */
    public static function validateItems(array $items): ?string
    {
        if (static::allowNegative()) {
            return null; // สั่งเกินสต็อกได้ (จะส่งของได้เมื่อรับสินค้าเข้าพอแล้ว)
        }
        $items = array_filter($items, function ($qty) {
            return (int) $qty > 0;
        });
        if (!$items) {
            return null;
        }

        $components = static::components(array_keys($items));
        if (!$components) {
            return null;
        }

        $need = [];
        foreach ($components as $pid => $parts) {
            foreach ($parts as $mid => $qty) {
                $need[$mid] = ($need[$mid] ?? 0) + $qty * (int) $items[$pid];
            }
        }
        $stock = static::sellable(array_keys($need));

        foreach ($components as $pid => $parts) {
            foreach ($parts as $mid => $qty) {
                if ($need[$mid] > $stock[$mid]) {
                    $name = DB::table('products_details')->where('product_id_fk', $pid)->where('lang_id', 1)->value('product_name') ?: ('#' . $pid);
                    $canBuy = static::availableSets([$pid])[$pid] ?? 0;
                    return $canBuy > 0
                        ? 'สินค้า "' . $name . '" มีสต็อกไม่เพียงพอ (สั่งได้สูงสุด ' . number_format($canBuy) . ' ชิ้น)'
                        : 'สินค้า "' . $name . '" หมดชั่วคราว';
                }
            }
        }
        return null;
    }

    /** ข้อมูลสต็อกของสินค้า (ใช้ในหน้าแก้ไขสินค้า) */
    public static function productSummary(int $productId): array
    {
        $rows = DB::table('product_materals as pm')
            ->join('matreials as m', 'm.id', '=', 'pm.matreials_id')
            ->where('pm.product_id', $productId)
            ->whereNull('pm.deleted_at')
            ->orderBy('pm.id')
            ->get(['m.id', 'm.sku_code', 'm.materials_name', 'm.barcode', 'm.unit_name', 'm.alert_qty', 'pm.matreials_count']);

        $stock = static::onHand($rows->pluck('id')->all());
        $sellable = static::sellable($rows->pluck('id')->all());

        $items = $rows->map(function ($r) use ($stock, $sellable) {
            $onHand = $stock[$r->id] ?? 0;
            return [
                'materials_id' => $r->id,
                'sku_code' => $r->sku_code,
                'name' => $r->materials_name,
                'barcode' => $r->barcode,
                'unit_name' => $r->unit_name,
                'qty' => (int) $r->matreials_count,
                'alert_qty' => (int) $r->alert_qty,
                'on_hand' => $onHand,
                'sellable' => $sellable[$r->id],
                'state' => static::state($sellable[$r->id], (int) $r->alert_qty),
            ];
        })->all();

        return [
            'auto_deduct' => (bool) DB::table('products')->where('id', $productId)->value('stock_auto_deduct'),
            'items' => $items,
        ];
    }

    /** ok | low | out — $qty = ยอดคงเหลือหักยอดจอง (sellable) เพื่อให้เตือนก่อนของขาด */
    public static function state(int $qty, int $alertQty): string
    {
        if ($qty <= 0) {
            return 'out';
        }
        return $qty <= $alertQty ? 'low' : 'ok';
    }

    /* ------------------------------------------------------------------
     | บันทึกส่วนประกอบสินค้า
     * ------------------------------------------------------------------ */

    /**
     * รายการวัตถุดิบ/SKU สำหรับ dropdown (ฟอร์มสินค้า / PO) พร้อมยอดคงเหลือ
     * $includeIds: id ที่ต้องแสดงแม้ปิดใช้งานแล้ว (เช่น ที่สินค้านี้ใช้อยู่)
     */
    public static function materialOptions(array $includeIds = []): array
    {
        $rows = DB::table('matreials')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($includeIds) {
                $q->where('status', 1)->orWhereIn('id', $includeIds ?: [0]);
            })
            ->orderByRaw('sku_code IS NULL, sku_code')
            ->orderBy('materials_name')
            ->get(['id', 'sku_code', 'materials_name', 'barcode', 'unit_name', 'alert_qty', 'status']);
        $stock = static::onHand($rows->pluck('id')->all());
        $sellable = static::sellable($rows->pluck('id')->all());

        return $rows->map(function ($m) use ($stock, $sellable) {
            $onHand = $stock[$m->id] ?? 0;
            return [
                'id' => (int) $m->id,
                'sku_code' => $m->sku_code,
                'name' => $m->materials_name,
                'barcode' => $m->barcode,
                'unit_name' => $m->unit_name,
                'alert_qty' => (int) $m->alert_qty,
                'on_hand' => $onHand,
                'sellable' => $sellable[$m->id],
                'state' => static::state($sellable[$m->id], (int) $m->alert_qty),
                'active' => (int) $m->status === 1,
                'label' => ($m->sku_code ? $m->sku_code . ' - ' : '') . $m->materials_name,
            ];
        })->all();
    }

    /**
     * $rows: [['materials_id' => int, 'qty' => int], ...]  (เลือกจากหน้า วัตถุดิบ / SKU)
     * - แถวที่ถูกเอาออกจะ soft delete (deleted_at) ใน product_materals
     */
    public static function saveProductComponents(int $productId, array $rows, bool $autoDeduct): void
    {
        DB::transaction(function () use ($productId, $rows, $autoDeduct) {
            $validIds = DB::table('matreials')->whereNull('deleted_at')
                ->whereIn('id', array_map('intval', array_column($rows, 'materials_id')) ?: [0])
                ->pluck('id')->map(function ($id) { return (int) $id; })->all();

            $wanted = []; // materials_id => qty
            foreach ($rows as $row) {
                $mid = (int) ($row['materials_id'] ?? 0);
                $qty = (int) ($row['qty'] ?? 0);
                if ($qty <= 0 || !in_array($mid, $validIds, true)) {
                    continue;
                }
                $wanted[$mid] = ($wanted[$mid] ?? 0) + $qty;
            }

            $existing = DB::table('product_materals')->where('product_id', $productId)->whereNull('deleted_at')->get();
            foreach ($existing as $e) {
                if (!isset($wanted[$e->matreials_id])) {
                    DB::table('product_materals')->where('id', $e->id)->update(['deleted_at' => now(), 'updated_at' => now()]);
                } else {
                    DB::table('product_materals')->where('id', $e->id)->update(['matreials_count' => $wanted[$e->matreials_id], 'updated_at' => now()]);
                    unset($wanted[$e->matreials_id]);
                }
            }
            foreach ($wanted as $mid => $qty) {
                DB::table('product_materals')->insert([
                    'product_id' => $productId,
                    'matreials_id' => $mid,
                    'matreials_count' => $qty,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('products')->where('id', $productId)->update(['stock_auto_deduct' => $autoDeduct ? 1 : 0]);
        });
    }

    /**
     * รับสินค้าเข้าสต็อก (รวม lot เดิมถ้า SKU/คลัง/lot/วันหมดอายุตรงกัน) + บันทึก movement
     * $ref: ['table' => ..., 'id' => ..., 'doc_no' => ..., 'doc_date' => ..., 'note' => ...]
     * คืน db_stocks.id
     */
    public static function receive(int $materialId, int $branchId, int $warehouseId, string $lotNumber, ?string $lotExpiredDate, int $amt, array $ref): int
    {
        $lot = DB::table('db_stocks')
            ->where('materials_id_fk', $materialId)
            ->where('branch_id_fk', $branchId)
            ->where('warehouse_id_fk', $warehouseId)
            ->where('lot_number', $lotNumber)
            ->when($lotExpiredDate, function ($q) use ($lotExpiredDate) {
                $q->where('lot_expired_date', $lotExpiredDate);
            }, function ($q) {
                $q->whereNull('lot_expired_date');
            })
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        $admin = auth('admin')->user();
        if ($lot) {
            DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt + ' . $amt), 'updated_at' => now()]);
            $stockId = $lot->id;
        } else {
            $stockId = DB::table('db_stocks')->insertGetId([
                'business_location_id_fk' => 1,
                'branch_id_fk' => $branchId,
                'warehouse_id_fk' => $warehouseId,
                'materials_id_fk' => $materialId,
                'lot_number' => $lotNumber,
                'lot_expired_date' => $lotExpiredDate,
                'amt' => $amt,
                'date_in_stock' => now()->toDateString(),
                's_maker' => $admin ? $admin->id : 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('db_stock_movement')->insert([
            'stock_id_fk' => $stockId,
            'ref_table' => $ref['table'] ?? null,
            'ref_table_id' => $ref['id'] ?? null,
            'ref_doc' => $ref['ref_doc'] ?? $ref['doc_no'] ?? null,
            'doc_no' => $ref['doc_no'] ?? null,
            'doc_date' => $ref['doc_date'] ?? now(),
            'business_location_id_fk' => 1,
            'branch_id_fk' => $branchId,
            'materials_id_fk' => $materialId,
            'lot_number' => $lotNumber,
            'lot_expired_date' => $lotExpiredDate,
            'amt' => $amt,
            'in_out' => 1,
            'warehouse_id_fk' => $warehouseId,
            'status' => 1,
            'note' => $ref['note'] ?? null,
            'action_user' => $admin ? $admin->id : 0,
            'action_date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) $stockId;
    }

    /* ------------------------------------------------------------------
     | ล็อกการเขียนสต็อก + เบิกจ่าย/คืนตามเอกสาร (ใบขายส่ง SO)
     * ------------------------------------------------------------------ */

    /** ความลึกของ withLock ที่ซ้อนกันอยู่ใน request นี้ (ล็อกจริงเฉพาะชั้นนอกสุด) */
    protected static $lockDepth = 0;

    /** ชื่อ lock แยกตามฐานข้อมูล (GET_LOCK เป็น server-global) ไม่เกิน 64 ตัวอักษร */
    public static function lockName(): string
    {
        $name = 'stock_write:' . DB::getDatabaseName();
        return strlen($name) > 64 ? 'stock_write:' . md5($name) : $name;
    }

    /**
     * รันงานเขียนสต็อกภายใต้ named lock ของ MySQL (GET_LOCK 'stock_write') คืนค่าของ $fn
     * re-entrant: เรียกซ้อนกันได้ใน request เดียว; driver อื่น (sqlite ในเทสต์) เรียก $fn ตรงๆ
     */
    public static function withLock(callable $fn, int $timeout = 10)
    {
        if (DB::getDriverName() !== 'mysql') {
            return $fn();
        }

        $lockName = static::lockName();
        if (static::$lockDepth === 0) {
            $row = DB::selectOne('SELECT GET_LOCK(?, ?) AS got', [$lockName, $timeout]);
            if (!$row || (int) $row->got !== 1) {
                throw new \RuntimeException('ระบบกำลังตัดสต็อกรายการอื่นอยู่ กรุณาลองใหม่อีกครั้ง');
            }
        }

        static::$lockDepth++;
        try {
            return $fn();
        } finally {
            static::$lockDepth--;
            if (static::$lockDepth === 0) {
                DB::select('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
    }

    /** lot ที่ส่งของได้: คลังนี้, amt > 0, ไม่ถูกลบ, ไม่ใช่ NO-LOT, ยังไม่หมดอายุ ณ $onDate */
    protected static function issuableLots(int $materialId, int $warehouseId, string $onDate)
    {
        return DB::table('db_stocks')
            ->where('materials_id_fk', $materialId)
            ->where('warehouse_id_fk', $warehouseId)
            ->where('amt', '>', 0)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('lot_number')->orWhere('lot_number', '<>', self::SHORTAGE_LOT);
            })
            ->where(function ($q) use ($onDate) {
                $q->whereNull('lot_expired_date')->orWhere('lot_expired_date', '>=', $onDate);
            });
    }

    /** ยอดที่ส่งได้ของ SKU ในคลัง ณ วันที่ $onDate (Y-m-d) */
    public static function available(int $materialId, int $warehouseId, string $onDate): int
    {
        return (int) static::issuableLots($materialId, $warehouseId, $onDate)->sum('amt');
    }

    /**
     * ตัดสต็อกแบบ FIFO ตามวันหมดอายุ (lot ไม่มีวันหมดอายุท้ายสุด แล้วตาม id) เฉพาะ lot ที่นับใน available()
     * ไม่พอ: $allowNegative = false → throw RuntimeException โดยไม่แตะสต็อก (ผู้เรียกควรเช็ค available() ก่อน)
     *        $allowNegative = true  → ส่วนที่ขาดตัดจาก lot NO-LOT ของคลังนี้ (ติดลบ) และอยู่ใน detail ด้วย คืนได้ด้วย restore()
     * $ref: table, id, doc_no, ref_doc, doc_date, note
     * $branchId ไม่ใช้กรอง lot (ยอดที่ส่งได้นับตามคลังเท่านั้น ให้ตรงกับ available())
     * คืน [['stock_id' => int, 'lot_number' => ?string, 'lot_expired_date' => ?string, 'amt' => int], ...]
     */
    public static function issue(int $materialId, int $branchId, int $warehouseId, int $amt, string $onDate, array $ref, bool $allowNegative = false): array
    {
        if ($amt <= 0) {
            return [];
        }

        $lots = static::issuableLots($materialId, $warehouseId, $onDate)
            ->orderByRaw('lot_expired_date IS NULL, lot_expired_date ASC')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $have = (int) $lots->sum('amt');
        if ($have < $amt && !$allowNegative) {
            throw new \RuntimeException('สต็อกไม่พอส่งของ (ต้องการ ' . $amt . ' มีที่ส่งได้ ' . $have . ')');
        }

        $note = $ref['note'] ?? 'ส่งของ';
        $detail = [];
        $left = $amt;
        foreach ($lots as $lot) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, (int) $lot->amt);
            DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt - ' . $take), 'updated_at' => now()]);
            static::movement($lot, $take, 2, $ref, $note);
            $detail[] = [
                'stock_id' => (int) $lot->id,
                'lot_number' => $lot->lot_number,
                'lot_expired_date' => $lot->lot_expired_date,
                'amt' => $take,
            ];
            $left -= $take;
        }

        if ($left > 0) {
            $lot = static::shortageLot($materialId, $warehouseId, $branchId);
            DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt - ' . $left), 'updated_at' => now()]);
            static::movement($lot, $left, 2, $ref, $note . ' (สต็อกไม่พอ ติดลบ)');
            $detail[] = [
                'stock_id' => (int) $lot->id,
                'lot_number' => $lot->lot_number,
                'lot_expired_date' => null,
                'amt' => $left,
            ];
        }
        return $detail;
    }

    /**
     * คืนสต็อกตาม detail ที่ได้จาก issue() เข้า lot เดิม; ถ้า lot เดิมหาย/ถูก soft delete
     * จะรับเข้าใหม่ (receive) ด้วยเลข lot/วันหมดอายุเดิม ในคลัง $ref['branch_id'] / $ref['warehouse_id']
     * $ref: table, id, doc_no, ref_doc, doc_date, note, branch_id, warehouse_id
     *       (+ materials_id — ใช้เมื่อแถว lot เดิมถูกลบถาวร)
     */
    public static function restore(array $detail, array $ref): void
    {
        $note = $ref['note'] ?? 'คืนสต็อก';
        foreach ($detail as $d) {
            $amt = (int) ($d['amt'] ?? 0);
            if ($amt <= 0) {
                continue;
            }
            $orig = DB::table('db_stocks')->where('id', $d['stock_id'] ?? 0)->lockForUpdate()->first();

            if ($orig && $orig->deleted_at === null) {
                DB::table('db_stocks')->where('id', $orig->id)->update(['amt' => DB::raw('amt + ' . $amt), 'updated_at' => now()]);
                static::movement($orig, $amt, 1, $ref, $note);
                continue;
            }

            $materialId = (int) ($orig->materials_id_fk ?? $d['materials_id'] ?? $ref['materials_id'] ?? 0);
            if ($materialId <= 0) {
                throw new \RuntimeException('คืนสต็อกไม่ได้: ไม่พบ lot เดิม (stock_id ' . ($d['stock_id'] ?? '-') . ')');
            }
            static::receive(
                $materialId,
                (int) ($ref['branch_id'] ?? $orig->branch_id_fk ?? 0),
                (int) ($ref['warehouse_id'] ?? $orig->warehouse_id_fk ?? 0),
                (string) ($d['lot_number'] ?? $orig->lot_number ?? ''),
                $d['lot_expired_date'] ?? ($orig->lot_expired_date ?? null),
                $amt,
                ['note' => $note] + $ref
            );
        }
    }

    /* ------------------------------------------------------------------
     | ส่งของตามบิลหน้าบ้าน + ตัด / คืนสต็อกตามสถานะบิล
     * ------------------------------------------------------------------ */

    public static function cutoffOrderId(): int
    {
        if (static::$cutoff === null) {
            static::$cutoff = (int) DB::table('app_settings')->where('key', 'stock.order_cutoff_id')->value('value');
        }
        return static::$cutoff;
    }

    /**
     * ส่งของตามบิลหน้าบ้าน: ตัดสต็อกจริง แล้วบันทึกเลขขนส่ง ($tracking: tracking_no, tracking_type) + สถานะส่งแล้ว
     * สต็อกไม่พอ / บิลยังไม่ชำระหรือยกเลิกแล้ว → throw RuntimeException โดยไม่บันทึกอะไร
     * บิลที่ส่งแล้ว = แก้เลขขนส่งอย่างเดียว; บิลก่อนเปิดใช้ระบบสต็อก = ไม่ตัดสต็อก
     */
    public static function shipOrder(string $codeOrder, array $tracking): void
    {
        static::withLock(function () use ($codeOrder, $tracking) {
            DB::transaction(function () use ($codeOrder, $tracking) {
                $order = DB::table('db_orders')->where('code_order', $codeOrder)->lockForUpdate()->first(['id', 'code_order', 'order_status_id_fk']);
                if (!$order) {
                    throw new \RuntimeException('ไม่พบคำสั่งซื้อ ' . $codeOrder);
                }
                $status = (int) $order->order_status_id_fk;
                if ($status !== self::SHIPPED_STATUS) {
                    if (!in_array($status, self::RESERVE_STATUSES, true)) {
                        throw new \RuntimeException('คำสั่งซื้อ ' . $codeOrder . ' ยังไม่ชำระเงินหรือถูกยกเลิก ส่งของไม่ได้');
                    }
                    $rec = DB::table('stock_order_deductions')->where('order_id', $order->id)->lockForUpdate()->first();
                    if ($order->id > static::cutoffOrderId() && !($rec && $rec->status === 'deducted')) {
                        $short = static::shortage(static::orderNeed([$order->code_order]));
                        if ($short) {
                            throw new \RuntimeException('สต็อกไม่พอส่งคำสั่งซื้อ ' . $codeOrder . ': ' . implode(', ', $short));
                        }
                        static::deduct($order, $rec);
                    }
                }
                DB::table('db_orders')->where('id', $order->id)->update($tracking + [
                    'order_status_id_fk' => self::SHIPPED_STATUS,
                    'updated_at' => now(),
                ]);
            });
        });
    }

    /** SKU ที่คงเหลือไม่พอกับ $need [materials_id => amt] คืนรายการข้อความ (ว่าง = พอ) */
    protected static function shortage(array $need): array
    {
        $stock = static::onHand(array_keys($need));
        $out = [];
        foreach ($need as $mid => $amt) {
            if ($stock[$mid] < $amt) {
                $m = DB::table('matreials')->where('id', $mid)->first();
                $out[] = '"' . ($m->materials_name ?? '#' . $mid) . '" ต้องใช้ ' . number_format($amt) . ' เหลือ ' . number_format($stock[$mid]);
            }
        }
        return $out;
    }

    /** เรียกได้ทุกจุดที่สถานะบิลเปลี่ยน — ห้ามทำให้งานหลักล้ม */
    public static function syncOrderSafe($orderId): void
    {
        try {
            static::syncOrder((int) $orderId);
        } catch (\Throwable $e) {
            report($e); // คำสั่ง stock:sync-orders จะตามเก็บให้ภายหลัง
        }
    }

    /**
     * ทำให้สต็อกตรงกับสถานะบิล (idempotent) คืน 'deducted' | 'returned' | 'short' (ส่งแล้วแต่สต็อกไม่พอตัด) | null
     * บิลที่ตัดไปแล้วแต่ยังไม่ส่ง (ตัดตั้งแต่ชำระเงินตามระบบเดิม) จะคืนสต็อกแล้วกลับไปนับเป็นยอดจอง
     */
    public static function syncOrder(int $orderId): ?string
    {
        if ($orderId <= static::cutoffOrderId()) {
            return null;
        }

        // ล็อก stock_write อยู่นอก transaction: ปล่อยล็อกหลัง commit แล้วเท่านั้น
        return static::withLock(function () use ($orderId) {
            return DB::transaction(function () use ($orderId) {
                $order = DB::table('db_orders')->where('id', $orderId)->lockForUpdate()->first(['id', 'code_order', 'order_status_id_fk']);
                if (!$order) {
                    return null;
                }
                $status = (int) $order->order_status_id_fk;
                $rec = DB::table('stock_order_deductions')->where('order_id', $orderId)->lockForUpdate()->first();
                $isDeducted = $rec && $rec->status === 'deducted';

                if ($status === self::SHIPPED_STATUS && !$isDeducted) {
                    if (static::shortage(static::orderNeed([$order->code_order]))) {
                        return 'short';
                    }
                    static::deduct($order, $rec);
                    return 'deducted';
                }
                if ($isDeducted && in_array($status, self::RESERVE_STATUSES, true)) {
                    static::giveBack($order, $rec, 'คืนสต็อกเป็นยอดจอง (ยังไม่ได้ส่งของ)');
                    return 'returned';
                }
                if ($isDeducted && in_array($status, self::CANCEL_STATUSES, true)) {
                    static::giveBack($order, $rec, 'คืนสต็อกจากการยกเลิกคำสั่งซื้อ');
                    return 'returned';
                }
                return null;
            });
        });
    }

    /** $ref ของ movement ที่มาจากบิลหน้าร้าน (db_orders) */
    protected static function orderRef($order): array
    {
        return [
            'table' => 'db_orders',
            'id' => $order->id,
            'doc_no' => $order->code_order,
            'ref_doc' => $order->code_order,
        ];
    }

    /** ผู้เรียกต้องเช็ค shortage() ก่อน */
    protected static function deduct($order, $rec): void
    {
        $need = static::orderNeed([$order->code_order]);

        $detail = [];
        foreach ($need as $mid => $amount) {
            $left = $amount;
            $lots = DB::table('db_stocks')
                ->where('materials_id_fk', $mid)
                ->whereNull('deleted_at')
                ->where('amt', '>', 0)
                ->orderByRaw('lot_expired_date IS NULL, lot_expired_date ASC')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lots as $lot) {
                if ($left <= 0) {
                    break;
                }
                $take = min($left, (int) $lot->amt);
                DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt - ' . $take), 'updated_at' => now()]);
                static::movement($lot, $take, 2, static::orderRef($order), 'ตัดสต็อกอัตโนมัติจากคำสั่งซื้อ');
                $detail[] = ['stock_id' => $lot->id, 'materials_id' => $mid, 'amt' => $take];
                $left -= $take;
            }
        }

        $data = [
            'code_order' => $order->code_order,
            'status' => 'deducted',
            'detail' => json_encode($detail),
            'deducted_at' => now(),
            'updated_at' => now(),
        ];
        if ($rec) {
            DB::table('stock_order_deductions')->where('id', $rec->id)->update($data);
        } else {
            DB::table('stock_order_deductions')->insert($data + ['order_id' => $order->id, 'created_at' => now()]);
        }
    }

    protected static function giveBack($order, $rec, string $note): void
    {
        foreach ((array) json_decode($rec->detail, true) as $d) {
            $lot = DB::table('db_stocks')->where('id', $d['stock_id'])->lockForUpdate()->first();
            if (!$lot) {
                continue;
            }
            DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt + ' . (int) $d['amt']), 'updated_at' => now()]);
            static::movement($lot, (int) $d['amt'], 1, static::orderRef($order), $note);
        }
        DB::table('stock_order_deductions')->where('id', $rec->id)->update([
            'status' => 'returned',
            'returned_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * lot สำหรับยอดที่ตัดเกินสต็อก (ติดลบ) ของ SKU นั้น
     * ไม่ระบุคลัง (ออเดอร์หน้าบ้าน) = NO-LOT ตัวไหนก็ได้ของ SKU / สร้างในคลังแรก
     * ระบุคลัง (ส่งของ SO) = NO-LOT ของคลังนั้น / สร้างในคลังนั้น
     */
    protected static function shortageLot(int $materialId, ?int $warehouseId = null, ?int $branchId = null)
    {
        $lot = DB::table('db_stocks')
            ->where('materials_id_fk', $materialId)
            ->where('lot_number', self::SHORTAGE_LOT)
            ->when($warehouseId, function ($q) use ($warehouseId) {
                $q->where('warehouse_id_fk', $warehouseId);
            })
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();
        if ($lot) {
            return $lot;
        }

        $warehouse = $warehouseId
            ? (object) ['id' => $warehouseId, 'branch_id_fk' => $branchId ?: DB::table('warehouse')->where('id', $warehouseId)->value('branch_id_fk')]
            : DB::table('warehouse')->where('status', 1)->whereNull('deleted_at')->orderBy('id')->first();
        $id = DB::table('db_stocks')->insertGetId([
            'business_location_id_fk' => 1,
            'branch_id_fk' => $warehouse->branch_id_fk ?? 0,
            'warehouse_id_fk' => $warehouse->id ?? 0,
            'materials_id_fk' => $materialId,
            'lot_number' => self::SHORTAGE_LOT,
            'lot_expired_date' => null,
            'amt' => 0,
            'date_in_stock' => now()->toDateString(),
            's_maker' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return DB::table('db_stocks')->where('id', $id)->first();
    }

    /** $ref: table, id, doc_no, ref_doc (ไม่มี = doc_no), doc_date (ไม่มี = now()) */
    protected static function movement($lot, int $amt, int $inOut, array $ref, string $note): void
    {
        $admin = auth('admin')->user();
        DB::table('db_stock_movement')->insert([
            'stock_id_fk' => $lot->id,
            'ref_table' => $ref['table'] ?? null,
            'ref_table_id' => $ref['id'] ?? null,
            'ref_doc' => $ref['ref_doc'] ?? $ref['doc_no'] ?? null,
            'doc_no' => $ref['doc_no'] ?? null,
            'doc_date' => $ref['doc_date'] ?? now(),
            'business_location_id_fk' => $lot->business_location_id_fk ?? 1,
            'branch_id_fk' => $lot->branch_id_fk,
            'materials_id_fk' => $lot->materials_id_fk,
            'lot_number' => $lot->lot_number,
            'lot_expired_date' => $lot->lot_expired_date,
            'amt' => $amt,
            'in_out' => $inOut,
            'product_unit_id_fk' => $lot->product_unit_id_fk,
            'warehouse_id_fk' => $lot->warehouse_id_fk,
            'status' => 1,
            'note' => $note,
            'action_user' => $admin ? $admin->id : 0,
            'action_date' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** ตามเก็บบิลที่ส่งแล้วแต่ยังไม่ได้ตัด / ตัดแล้วแต่ยังไม่ส่งหรือถูกยกเลิก (ใช้กับ scheduler) */
    public static function reconcile(int $limit = 500): array
    {
        $result = ['deducted' => 0, 'returned' => 0, 'short' => 0, 'errors' => 0];

        $pending = DB::table('db_orders as o')
            ->leftJoin('stock_order_deductions as d', 'd.order_id', '=', 'o.id')
            ->where('o.id', '>', static::cutoffOrderId())
            ->where('o.order_status_id_fk', self::SHIPPED_STATUS)
            ->where(function ($q) {
                $q->whereNull('d.id')->orWhere('d.status', '!=', 'deducted');
            })
            ->limit($limit)
            ->pluck('o.id');

        $giveBack = DB::table('stock_order_deductions as d')
            ->join('db_orders as o', 'o.id', '=', 'd.order_id')
            ->where('d.status', 'deducted')
            ->whereIn('o.order_status_id_fk', array_merge(self::CANCEL_STATUSES, self::RESERVE_STATUSES))
            ->limit($limit)
            ->pluck('o.id');

        // คืนก่อนตัด เพื่อให้ยอดคงเหลือถูกต้องตอนเช็คว่าพอตัดหรือไม่
        foreach ($giveBack->merge($pending)->unique() as $id) {
            try {
                $r = static::syncOrder((int) $id);
                if ($r) {
                    $result[$r]++;
                }
            } catch (\Throwable $e) {
                report($e);
                $result['errors']++;
            }
        }
        return $result;
    }
}
