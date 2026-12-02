<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * ใบสั่งซื้อ (PO) จากซัพพลายเออร์
 *
 *   draft ──ส่งอนุมัติ──> pending ──อนุมัติ──> approved ──รับของบางส่วน──> partial ──ครบ──> received
 *     ^                     │
 *     └──────ตีกลับ─────────┘          ยกเลิกได้: draft / pending / approved (ที่ยังไม่รับของ)
 *
 * - แก้ไขได้เฉพาะ draft
 * - ผู้สร้าง/ผู้ส่งอนุมัติ อนุมัติ PO ของตัวเองไม่ได้ (ยกเว้นผู้บริหาร)
 * - รับของเข้าสต็อกผ่าน StockService::receive (lot / คลัง) รับเกินจำนวนที่สั่งไม่ได้
 */
class PurchaseOrderService
{
    const STATUSES = [
        'draft' => ['ร่าง', 'secondary'],
        'pending' => ['รออนุมัติ', 'warning'],
        'approved' => ['อนุมัติแล้ว รอรับของ', 'primary'],
        'partial' => ['รับของบางส่วน', 'pending'],
        'received' => ['รับของครบ', 'success'],
        'cancelled' => ['ยกเลิก', 'danger'],
    ];

    const VAT_MODES = ['none' => 'ไม่มี VAT', 'exclude' => 'VAT แยกนอก', 'include' => 'VAT รวมใน'];

    public static function label(string $status): string
    {
        return self::STATUSES[$status][0] ?? $status;
    }

    public static function adminId(): ?int
    {
        $u = auth('admin')->user();
        return $u ? (int) $u->id : null;
    }

    /** เลขที่เอกสาร PREFIX-YYYYMM-0001 (ล็อกกันเลขซ้ำ) */
    public static function nextNo(string $table, string $column, string $prefix): string
    {
        $base = $prefix . '-' . now()->format('Ym') . '-';
        $last = DB::table($table)->where($column, 'like', $base . '%')->orderByDesc($column)->lockForUpdate()->value($column);
        $seq = $last ? ((int) substr($last, strlen($base))) + 1 : 1;
        return $base . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /** คำนวณยอด: subtotal - discount แล้วคิด VAT ตาม vat_mode */
    public static function totals(array $items, float $discount, string $vatMode, float $vatRate): array
    {
        $subtotal = 0;
        foreach ($items as $it) {
            $subtotal += round((int) $it['qty'] * (float) $it['unit_price'], 2);
        }
        $afterDiscount = max(0, round($subtotal - $discount, 2));

        if ($vatMode === 'exclude') {
            $vat = round($afterDiscount * $vatRate / 100, 2);
            $total = $afterDiscount + $vat;
        } elseif ($vatMode === 'include') {
            $vat = round($afterDiscount * $vatRate / (100 + $vatRate), 2);
            $total = $afterDiscount;
        } else {
            $vat = 0;
            $total = $afterDiscount;
        }

        return ['subtotal' => round($subtotal, 2), 'vat_amount' => $vat, 'total' => round($total, 2)];
    }

    /**
     * สร้าง/แก้ไข PO (เฉพาะ draft)
     * $data: header fields + items[] (sku_code, name, unit_name, qty, unit_price)
     */
    public static function save(array $data, ?int $poId = null): int
    {
        return DB::transaction(function () use ($data, $poId) {
            if ($poId) {
                $po = DB::table('purchase_orders')->where('id', $poId)->lockForUpdate()->first();
                if (!$po || $po->status !== 'draft') {
                    throw new RuntimeException('แก้ไขได้เฉพาะ PO สถานะร่าง');
                }
            }

            // เลือกจากหน้า วัตถุดิบ / SKU เท่านั้น (ไม่สร้าง SKU ใหม่จากใบ PO)
            $materials = DB::table('matreials')->whereNull('deleted_at')
                ->whereIn('id', array_map('intval', array_column($data['items'], 'materials_id')) ?: [0])
                ->get()->keyBy('id');

            $items = [];
            foreach ($data['items'] as $row) {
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
                    'unit_name' => trim((string) ($row['unit_name'] ?? '')) ?: $m->unit_name,
                    'qty' => $qty,
                    'unit_price' => round(max(0, (float) ($row['unit_price'] ?? 0)), 2),
                ];
            }
            if (!$items) {
                throw new RuntimeException('กรุณาเพิ่มรายการสินค้าอย่างน้อย 1 รายการ');
            }

            $vatMode = array_key_exists($data['vat_mode'] ?? '', self::VAT_MODES) ? $data['vat_mode'] : 'exclude';
            $vatRate = (float) ($data['vat_rate'] ?? 7);
            $discount = max(0, (float) ($data['discount'] ?? 0));
            $sum = static::totals($items, $discount, $vatMode, $vatRate);

            $header = [
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?: null,
                'supplier_name' => $data['supplier_name'],
                'supplier_address' => $data['supplier_address'] ?? null,
                'supplier_tax_id' => $data['supplier_tax_id'] ?? null,
                'supplier_contact' => $data['supplier_contact'] ?? null,
                'supplier_phone' => $data['supplier_phone'] ?? null,
                'payment_term' => $data['payment_term'] ?? null,
                'branch_id_fk' => $data['branch_id_fk'] ?: null,
                'warehouse_id_fk' => $data['warehouse_id_fk'] ?: null,
                'discount' => $discount,
                'vat_mode' => $vatMode,
                'vat_rate' => $vatRate,
                'note' => $data['note'] ?? null,
                'updated_at' => now(),
            ] + $sum;

            if ($poId) {
                DB::table('purchase_orders')->where('id', $poId)->update($header);
                DB::table('purchase_order_items')->where('purchase_order_id', $poId)->delete(); // ร่างยังไม่มีการรับของ
            } else {
                $poId = DB::table('purchase_orders')->insertGetId($header + [
                    'po_no' => static::nextNo('purchase_orders', 'po_no', 'PO'),
                    'status' => 'draft',
                    'created_by' => static::adminId(),
                    'created_at' => now(),
                ]);
            }

            foreach ($items as $it) {
                DB::table('purchase_order_items')->insert($it + [
                    'purchase_order_id' => $poId,
                    'amount' => round($it['qty'] * $it['unit_price'], 2),
                    'received_qty' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            return $poId;
        });
    }

    /** เปลี่ยนสถานะแบบมีเงื่อนไข (ล็อกแถว) */
    protected static function transition(int $poId, array $from, callable $apply)
    {
        return DB::transaction(function () use ($poId, $from, $apply) {
            $po = DB::table('purchase_orders')->where('id', $poId)->lockForUpdate()->first();
            if (!$po) {
                throw new RuntimeException('ไม่พบใบสั่งซื้อ');
            }
            if (!in_array($po->status, $from, true)) {
                throw new RuntimeException('ทำรายการไม่ได้ เนื่องจาก PO อยู่ในสถานะ "' . static::label($po->status) . '"');
            }
            return $apply($po);
        });
    }

    public static function submit(int $poId): void
    {
        static::transition($poId, ['draft'], function ($po) {
            DB::table('purchase_orders')->where('id', $po->id)->update([
                'status' => 'pending',
                'submitted_by' => static::adminId(),
                'submitted_at' => now(),
                'reject_note' => null,
                'updated_at' => now(),
            ]);
        });
    }

    public static function approve(int $poId): void
    {
        static::transition($poId, ['pending'], function ($po) {
            $me = static::adminId();
            if (!AdminPermission::isSuper() && in_array($me, [(int) $po->created_by, (int) $po->submitted_by], true)) {
                throw new RuntimeException('ไม่สามารถอนุมัติ PO ที่ตนเองสร้างหรือส่งอนุมัติได้');
            }
            DB::table('purchase_orders')->where('id', $po->id)->update([
                'status' => 'approved',
                'approved_by' => $me,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public static function reject(int $poId, string $note): void
    {
        static::transition($poId, ['pending'], function ($po) use ($note) {
            DB::table('purchase_orders')->where('id', $po->id)->update([
                'status' => 'draft',
                'reject_note' => $note,
                'rejected_by' => static::adminId(),
                'rejected_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public static function cancel(int $poId, string $note): void
    {
        static::transition($poId, ['draft', 'pending', 'approved'], function ($po) use ($note) {
            if (DB::table('purchase_order_items')->where('purchase_order_id', $po->id)->where('received_qty', '>', 0)->exists()) {
                throw new RuntimeException('PO นี้รับของเข้าสต็อกแล้ว ยกเลิกไม่ได้');
            }
            DB::table('purchase_orders')->where('id', $po->id)->update([
                'status' => 'cancelled',
                'cancel_note' => $note,
                'cancelled_by' => static::adminId(),
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * รับของเข้าคลัง
     * $lines: [purchase_order_item_id => ['qty' => int, 'lot_number' => str, 'lot_expired_date' => ?date]]
     */
    public static function receive(int $poId, array $header, array $lines): string
    {
        return static::transition($poId, ['approved', 'partial'], function ($po) use ($header, $lines) {
            $branchId = (int) ($header['branch_id_fk'] ?? 0);
            $warehouseId = (int) ($header['warehouse_id_fk'] ?? 0);
            if (!$branchId || !$warehouseId) {
                throw new RuntimeException('กรุณาเลือกสาขาและคลังที่รับเข้า');
            }
            if (!DB::table('warehouse')->where('id', $warehouseId)->where('branch_id_fk', $branchId)->exists()) {
                throw new RuntimeException('คลังที่เลือกไม่อยู่ในสาขานี้');
            }

            $items = DB::table('purchase_order_items')->where('purchase_order_id', $po->id)->lockForUpdate()->get()->keyBy('id');

            $toReceive = [];
            foreach ($lines as $itemId => $line) {
                $qty = (int) ($line['qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $item = $items[$itemId] ?? null;
                if (!$item) {
                    throw new RuntimeException('รายการสินค้าไม่ตรงกับ PO');
                }
                $remain = $item->qty - $item->received_qty;
                if ($qty > $remain) {
                    throw new RuntimeException('"' . $item->name . '" รับได้อีกไม่เกิน ' . number_format($remain) . ' ' . $item->unit_name);
                }
                $toReceive[] = [$item, $qty, trim((string) ($line['lot_number'] ?? '')) ?: $po->po_no, ($line['lot_expired_date'] ?? null) ?: null];
            }
            if (!$toReceive) {
                throw new RuntimeException('กรุณาระบุจำนวนที่รับอย่างน้อย 1 รายการ');
            }

            $receiptNo = static::nextNo('purchase_order_receipts', 'receipt_no', 'GR');
            $receiptId = DB::table('purchase_order_receipts')->insertGetId([
                'receipt_no' => $receiptNo,
                'purchase_order_id' => $po->id,
                'received_date' => $header['received_date'] ?? now()->toDateString(),
                'branch_id_fk' => $branchId,
                'warehouse_id_fk' => $warehouseId,
                'supplier_doc_no' => $header['supplier_doc_no'] ?? null,
                'note' => $header['note'] ?? null,
                'received_by' => static::adminId(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($toReceive as [$item, $qty, $lotNo, $lotExp]) {
                $stockId = StockService::receive((int) $item->materials_id, $branchId, $warehouseId, $lotNo, $lotExp, $qty, [
                    'table' => 'purchase_orders',
                    'id' => $po->id,
                    'doc_no' => $po->po_no,
                    'doc_date' => ($header['received_date'] ?? now()->toDateString()) . ' 00:00:00',
                    'note' => 'รับเข้าจากใบสั่งซื้อ ' . $po->po_no . ' (' . $receiptNo . ')',
                ]);
                DB::table('purchase_order_receipt_items')->insert([
                    'receipt_id' => $receiptId,
                    'purchase_order_item_id' => $item->id,
                    'materials_id' => $item->materials_id,
                    'qty' => $qty,
                    'lot_number' => $lotNo,
                    'lot_expired_date' => $lotExp,
                    'stock_id' => $stockId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('purchase_order_items')->where('id', $item->id)->update([
                    'received_qty' => DB::raw('received_qty + ' . $qty),
                    'updated_at' => now(),
                ]);
            }

            $complete = !DB::table('purchase_order_items')->where('purchase_order_id', $po->id)->whereColumn('received_qty', '<', 'qty')->exists();
            DB::table('purchase_orders')->where('id', $po->id)->update([
                'status' => $complete ? 'received' : 'partial',
                'updated_at' => now(),
            ]);

            return $receiptNo;
        });
    }

    /** ข้อมูลหัวเอกสารบริษัท (แก้ได้ที่หน้า PO > ตั้งค่าหัวเอกสาร) */
    public static function company(): array
    {
        $keys = ['company.name', 'company.address', 'company.tax_id', 'company.phone'];
        $v = DB::table('app_settings')->whereIn('key', $keys)->pluck('value', 'key');
        return [
            'name' => $v['company.name'] ?? 'บริษัท มารวยด้วยกัน จำกัด',
            'address' => $v['company.address'] ?? '',
            'tax_id' => $v['company.tax_id'] ?? '',
            'phone' => $v['company.phone'] ?? '',
        ];
    }

    public static function saveCompany(array $data): void
    {
        foreach (['name', 'address', 'tax_id', 'phone'] as $k) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => 'company.' . $k],
                ['value' => $data[$k] ?? '', 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    /** จำนวนเงินเป็นตัวอักษรไทย (บาทถ้วน/สตางค์) */
    public static function bahtText(float $amount): string
    {
        $amount = round($amount, 2);
        $baht = (int) floor($amount);
        $satang = (int) round(($amount - $baht) * 100);
        $txt = static::thaiNumber($baht) . 'บาท';
        return $txt . ($satang ? static::thaiNumber($satang) . 'สตางค์' : 'ถ้วน');
    }

    protected static function thaiNumber(int $n, bool $hasHigher = false): string
    {
        if ($n === 0) {
            return 'ศูนย์';
        }
        $digits = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        $units = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];
        $out = '';
        if ($n >= 1000000) {
            $out .= static::thaiNumber(intdiv($n, 1000000), $hasHigher) . 'ล้าน';
            $n %= 1000000;
            if ($n === 0) {
                return $out;
            }
            $hasHigher = true;
        }
        $s = (string) $n;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $d = (int) $s[$i];
            $pos = $len - $i - 1;
            if ($d === 0) {
                continue;
            }
            if ($pos === 1 && $d === 1) {
                $out .= 'สิบ';
            } elseif ($pos === 1 && $d === 2) {
                $out .= 'ยี่สิบ';
            } elseif ($pos === 0 && $d === 1 && ($len > 1 || $hasHigher)) {
                $out .= 'เอ็ด';
            } else {
                $out .= $digits[$d] . $units[$pos];
            }
        }
        return $out;
    }
}
