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
 *   ยกเลิกได้: draft / pending / approved / partial ที่ยังไม่มีการส่งของ (delivered_qty = 0)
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
        static::transition($soId, ['draft', 'pending', 'approved', 'partial'], function ($so) use ($note) {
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
}
