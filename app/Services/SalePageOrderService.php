<?php

namespace App\Services;

use App\SalePage;
use App\Support\SalePageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ออเดอร์จาก SalePage (ผู้ซื้อไม่ใช่สมาชิก)
 *  - บันทึกลง db_orders เดิม โดย order_source='salepage' และ customers_id_fk=0
 *  - ราคา/ค่าส่ง/รายการสินค้า คำนวณฝั่งเซิร์ฟเวอร์จากเซตในฐานข้อมูลเท่านั้น (ไม่รับราคาจากผู้ซื้อ)
 *  - ไม่ผ่าน ConfirmCartController::run_payment => ไม่คิด PV / โบนัส / อัปไลน์ / เลื่อนตำแหน่ง
 *  - สถานะ: 1 = รอชำระ/รอตรวจสลิป, 5 = ชำระแล้วกำลังจัดเตรียม (เข้าหน้ารายการคำสั่งซื้อเดิม), 3 = สลิปไม่ผ่าน
 */
class SalePageOrderService
{
    const SOURCE = 'salepage';

    /**
     * @param array $buyer name, tel, email, house_no, moo, road, province_id, district_id, tambon_id, zipcode
     * @param string $method payso|slip
     * @param array $slip   file_slip (path), transfer_at (Y-m-d H:i:s) เมื่อ method=slip
     */
    public static function create(SalePage $page, $offerId, array $buyer, $method, $ref = null, array $slip = [], array $meta = []): array
    {
        if (!$page->isLive()) {
            return ['status' => 'fail', 'message' => 'SalePage นี้ปิดรับคำสั่งซื้อแล้ว'];
        }

        $offer = $page->offers()->where('is_active', 1)->with('items')->find($offerId);
        if (!$offer || $offer->items->isEmpty()) {
            return ['status' => 'fail', 'message' => 'ไม่พบเซตโปรโมชันที่เลือก'];
        }

        // รวมสินค้าซ้ำในเซตเดียวกัน + ตรวจว่าสินค้ายังขายได้ (ใช้เกณฑ์เดียวกับตัวเลือกในหลังบ้าน)
        $qtyByProduct = [];
        foreach ($offer->items as $it) {
            $qtyByProduct[$it->product_id] = ($qtyByProduct[$it->product_id] ?? 0) + (int) $it->qty;
        }
        $allowed = collect(SalePageService::products())->keyBy('id');
        $lines = [];
        $retailSum = 0;
        $pvTotal = 0; // PV ตามสินค้า (ถ้าเซตตั้ง PV ไว้ ใช้ค่าของเซตแทน) — pv_total นี้คือฐานโบนัส
        foreach ($qtyByProduct as $pid => $qty) {
            $p = $allowed->get($pid);
            if (!$p || $qty < 1) {
                return ['status' => 'fail', 'message' => 'สินค้าบางรายการในเซตนี้ไม่พร้อมจำหน่าย กรุณาติดต่อผู้ขาย'];
            }
            $lines[] = ['id' => $pid, 'name' => $p['name'], 'qty' => $qty, 'retail' => $p['retail'], 'pv' => (int) $p['pv']];
            $pvTotal = ($pvTotal ?? 0) + (int) $p['pv'] * $qty;
            $retailSum += $p['retail'] * $qty;
        }

        // PV ของเซต: ตั้งไว้ = ใช้ค่านั้นคิดโบนัส / ว่าง = PV ตามสินค้า
        $pvProducts = $pvTotal;
        if ($offer->pv !== null) {
            $pvTotal = (int) $offer->pv;
        }
        // PV ต่อรายการ ให้ยอดรวมเท่ากับ PV ของออเดอร์ (แบ่งตามสัดส่วน PV สินค้า เศษไปรายการสุดท้าย)
        $pvLeft = $pvTotal;
        $last = count($lines) - 1;
        foreach ($lines as $i => &$l) {
            $share = $i === $last ? $pvLeft : (int) floor($pvTotal * ($pvProducts > 0 ? ($l['pv'] * $l['qty']) / $pvProducts : 1 / count($lines)));
            $l['line_pv'] = $share;
            $pvLeft -= $share;
            if ($offer->pv !== null) {
                $l['pv'] = (int) round($share / $l['qty']);
            }
        }
        unset($l);

        $price = round((float) $offer->price, 2);
        $ship = $offer->ship_mode === 'free' ? 0.0 : round((float) $offer->ship_fee, 2);
        $total = round($price + $ship, 2);
        if ($price <= 0 || $total <= 0) {
            return ['status' => 'fail', 'message' => 'ยอดชำระไม่ถูกต้อง'];
        }

        // กระจายราคาเซตลงแต่ละรายการตามสัดส่วนราคาปลีก (เศษไปที่รายการสุดท้าย) เพื่อให้ยอดรวมรายการ = ราคาเซต
        $left = $price;
        foreach ($lines as $i => &$l) {
            $share = $i === count($lines) - 1
                ? $left
                : ($retailSum > 0 ? round($price * ($l['retail'] * $l['qty']) / $retailSum, 2) : 0);
            $l['line_total'] = round($share, 2);
            $left = round($left - $l['line_total'], 2);
        }
        unset($l);

        // ลูกค้าเดิม (เบอร์โทรเดิม) เป็นลูกค้าของผู้แชร์คนแรกเสมอ แม้ครั้งนี้เข้ามาจากลิงก์คนอื่น
        $linkRef = $ref ?: null;
        $owner = self::ownerByPhone($buyer['tel']);
        if ($owner) {
            $ref = $owner;
        }

        $code = self::newCode();
        $refno = $method === 'payso' ? self::newRefNo() : null;
        $now = now()->format('Y-m-d H:i:s');

        $snapshot = [
            'page' => ['id' => $page->id, 'name' => $page->name, 'slug' => $page->slug],
            'offer' => ['id' => $offer->id, 'name' => $offer->name, 'price' => $price, 'ship_mode' => $offer->ship_mode, 'ship_fee' => $ship],
            'lines' => array_map(function ($l) { return ['product_id' => $l['id'], 'name' => $l['name'], 'qty' => $l['qty'], 'retail' => $l['retail'], 'pv' => $l['pv']]; }, $lines),
            'pv_total' => $pvTotal,
            'pv_products' => $pvProducts,
            'pv_custom' => $offer->pv !== null,
            'retail_sum' => $retailSum,
            'link_ref' => $linkRef,
            'ref_by_phone' => $owner && $owner !== $linkRef,
            'src' => $meta['src'] ?? null, // ช่องทางที่ลูกค้าเข้ามา (LinkVisit)
        ];

        $row = [
            'customers_id_fk' => 0,
            'customers_user_name' => null,
            'business_location_id_fk' => 1,
            'code_order' => $code,
            'pay_type' => $method === 'payso' ? 'payso' : 'transfer',
            'payment_gateway' => $method === 'payso' ? 'payso' : null,
            'payso_refno' => $refno,
            'product_value' => $retailSum,
            'sum_price' => $price,
            'shipping_price' => $ship,
            'shipping_free' => $ship == 0 ? 1 : 0,
            'total_price' => $total,
            'quantity' => array_sum(array_column($lines, 'qty')),
            'pv_total' => $pvTotal,
            'name' => $buyer['name'],
            'tel' => $buyer['tel'],
            'email' => $buyer['email'] ?: null,
            'house_no' => $buyer['house_no'],
            'moo' => $buyer['moo'] ?: null,
            'road' => $buyer['road'] ?: null,
            'tambon_id' => $buyer['tambon_id'],
            'district_id' => $buyer['district_id'],
            'province_id' => $buyer['province_id'],
            'zipcode' => $buyer['zipcode'],
            'order_status_id_fk' => 1,
            'type_order' => 'pv',
            'api' => 'no',
            'order_source' => self::SOURCE,
            'salepage_id' => $page->id,
            'salepage_offer_id' => $offer->id,
            'ref_user_name' => $ref ?: null,
            'offer_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($method === 'slip') {
            $row['file_slip'] = $slip['file_slip'] ?? null;
            $row['transfer_money_datetime'] = $slip['transfer_at'] ?? null;
            $row['transfer_price'] = $total;
        }

        // db_orders เป็น MyISAM (ไม่มี transaction) — ถ้าบันทึกรายการสินค้าไม่สำเร็จให้ลบออเดอร์ที่เพิ่งสร้างทิ้ง
        $orderId = null;
        try {
            $orderId = DB::table('db_orders')->insertGetId($row);
            foreach ($lines as $l) {
                DB::table('db_order_products_list')->insert([
                    'order_id_fk' => $orderId,
                    'code_order' => $code,
                    'customers_username' => '0',
                    'product_id_fk' => $l['id'],
                    'product_name' => $l['name'],
                    'amt' => $l['qty'],
                    'selling_price' => round($l['line_total'] / $l['qty'], 2),
                    'total_price' => $l['line_total'],
                    'pv' => $l['pv'],
                    'total_pv' => $l['line_pv'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } catch (\Throwable $e) {
            if ($orderId) {
                DB::table('db_order_products_list')->where('order_id_fk', $orderId)->delete();
                DB::table('db_orders')->where('id', $orderId)->delete();
            }
            Log::channel('payment')->error('SalePage order create failed', ['message' => $e->getMessage()]);
            return ['status' => 'fail', 'message' => 'สร้างคำสั่งซื้อไม่สำเร็จ กรุณาลองใหม่'];
        }

        Log::channel('payment')->info('SalePage order created', [
            'code_order' => $code, 'salepage_id' => $page->id, 'offer_id' => $offer->id,
            'method' => $method, 'total' => $total, 'ref' => $ref,
        ]);

        return ['status' => 'success', 'code_order' => $code, 'payso_refno' => $refno, 'total' => $total];
    }

    // ลบออเดอร์ที่เพิ่งสร้าง (ใช้เมื่อสลิปซ้ำ) — db_orders เป็น MyISAM ต้องลบเอง
    public static function deleteOrder($order): void
    {
        DB::table('db_order_products_list')->where('order_id_fk', $order->id)->delete();
        DB::table('db_orders')->where('id', $order->id)->delete();
    }

    // ชำระแล้ว (PaySo ยืนยัน หรือแอดมินอนุมัติสลิป) — ทำซ้ำได้โดยไม่เกิดผลซ้ำ
    public static function markPaid($order, array $gateway = [], $approver = null): bool
    {
        $affected = DB::table('db_orders')
            ->where('id', $order->id)
            ->where('order_source', self::SOURCE)
            ->whereIn('order_status_id_fk', [1, 2, 3])
            ->update(array_filter([
                'order_status_id_fk' => 5,
                'paid_at' => $gateway['paid_at'] ?? now()->format('Y-m-d H:i:s'),
                // ไม่มีค่าใหม่ = คงเลขอ้างอิงสลิปเดิมไว้ (กันสลิปใช้ซ้ำ)
                'gateway_transaction_id' => $gateway['gateway_transaction_id'] ?? false,
                'gateway_status' => $gateway['gateway_status'] ?? null,
                'gateway_payload' => $gateway['gateway_payload'] ?? null,
                'approver_user_name' => $approver,
                'approve_date' => $approver ? now()->format('Y-m-d') : null,
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ], function ($v) { return $v !== false; }));

        if ($affected > 0) {
            // จ่ายฟาสสตาร์ททันที — ถ้าพลาดไม่ย้อนการชำระเงิน (ล็อกไว้ และจ่ายซ้ำได้ด้วย SalePageBonusService::payFastStart)
            try {
                $fresh = DB::table('db_orders')->where('id', $order->id)->first();
                SalePageBonusService::payFastStart($fresh);
                SalePageBonusService::recordBalancePv($fresh); // PV/2 ให้รอบคืนคำนวณบาลานซ์ต่อ
            } catch (\Throwable $e) {
                Log::channel('payment')->error('SalePage faststart hook failed', ['code_order' => $order->code_order, 'message' => $e->getMessage()]);
            }
        }

        return $affected > 0;
    }

    // ผู้แชร์เจ้าของลูกค้า: ดูจากออเดอร์แรกที่ชำระแล้ว (หรือรอตรวจสลิป) ของเบอร์โทรนี้
    public static function ownerByPhone($tel): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $tel);
        if (strlen($digits) < 9) {
            return null;
        }
        $row = DB::table('db_orders')
            ->where('order_source', self::SOURCE)
            ->whereNotNull('ref_user_name')
            ->whereRaw("REPLACE(REPLACE(REPLACE(tel,'-',''),' ',''),'+','') = ?", [$digits])
            ->where(function ($q) {
                $q->whereIn('order_status_id_fk', [5, 6, 7])
                  ->orWhere(function ($q2) { $q2->where('order_status_id_fk', 1)->where('pay_type', 'transfer'); });
            })
            ->orderBy('id')
            ->first(['ref_user_name']);

        return $row ? $row->ref_user_name : null;
    }

    // รหัสออเดอร์: SP + ปีเดือนวัน + ลำดับ 4 หลัก
    private static function newCode(): string
    {
        $prefix = 'SP' . date('ymd');
        $n = (int) DB::table('db_orders')->where('code_order', 'like', $prefix . '%')->count();
        do {
            $n++;
            $code = $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        } while (DB::table('db_orders')->where('code_order', $code)->exists());

        return $code;
    }

    private static function newRefNo(): string
    {
        do {
            $ref = date('ymdHi') . random_int(10, 99);
        } while (
            DB::table('db_orders')->where('payso_refno', $ref)->exists()
            || \App\RegisterApplication::where('payso_refno', $ref)->exists()
        );

        return $ref;
    }
}
