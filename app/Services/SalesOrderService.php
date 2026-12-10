<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * ใบสั่งขายส่ง (SO) ให้ลูกค้า
 *
 *   draft ──ส่งอนุมัติ──> pending ──อนุมัติ──> approved ──ส่งของบางส่วน──> partial ──ครบ──> delivered
 *     ^                     │                                              │
 *     └──────ตีกลับ─────────┘                                              └──ปิดใบ (ต้องระบุเหตุผล)──> closed
 *
 *   ยกเลิกได้: draft / pending / approved ที่ยังไม่มีการส่งของ (delivered_qty = 0) ต้องระบุเหตุผล
 *   ส่งของ (DO) ตัดสต็อก: approved / partial; ยกเลิกใบส่งของ (void DO) คืนสต็อก แล้วคำนวณสถานะใหม่
 *   (ไม่มีส่งเลย → approved, ไม่ครบ → partial, ครบ → delivered) — ทำไม่ได้เมื่อ SO closed
 *
 * - แก้ไขได้เฉพาะ draft
 * - ผู้สร้าง/ผู้ส่งอนุมัติ อนุมัติ SO ของตัวเองไม่ได้ (ยกเว้นผู้บริหาร)
 * - หน่วย/รหัส/ชื่อสินค้า อ่านจาก SKU (matreials) เสมอ
 * - เลขที่/ยอดเงิน/VAT ใช้ฟังก์ชันของ PurchaseOrderService ร่วมกัน
 */
class SalesOrderService
{
    const STATUSES = [
        'draft' => ['ร่าง', 'secondary'],
        'pending' => ['รออนุมัติ', 'warning'],
        'approved' => ['อนุมัติแล้ว รอส่งของ', 'primary'],
        'partial' => ['ส่งของบางส่วน', 'pending'],
        'delivered' => ['ส่งของครบ', 'success'],
        'closed' => ['ปิดใบ', 'dark'],
        'cancelled' => ['ยกเลิก', 'danger'],
    ];

    public static function label(string $status): string
    {
        return self::STATUSES[$status][0] ?? $status;
    }

    /**
     * สร้าง/แก้ไข SO (เฉพาะ draft)
     * $data: customer_name (required), customer_address|tax_id|contact|phone, order_date, delivery_date,
     *        payment_term, branch_id_fk, warehouse_id_fk, discount, vat_mode, vat_rate, note,
     *        items[] = [materials_id, qty, unit_price]
     */
    public static function save(array $data, ?int $soId = null): int
    {
        return DB::transaction(function () use ($data, $soId) {
            if ($soId) {
                $so = DB::table('sales_orders')->where('id', $soId)->lockForUpdate()->first();
                if (!$so || $so->status !== 'draft') {
                    throw new RuntimeException('แก้ไขได้เฉพาะ SO สถานะร่าง');
                }
            }

            $customer = trim((string) ($data['customer_name'] ?? ''));
            if ($customer === '') {
                throw new RuntimeException('กรุณาระบุชื่อลูกค้า');
            }

            $rows = $data['items'] ?? [];
            $materials = DB::table('matreials')->whereNull('deleted_at')
                ->whereIn('id', array_map('intval', array_column($rows, 'materials_id')) ?: [0])
                ->get()->keyBy('id');

            $items = [];
            foreach ($rows as $row) {
                $qty = (int) ($row['qty'] ?? 0);
                $mid = (int) ($row['materials_id'] ?? 0);
                if ($qty <= 0 || !$mid) {
                    continue;
                }
                $m = $materials[$mid] ?? null;
                if (!$m) {
                    throw new RuntimeException('ไม่พบวัตถุดิบ/SKU ที่เลือก (อาจถูกลบไปแล้ว)');
                }
                $items[] = [
                    'materials_id' => $mid,
                    'sku_code' => $m->sku_code,
                    'name' => $m->materials_name,
                    'unit_name' => $m->unit_name,
                    'qty' => $qty,
                    'unit_price' => round(max(0, (float) ($row['unit_price'] ?? 0)), 2),
                ];
            }
            if (!$items) {
                throw new RuntimeException('กรุณาเพิ่มรายการสินค้าอย่างน้อย 1 รายการ');
            }

            $vatMode = array_key_exists($data['vat_mode'] ?? '', PurchaseOrderService::VAT_MODES) ? $data['vat_mode'] : 'exclude';
            $vatRate = (float) ($data['vat_rate'] ?? 7);
            $discount = max(0, (float) ($data['discount'] ?? 0));
            $sum = PurchaseOrderService::totals($items, $discount, $vatMode, $vatRate);

            $header = [
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'delivery_date' => ($data['delivery_date'] ?? null) ?: null,
                'customer_name' => $customer,
                'customer_address' => $data['customer_address'] ?? null,
                'customer_tax_id' => $data['customer_tax_id'] ?? null,
                'customer_contact' => $data['customer_contact'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'payment_term' => $data['payment_term'] ?? null,
                'branch_id_fk' => ($data['branch_id_fk'] ?? null) ?: null,
                'warehouse_id_fk' => ($data['warehouse_id_fk'] ?? null) ?: null,
                'discount' => $discount,
                'vat_mode' => $vatMode,
                'vat_rate' => $vatRate,
                'note' => $data['note'] ?? null,
                'updated_at' => now(),
            ] + $sum;

            if ($soId) {
                DB::table('sales_orders')->where('id', $soId)->update($header);
                DB::table('sales_order_items')->where('sales_order_id', $soId)->delete(); // ร่างยังไม่มีการส่งของ
            } else {
                $soId = DB::table('sales_orders')->insertGetId($header + [
                    'so_no' => PurchaseOrderService::nextNo('sales_orders', 'so_no', 'SO'),
                    'status' => 'draft',
                    'created_by' => PurchaseOrderService::adminId(),
                    'created_at' => now(),
                ]);
            }

            foreach ($items as $it) {
                DB::table('sales_order_items')->insert($it + [
                    'sales_order_id' => $soId,
                    'amount' => round($it['qty'] * $it['unit_price'], 2),
                    'delivered_qty' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            return $soId;
        });
    }

    /** เปลี่ยนสถานะแบบมีเงื่อนไข (ล็อกแถว) */
    protected static function transition(int $soId, array $from, callable $apply)
    {
        return DB::transaction(function () use ($soId, $from, $apply) {
            $so = DB::table('sales_orders')->where('id', $soId)->lockForUpdate()->first();
            if (!$so) {
                throw new RuntimeException('ไม่พบใบสั่งขาย');
            }
            if (!in_array($so->status, $from, true)) {
                throw new RuntimeException('ทำรายการไม่ได้ เนื่องจาก SO อยู่ในสถานะ "' . static::label($so->status) . '"');
            }
            return $apply($so);
        });
    }

    public static function submit(int $soId): void
    {
        static::transition($soId, ['draft'], function ($so) {
            DB::table('sales_orders')->where('id', $so->id)->update([
                'status' => 'pending',
                'submitted_by' => PurchaseOrderService::adminId(),
                'submitted_at' => now(),
                'reject_note' => null,
                'updated_at' => now(),
            ]);
        });
    }

    public static function approve(int $soId): void
    {
        static::transition($soId, ['pending'], function ($so) {
            $me = PurchaseOrderService::adminId();
            if (!AdminPermission::isSuper() && in_array($me, [(int) $so->created_by, (int) $so->submitted_by], true)) {
                throw new RuntimeException('ไม่สามารถอนุมัติ SO ที่ตนเองสร้างหรือส่งอนุมัติได้');
            }
            DB::table('sales_orders')->where('id', $so->id)->update([
                'status' => 'approved',
                'approved_by' => $me,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public static function reject(int $soId, string $note): void
    {
        $note = static::requireNote($note, 'กรุณาระบุเหตุผล');
        static::transition($soId, ['pending'], function ($so) use ($note) {
            DB::table('sales_orders')->where('id', $so->id)->update([
                'status' => 'draft',
                'reject_note' => $note,
                'rejected_by' => PurchaseOrderService::adminId(),
                'rejected_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public static function cancel(int $soId, string $note): void
    {
        $note = static::requireNote($note, 'กรุณาระบุเหตุผล');
        static::transition($soId, ['draft', 'pending', 'approved'], function ($so) use ($note) {
            if (DB::table('sales_order_items')->where('sales_order_id', $so->id)->where('delivered_qty', '>', 0)->exists()) {
                throw new RuntimeException('SO นี้ส่งของแล้ว ยกเลิกไม่ได้');
            }
            DB::table('sales_orders')->where('id', $so->id)->update([
                'status' => 'cancelled',
                'cancel_note' => $note,
                'cancelled_by' => PurchaseOrderService::adminId(),
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /** ปิดใบ SO ที่ส่งของบางส่วน (ไม่ส่งส่วนที่เหลือแล้ว) ต้องระบุเหตุผล */
    public static function close(int $soId, string $note): void
    {
        static::transition($soId, ['partial'], function ($so) use ($note) {
            if (trim($note) === '') {
                throw new RuntimeException('กรุณาระบุหมายเหตุการปิดใบ');
            }
            DB::table('sales_orders')->where('id', $so->id)->update([
                'status' => 'closed',
                'close_note' => trim($note),
                'closed_by' => PurchaseOrderService::adminId(),
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * ส่งของ (ออกใบส่งของ DO) ตัดสต็อก FIFO จากคลังที่เลือก
     * $header: branch_id_fk, warehouse_id_fk, delivered_date (default วันนี้), ship_to (default ที่อยู่ลูกค้าในใบ SO), note
     * $lines:  [sales_order_item_id => qty]
     * ตรวจทุกอย่าง (คลัง/ค้างส่ง/ยอดที่ส่งได้รวมต่อ SKU) ก่อนเขียนใดๆ — db_stocks อาจเป็น MyISAM ที่ rollback ไม่ได้
     * คืน delivery_no
     */
    public static function deliver(int $soId, array $header, array $lines): string
    {
        return StockService::withLock(function () use ($soId, $header, $lines) {
            return static::transition($soId, ['approved', 'partial'], function ($so) use ($header, $lines) {
                $branchId = (int) ($header['branch_id_fk'] ?? 0);
                $warehouseId = (int) ($header['warehouse_id_fk'] ?? 0);
                if (!$branchId || !$warehouseId) {
                    throw new RuntimeException('กรุณาเลือกสาขาและคลังที่ส่งของ');
                }
                if (!DB::table('warehouse')->where('id', $warehouseId)->where('branch_id_fk', $branchId)
                    ->where('status', 1)->whereNull('deleted_at')->exists()) {
                    throw new RuntimeException('คลังที่เลือกไม่อยู่ในสาขานี้หรือไม่พร้อมใช้งาน');
                }
                $date = static::dateOrToday($header['delivered_date'] ?? null);

                $items = DB::table('sales_order_items')->where('sales_order_id', $so->id)->lockForUpdate()->get()->keyBy('id');

                $toDeliver = [];
                $need = []; // materials_id => [qty รวม, item แรก (ชื่อ/หน่วย)]
                foreach ($lines as $itemId => $qty) {
                    $qty = (int) $qty;
                    if ($qty <= 0) {
                        continue;
                    }
                    $item = $items[(int) $itemId] ?? null;
                    if (!$item) {
                        throw new RuntimeException('รายการสินค้าไม่ตรงกับ SO');
                    }
                    $remain = (int) $item->qty - (int) $item->delivered_qty;
                    if ($qty > $remain) {
                        throw new RuntimeException('"' . $item->name . '" ส่งได้อีกไม่เกิน ' . number_format(max(0, $remain)) . ' ' . $item->unit_name);
                    }
                    $toDeliver[] = [$item, $qty];
                    $mid = (int) $item->materials_id;
                    $need[$mid] = [($need[$mid][0] ?? 0) + $qty, $need[$mid][1] ?? $item];
                }
                if (!$toDeliver) {
                    throw new RuntimeException('กรุณาระบุจำนวนที่ส่งอย่างน้อย 1 รายการ');
                }

                // ตรวจยอดที่ส่งได้ทุก SKU (รวมบรรทัดซ้ำ) ก่อนเขียน
                foreach ($need as $mid => [$qty, $item]) {
                    $have = StockService::available($mid, $warehouseId, $date);
                    if ($have < $qty) {
                        throw new RuntimeException('"' . $item->name . '" ในคลังนี้ส่งได้ ' . number_format(max(0, $have)) . ' ' . $item->unit_name);
                    }
                }

                $deliveryNo = PurchaseOrderService::nextNo('sales_order_deliveries', 'delivery_no', 'DO');
                $shipTo = trim((string) ($header['ship_to'] ?? ''));
                $deliveryId = DB::table('sales_order_deliveries')->insertGetId([
                    'delivery_no' => $deliveryNo,
                    'sales_order_id' => $so->id,
                    'status' => 'active',
                    'delivered_date' => $date,
                    'branch_id_fk' => $branchId,
                    'warehouse_id_fk' => $warehouseId,
                    'ship_to' => $shipTo !== '' ? $shipTo : $so->customer_address,
                    'note' => ($header['note'] ?? null) ?: null,
                    'delivered_by' => PurchaseOrderService::adminId(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $ref = [
                    'table' => 'sales_orders',
                    'id' => $so->id,
                    'doc_no' => $so->so_no,
                    'ref_doc' => $deliveryNo,
                    'doc_date' => $date . ' 00:00:00',
                    'note' => 'ส่งของตามใบสั่งขาย ' . $so->so_no . ' (' . $deliveryNo . ')',
                ];
                foreach ($toDeliver as [$item, $qty]) {
                    $detail = StockService::issue((int) $item->materials_id, $branchId, $warehouseId, $qty, $date, $ref);
                    DB::table('sales_order_delivery_items')->insert([
                        'delivery_id' => $deliveryId,
                        'sales_order_item_id' => $item->id,
                        'materials_id' => $item->materials_id,
                        'qty' => $qty,
                        'detail' => json_encode($detail, JSON_UNESCAPED_UNICODE),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('sales_order_items')->where('id', $item->id)->update([
                        'delivered_qty' => DB::raw('delivered_qty + ' . $qty),
                        'updated_at' => now(),
                    ]);
                }

                static::refreshDeliveryStatus($so->id);
                return $deliveryNo;
            });
        });
    }

    /**
     * ยกเลิกใบส่งของ: คืนสต็อกเข้า lot เดิมตาม detail (lot หาย → สร้างใหม่เลข/วันหมดอายุเดิมในคลังของ DO)
     * ลด delivered_qty แล้วคำนวณสถานะ SO ใหม่; ทำไม่ได้ถ้า SO ปิดใบแล้ว
     */
    public static function voidDelivery(int $deliveryId, string $note): void
    {
        $note = static::requireNote($note, 'กรุณาระบุเหตุผลการยกเลิกใบส่งของ');
        $soId = DB::table('sales_order_deliveries')->where('id', $deliveryId)->value('sales_order_id');
        if (!$soId) {
            throw new RuntimeException('ไม่พบใบส่งของ');
        }

        StockService::withLock(function () use ($soId, $deliveryId, $note) {
            static::transition((int) $soId, ['approved', 'partial', 'delivered', 'closed'], function ($so) use ($deliveryId, $note) {
                $do = DB::table('sales_order_deliveries')->where('id', $deliveryId)->lockForUpdate()->first();
                if ($do->status !== 'active') {
                    throw new RuntimeException('ใบส่งของนี้ถูกยกเลิกแล้ว');
                }
                if ($so->status === 'closed') {
                    throw new RuntimeException('SO ปิดใบแล้ว ยกเลิกใบส่งของไม่ได้');
                }

                $rows = DB::table('sales_order_delivery_items')->where('delivery_id', $do->id)->get();
                $details = [];
                foreach ($rows as $row) {
                    $detail = json_decode((string) $row->detail, true) ?: [];
                    if (array_sum(array_column($detail, 'amt')) !== (int) $row->qty) {
                        throw new RuntimeException('ข้อมูล lot ของใบส่งของ ' . $do->delivery_no . ' ไม่ครบ คืนสต็อกอัตโนมัติไม่ได้');
                    }
                    $details[] = [$row, $detail];
                }

                foreach ($details as [$row, $detail]) {
                    StockService::restore($detail, [
                        'table' => 'sales_orders',
                        'id' => $so->id,
                        'doc_no' => $so->so_no,
                        'ref_doc' => $do->delivery_no,
                        'doc_date' => substr((string) $do->delivered_date, 0, 10) . ' 00:00:00',
                        'note' => 'ยกเลิกใบส่งของ ' . $do->delivery_no,
                        'branch_id' => (int) $do->branch_id_fk,
                        'warehouse_id' => (int) $do->warehouse_id_fk,
                        'materials_id' => (int) $row->materials_id,
                    ]);
                    DB::table('sales_order_items')->where('id', $row->sales_order_item_id)->update([
                        'delivered_qty' => DB::raw('delivered_qty - ' . (int) $row->qty),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('sales_order_deliveries')->where('id', $do->id)->update([
                    'status' => 'void',
                    'void_note' => $note,
                    'voided_by' => PurchaseOrderService::adminId(),
                    'voided_at' => now(),
                    'updated_at' => now(),
                ]);

                static::refreshDeliveryStatus($so->id);
            });
        });
    }

    /** สถานะตามยอดส่ง: ไม่มีส่งเลย → approved, ไม่ครบ → partial, ครบ → delivered */
    protected static function refreshDeliveryStatus(int $soId): void
    {
        $items = DB::table('sales_order_items')->where('sales_order_id', $soId)->get(['qty', 'delivered_qty']);
        $any = $items->contains(fn ($i) => (int) $i->delivered_qty > 0);
        $complete = !$items->contains(fn ($i) => (int) $i->delivered_qty < (int) $i->qty);
        DB::table('sales_orders')->where('id', $soId)->update([
            'status' => !$any ? 'approved' : ($complete ? 'delivered' : 'partial'),
            'updated_at' => now(),
        ]);
    }

    protected static function requireNote(string $note, string $message): string
    {
        $note = trim($note);
        if ($note === '') {
            throw new RuntimeException($message);
        }
        return $note;
    }

    protected static function dateOrToday($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return now()->toDateString();
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $value);
        if (!$d || $d->format('Y-m-d') !== $value) {
            throw new RuntimeException('วันที่ส่งของไม่ถูกต้อง');
        }
        return $value;
    }

    /** ราคาขายล่าสุดของ SKU จากใบที่ไม่ยกเลิก */
    public static function lastPrice(int $materialId): ?float
    {
        $p = DB::table('sales_order_items as i')
            ->join('sales_orders as s', 's.id', '=', 'i.sales_order_id')
            ->where('i.materials_id', $materialId)
            ->where('s.status', '<>', 'cancelled')
            ->orderByDesc('i.id')
            ->value('i.unit_price');
        return $p === null ? null : (float) $p;
    }

    /** รายชื่อลูกค้า (DISTINCT ชื่อ + ข้อมูลล่าสุด) สำหรับ autocomplete */
    public static function customers(): array
    {
        $latest = [];
        $rows = DB::table('sales_orders')->orderByDesc('id')
            ->get(['customer_name', 'customer_address', 'customer_tax_id', 'customer_contact', 'customer_phone']);
        foreach ($rows as $r) {
            if (!isset($latest[$r->customer_name])) {
                $latest[$r->customer_name] = (array) $r;
            }
        }
        return array_values($latest);
    }

    const REPORT_STATUSES = ['approved', 'partial', 'delivered', 'closed'];

    /**
     * รายงาน SO — filters: date_from, date_to (order_date), status, customer (like)
     * นับเฉพาะ approved/partial/delivered/closed; มูลค่าบรรทัด = qty × unit_price × (total ÷ subtotal)
     * ใบ closed: ยอดขาย = มูลค่าส่งแล้ว, ค้างส่ง = 0
     */
    public static function report(array $filters): array
    {
        $base = function () use ($filters) {
            $q = DB::table('sales_orders');
            if (!empty($filters['date_from'])) {
                $q->where('order_date', '>=', $filters['date_from']);
            }
            if (!empty($filters['date_to'])) {
                $q->where('order_date', '<=', $filters['date_to']);
            }
            if (!empty($filters['customer'])) {
                $q->where('customer_name', 'like', '%' . $filters['customer'] . '%');
            }
            return $q;
        };

        $pending = $base()->where('status', 'pending')->count();

        $statuses = self::REPORT_STATUSES;
        if (!empty($filters['status'])) {
            $statuses = in_array($filters['status'], $statuses, true) ? [$filters['status']] : [];
        }
        $orders = $statuses ? $base()->whereIn('status', $statuses)->get() : collect();
        $items = $orders->isEmpty() ? collect() : DB::table('sales_order_items')
            ->whereIn('sales_order_id', $orders->pluck('id')->all())->orderBy('id')->get()->groupBy('sales_order_id');

        $cards = ['count' => 0, 'sales' => 0.0, 'delivered_value' => 0.0, 'outstanding_value' => 0.0];
        $byCustomer = [];
        $bySku = [];
        $outstanding = [];

        foreach ($orders as $so) {
            $factor = (float) $so->subtotal > 0 ? (float) $so->total / (float) $so->subtotal : 0.0;
            $closed = $so->status === 'closed';
            $soDelivered = 0.0;
            $soOrdered = 0.0;
            foreach ($items[$so->id] ?? [] as $it) {
                $price = (float) $it->unit_price * $factor;
                $dq = min((int) $it->delivered_qty, (int) $it->qty);
                $lineOrdered = (int) $it->qty * $price;
                $lineDelivered = $dq * $price;
                $soOrdered += $lineOrdered;
                $soDelivered += $lineDelivered;

                $key = $it->materials_id;
                $bySku[$key] = $bySku[$key] ?? ['sku_code' => $it->sku_code, 'name' => $it->name, 'unit_name' => $it->unit_name,
                    'qty' => 0, 'delivered_qty' => 0, 'outstanding_qty' => 0, 'sales' => 0.0];
                $bySku[$key]['qty'] += (int) $it->qty;
                $bySku[$key]['delivered_qty'] += (int) $it->delivered_qty;
                $bySku[$key]['outstanding_qty'] += $closed ? 0 : max(0, (int) $it->qty - (int) $it->delivered_qty);
                $bySku[$key]['sales'] += $closed ? $lineDelivered : $lineOrdered;
            }
            $sales = $closed ? $soDelivered : (float) $so->total;
            $out = $closed ? 0.0 : max(0.0, $sales - $soDelivered);

            $cards['count']++;
            $cards['sales'] += $sales;
            $cards['delivered_value'] += $soDelivered;
            $cards['outstanding_value'] += $out;

            $c = $so->customer_name;
            $byCustomer[$c] = $byCustomer[$c] ?? ['customer_name' => $c, 'count' => 0, 'sales' => 0.0, 'delivered_value' => 0.0, 'outstanding_value' => 0.0];
            $byCustomer[$c]['count']++;
            $byCustomer[$c]['sales'] += $sales;
            $byCustomer[$c]['delivered_value'] += $soDelivered;
            $byCustomer[$c]['outstanding_value'] += $out;

            if (in_array($so->status, ['approved', 'partial'], true)) {
                $outstanding[] = ['so_no' => $so->so_no, 'order_date' => $so->order_date, 'delivery_date' => $so->delivery_date,
                    'customer_name' => $c, 'total' => round((float) $so->total, 2), 'outstanding_value' => round($out, 2)];
            }
        }

        $round = function (array $r) {
            foreach (['sales', 'delivered_value', 'outstanding_value'] as $k) {
                if (isset($r[$k])) {
                    $r[$k] = round($r[$k], 2);
                }
            }
            return $r;
        };

        usort($byCustomer, fn ($a, $b) => $b['sales'] <=> $a['sales']);
        usort($bySku, fn ($a, $b) => strcmp((string) $a['sku_code'], (string) $b['sku_code']));
        usort($outstanding, function ($a, $b) {
            $ad = $a['delivery_date'] ?? null;
            $bd = $b['delivery_date'] ?? null;
            if ($ad === $bd) {
                return strcmp($a['so_no'], $b['so_no']);
            }
            if ($ad === null) {
                return 1;
            }
            if ($bd === null) {
                return -1;
            }
            return strcmp($ad, $bd);
        });

        return [
            'cards' => $round($cards) + ['pending_count' => $pending],
            'by_customer' => array_map($round, $byCustomer),
            'by_sku' => array_map($round, $bySku),
            'outstanding' => $outstanding,
        ];
    }
}
