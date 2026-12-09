<?php

namespace App\Services;

use App\Customers;
use App\eWallet;
use App\Http\Controllers\Frontend\FC\RunCodeController;
use App\Support\PositionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * โบนัสฟาสสตาร์ทของออเดอร์ SalePage — จ่ายทันทีที่ออเดอร์ชำระแล้ว/อนุมัติสลิป
 *  - ชั้น 1 = แม่ทีม (ref_user_name ของออเดอร์) แล้วไล่ขึ้นสายแนะนำชั้น 2-5
 *  - ข้ามผู้ไม่มีชื่อ / cancel / ตำแหน่ง MC ไม่นับเป็นชั้น (เหมือน Fast Start แจง/ซื้อโปร)
 *  - ผู้รับที่ Not Active (expire_date ว่าง/หมดอายุ) ได้ 0 และไม่เลื่อนชั้นให้คนอื่น
 *  - ฐานคำนวณ = pv_total ของออเดอร์, อัตราตามชั้น/ตำแหน่งผู้รับ (PositionService::referralBonusRate)
 *  - หักภาษี 3% เหมือนฟาสสตาร์ทเดิม, เข้า e-Wallet (type 10) และบันทึก report_bonus_register
 *  - จ่ายซ้ำไม่ได้: เช็คจาก report_bonus_register.code_order
 *  - ไม่อัพตำแหน่ง/ไม่เพิ่ม PV ใครทั้งสิ้น (ผู้ซื้อไม่ใช่สมาชิก)
 */
class SalePageBonusService
{
    const MAX_LEVEL = 5;

    // สัดส่วน PV ของ SalePage ที่เข้าโบนัสบาลานซ์รอบคืน (คิด PV / 2)
    const BALANCE_PV_RATIO = 0.5;

    /**
     * บันทึก PV ลง jang_pv เพื่อให้รอบคืน (โบนัสบาลานซ์/ขาซ้าย-ขวา) หยิบไปคำนวณต่อ
     *  - type 3 + status Success เหมือน PV โปร $ ของ Fast Start เดิม, ผู้รับ PV = แม่ทีม
     *  - pv = pv_total x BALANCE_PV_RATIO
     *  - เป็นแค่แถวสำหรับรันโบนัส: ไม่แตะ customers.pv / pv_upgrad / ตำแหน่ง (ไม่สะสม ไม่ถูกใช้)
     *  - ซ้ำไม่ได้: เช็คจาก code_order
     */
    public static function recordBalancePv($order): array
    {
        $ref = trim((string) $order->ref_user_name);
        $pv = round((float) $order->pv_total * self::BALANCE_PV_RATIO, 2);
        if ($ref === '' || $pv <= 0) {
            return ['status' => 'skip', 'message' => 'ไม่มีแม่ทีมหรือไม่มี PV'];
        }
        if (DB::table('jang_pv')->where('code_order', $order->code_order)->exists()) {
            return ['status' => 'skip', 'message' => 'บันทึก PV ออเดอร์นี้แล้ว'];
        }

        $leader = DB::table('customers')->select('qualification_id', 'pv')->where('user_name', $ref)->first();
        if (!$leader) {
            return ['status' => 'skip', 'message' => 'ไม่พบแม่ทีม'];
        }

        DB::table('jang_pv')->insert([
            'code' => RunCodeController::db_code_pv(),
            'code_order' => $order->code_order,
            'customer_username' => $ref,
            'to_customer_username' => $ref,
            'position' => $leader->qualification_id ?: 'MC',
            'pv_old' => $leader->pv,
            'pv' => $pv,
            'pv_balance' => $leader->pv, // ไม่เปลี่ยนค่า PV สะสมของแม่ทีม
            'wallet' => $order->total_price,
            'type' => 3,
            'status' => 'Success',
            'note_orther' => 'SalePage ' . $order->code_order . ' (PV ' . $order->pv_total . ' / 2) สำหรับคำนวณโบนัสเท่านั้น ไม่สะสม',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['status' => 'success', 'pv' => $pv];
    }

    public static function payFastStart($order): array
    {
        $codeOrder = $order->code_order;
        $ref = trim((string) $order->ref_user_name);
        $pv = (float) $order->pv_total;

        if ($ref === '' || $pv <= 0) {
            return ['status' => 'skip', 'message' => 'ไม่มีแม่ทีมหรือไม่มี PV'];
        }

        if (DB::table('report_bonus_register')->where('code_order', $codeOrder)->where('type', 'jangpv')->exists()) {
            return ['status' => 'skip', 'message' => 'จ่ายโบนัสออเดอร์นี้ไปแล้ว'];
        }

        // ไล่สายแนะนำ: ชั้น 1 = แม่ทีม (ข้ามรหัสที่ไม่มีชื่อเหมือนฟาสสตาร์ทเดิม)
        $chain = [];
        $username = $ref;
        $guard = 0;
        while (count($chain) < self::MAX_LEVEL && $username && $guard++ < 100) {
            $c = DB::table('customers')
                ->select('user_name', 'name', 'last_name', 'introduce_id', 'qualification_id', 'expire_date', 'status_customer')
                ->where('user_name', $username)
                ->first();
            if (!$c) {
                break;
            }
            // ข้ามผู้ไม่มีชื่อ / สถานะ cancel / ตำแหน่ง MC (ไม่นับเป็นชั้น เดินขึ้นต่อ) — ตรงกับ Fast Start แจง/ซื้อโปร
            if (!empty($c->name) && $c->status_customer != 'cancel' && PositionService::normalize($c->qualification_id) != 'MC') {
                $chain[] = $c;
            }
            $username = $c->introduce_id;
        }

        if (!$chain) {
            return ['status' => 'skip', 'message' => 'ไม่พบสมาชิกแม่ทีม'];
        }

        $codeBonus = RunCodeController::db_code_bonus(2);
        $buyerName = (string) $order->name;

        try {
            DB::beginTransaction();

            foreach ($chain as $i => $c) {
                $level = $i + 1;
                $q = ($c->qualification_id === null || $c->qualification_id === '' || $c->qualification_id === '-') ? 'MC' : $c->qualification_id;
                $rate = PositionService::referralBonusRate($level, $q);
                // Active ทั่วไป (expire_date) หมดอายุ/ไม่มี = Not Active ไม่ได้รับโบนัส (ไม่เลื่อนให้คนอื่น)
                $active = !empty($c->expire_date) && strtotime($c->expire_date) >= strtotime(date('Y-m-d'));
                if (!$active) {
                    $rate = 0;
                }
                $full = round($pv * $rate / 100, 3);
                $tax = round($full * 3 / 100, 3);
                $net = round($full - $tax, 3);

                DB::table('report_bonus_register')->insert([
                    'user_name' => $c->user_name,
                    'name' => trim($c->name . ' ' . $c->last_name),
                    'regis_user_name' => $codeOrder,
                    'regis_user_introduce_id' => $ref,
                    'regis_name' => $buyerName . ' (SalePage)',
                    'user_name_g' => $c->user_name,
                    'name_g' => trim($c->name . ' ' . $c->last_name),
                    'code_bonus' => $codeBonus,
                    'code_order' => $codeOrder,
                    'qualification' => $q,
                    'percen' => $rate,
                    'g' => $level,
                    'pv' => $pv,
                    'tax_total' => $tax,
                    'bonus_full' => $full,
                    'bonus' => $net,
                    'type' => 'jangpv',
                    'status' => 'success',
                    'remark_transfer' => $active ? '' : 'Not Active',
                    'date_active' => date('Y-m-d'),
                ]);

                if ($net <= 0) {
                    continue;
                }

                $w = Customers::lockForUpdate()
                    ->select('ewallet', 'id', 'user_name', 'ewallet_use', 'bonus_total')
                    ->where('user_name', $c->user_name)
                    ->first();

                $old = (float) $w->ewallet;
                $new = $old + $net;

                $e = new eWallet();
                $e->transaction_code = $codeBonus;
                $e->customers_id_fk = $w->id;
                $e->customer_username = $c->user_name;
                $e->tax_total = $tax;
                $e->bonus_full = $full;
                $e->amt = $net;
                $e->old_balance = $old;
                $e->balance = $new;
                $e->type = 10;
                $e->note_orther = 'โบนัสขยายธุรกิจ SalePage ออเดอร์ ' . $codeOrder . ' (ชั้น ' . $level . ' แม่ทีม ' . $ref . ')';
                $e->receive_date = now();
                $e->receive_time = now();
                $e->status = 2;
                $e->save();

                $w->ewallet = $new;
                $w->ewallet_use = (float) $w->ewallet_use + $net;
                $w->bonus_total = (float) $w->bonus_total + $net;
                $w->save();
            }

            DB::commit();
        } catch (\Throwable $ex) {
            DB::rollBack();
            // report_bonus_register เป็น MyISAM ย้อนกลับไม่ได้ ต้องลบแถวที่เพิ่งเขียนเอง เพื่อให้จ่ายซ้ำได้ภายหลัง
            DB::table('report_bonus_register')->where('code_order', $codeOrder)->where('code_bonus', $codeBonus)->delete();
            Log::channel('payment')->error('SalePage faststart bonus failed', ['code_order' => $codeOrder, 'message' => $ex->getMessage()]);
            return ['status' => 'fail', 'message' => $ex->getMessage()];
        }

        Log::channel('payment')->info('SalePage faststart bonus paid', ['code_order' => $codeOrder, 'code_bonus' => $codeBonus, 'levels' => count($chain)]);

        return ['status' => 'success', 'code_bonus' => $codeBonus];
    }
}
