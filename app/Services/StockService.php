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
 * - ตัดเมื่อบิลเข้าสถานะชำระแล้ว (PAID_STATUSES) / คืนเมื่อบิลถูกยกเลิก (CANCEL_STATUSES)
 * - ตัดแบบ FIFO ตามวันหมดอายุ lot; ถ้าไม่พอ ส่วนที่ขาดไปติดลบที่ lot "NO-LOT" (ไม่ทำให้การชำระเงินล้ม)
 * - บิลก่อนเปิดใช้ระบบ (id <= stock.order_cutoff_id) จะไม่ถูกตัดย้อนหลัง
 */
class StockService
{
    const PAID_STATUSES = [4, 5, 6, 7];
    const CANCEL_STATUSES = [2, 3, 8];
    const SHORTAGE_LOT = 'NO-LOT';

    protected static $cutoff = null;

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
        $stock = static::onHand($materialIds);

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
        $stock = static::onHand(array_keys($need));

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

        $items = $rows->map(function ($r) use ($stock) {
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
                'state' => static::state($onHand, (int) $r->alert_qty),
            ];
        })->all();

        return [
            'auto_deduct' => (bool) DB::table('products')->where('id', $productId)->value('stock_auto_deduct'),
            'items' => $items,
        ];
    }

    /** ok | low | out */
    public static function state(int $onHand, int $alertQty): string
    {
        if ($onHand <= 0) {
            return 'out';
        }
        return $onHand <= $alertQty ? 'low' : 'ok';
    }

    /* ------------------------------------------------------------------
     | บันทึกส่วนประกอบสินค้า
     * ------------------------------------------------------------------ */

    /**
     * $rows: [['sku_code','name','barcode','unit_name','qty','alert_qty'], ...]
     * - หา SKU จาก sku_code (ถ้าไม่มีก็สร้างใหม่) แล้วอัปเดตชื่อ/บาร์โค้ด/จุดแจ้งเตือน
     * - แถวที่ถูกเอาออกจะ soft delete (deleted_at) ใน product_materals
     */
    public static function saveProductComponents(int $productId, array $rows, bool $autoDeduct): void
    {
        DB::transaction(function () use ($productId, $rows, $autoDeduct) {
            $wanted = []; // materials_id => qty
            foreach ($rows as $row) {
                $qty = (int) ($row['qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $mid = static::findOrCreateSku($row + ['alert_qty' => 0]);
                if (!$mid) {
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
     * หา SKU จาก sku_code (หรือชื่อ ถ้าไม่มีรหัส) ถ้าไม่มีก็สร้างใหม่ แล้วอัปเดตฟิลด์ที่ส่งมา
     * $row: sku_code, name, barcode?, unit_name?, alert_qty? — คืน materials_id หรือ null
     */
    public static function findOrCreateSku(array $row): ?int
    {
        $code = trim((string) ($row['sku_code'] ?? ''));
        $name = trim((string) ($row['name'] ?? ''));
        if ($code === '' && $name === '') {
            return null;
        }

        $material = $code !== ''
            ? DB::table('matreials')->where('sku_code', $code)->whereNull('deleted_at')->first()
            : DB::table('matreials')->whereNull('sku_code')->where('materials_name', $name)->whereNull('deleted_at')->first();

        $fields = [];
        if ($name !== '') {
            $fields['materials_name'] = $name;
        }
        foreach (['barcode', 'unit_name'] as $k) {
            if (isset($row[$k]) && trim((string) $row[$k]) !== '') {
                $fields[$k] = trim((string) $row[$k]);
            }
        }
        if (array_key_exists('alert_qty', $row)) {
            $fields['alert_qty'] = max(0, (int) $row['alert_qty']);
        }

        if ($material) {
            if ($fields) {
                DB::table('matreials')->where('id', $material->id)->update($fields + ['updated_at' => now()]);
            }
            return (int) $material->id;
        }

        return (int) DB::table('matreials')->insertGetId($fields + [
            'sku_code' => $code !== '' ? $code : null,
            'materials_name' => $name !== '' ? $name : $code,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
            'ref_doc' => $ref['doc_no'] ?? null,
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
     | ตัด / คืนสต็อกตามสถานะบิล
     * ------------------------------------------------------------------ */

    public static function cutoffOrderId(): int
    {
        if (static::$cutoff === null) {
            static::$cutoff = (int) DB::table('app_settings')->where('key', 'stock.order_cutoff_id')->value('value');
        }
        return static::$cutoff;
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

    /** ทำให้สต็อกตรงกับสถานะบิล (idempotent) คืน 'deducted' | 'returned' | null */
    public static function syncOrder(int $orderId): ?string
    {
        if ($orderId <= static::cutoffOrderId()) {
            return null;
        }

        return DB::transaction(function () use ($orderId) {
            $order = DB::table('db_orders')->where('id', $orderId)->lockForUpdate()->first(['id', 'code_order', 'order_status_id_fk']);
            if (!$order) {
                return null;
            }
            $status = (int) $order->order_status_id_fk;
            $rec = DB::table('stock_order_deductions')->where('order_id', $orderId)->lockForUpdate()->first();
            $isDeducted = $rec && $rec->status === 'deducted';

            if (in_array($status, self::PAID_STATUSES, true) && !$isDeducted) {
                static::deduct($order, $rec);
                return 'deducted';
            }
            if (in_array($status, self::CANCEL_STATUSES, true) && $isDeducted) {
                static::giveBack($order, $rec);
                return 'returned';
            }
            return null;
        });
    }

    protected static function deduct($order, $rec): void
    {
        $lines = DB::table('db_order_products_list')
            ->where('code_order', $order->code_order)
            ->whereNull('deleted_at')
            ->groupBy('product_id_fk')
            ->select('product_id_fk', DB::raw('SUM(amt) as amt'))
            ->pluck('amt', 'product_id_fk')
            ->all();

        $need = [];
        foreach (static::components(array_keys($lines)) as $pid => $parts) {
            foreach ($parts as $mid => $qty) {
                $need[$mid] = ($need[$mid] ?? 0) + $qty * (int) $lines[$pid];
            }
        }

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
                static::movement($lot, $take, 2, $order, 'ตัดสต็อกอัตโนมัติจากคำสั่งซื้อ');
                $detail[] = ['stock_id' => $lot->id, 'materials_id' => $mid, 'amt' => $take];
                $left -= $take;
            }

            if ($left > 0) {
                $lot = static::shortageLot($mid);
                DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt - ' . $left), 'updated_at' => now()]);
                static::movement($lot, $left, 2, $order, 'ตัดสต็อกอัตโนมัติ (สต็อกไม่พอ ติดลบ)');
                $detail[] = ['stock_id' => $lot->id, 'materials_id' => $mid, 'amt' => $left];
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

    protected static function giveBack($order, $rec): void
    {
        foreach ((array) json_decode($rec->detail, true) as $d) {
            $lot = DB::table('db_stocks')->where('id', $d['stock_id'])->lockForUpdate()->first();
            if (!$lot) {
                continue;
            }
            DB::table('db_stocks')->where('id', $lot->id)->update(['amt' => DB::raw('amt + ' . (int) $d['amt']), 'updated_at' => now()]);
            static::movement($lot, (int) $d['amt'], 1, $order, 'คืนสต็อกจากการยกเลิกคำสั่งซื้อ');
        }
        DB::table('stock_order_deductions')->where('id', $rec->id)->update([
            'status' => 'returned',
            'returned_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** lot สำหรับยอดที่ตัดเกินสต็อก (ติดลบ) ของ SKU นั้น */
    protected static function shortageLot(int $materialId)
    {
        $lot = DB::table('db_stocks')
            ->where('materials_id_fk', $materialId)
            ->where('lot_number', self::SHORTAGE_LOT)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();
        if ($lot) {
            return $lot;
        }

        $warehouse = DB::table('warehouse')->where('status', 1)->whereNull('deleted_at')->orderBy('id')->first();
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

    protected static function movement($lot, int $amt, int $inOut, $order, string $note): void
    {
        $admin = auth('admin')->user();
        DB::table('db_stock_movement')->insert([
            'stock_id_fk' => $lot->id,
            'ref_table' => 'db_orders',
            'ref_table_id' => $order->id,
            'ref_doc' => $order->code_order,
            'doc_no' => $order->code_order,
            'doc_date' => now(),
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

    /** ตามเก็บบิลที่ยังไม่ได้ตัด / ถูกยกเลิกหลังตัด (ใช้กับ scheduler) */
    public static function reconcile(int $limit = 500): array
    {
        $result = ['deducted' => 0, 'returned' => 0, 'errors' => 0];

        $pending = DB::table('db_orders as o')
            ->leftJoin('stock_order_deductions as d', 'd.order_id', '=', 'o.id')
            ->where('o.id', '>', static::cutoffOrderId())
            ->whereIn('o.order_status_id_fk', self::PAID_STATUSES)
            ->where(function ($q) {
                $q->whereNull('d.id')->orWhere('d.status', '!=', 'deducted');
            })
            ->limit($limit)
            ->pluck('o.id');

        $cancelled = DB::table('stock_order_deductions as d')
            ->join('db_orders as o', 'o.id', '=', 'd.order_id')
            ->where('d.status', 'deducted')
            ->whereIn('o.order_status_id_fk', self::CANCEL_STATUSES)
            ->limit($limit)
            ->pluck('o.id');

        foreach ($pending->merge($cancelled)->unique() as $id) {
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
