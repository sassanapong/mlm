<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ตรวจสลิปออเดอร์ SalePage ด้วย SlipOK
 *  - ผ่านทุกข้อ => อนุมัติอัตโนมัติ (SalePageOrderService::markPaid → จ่าย Fast Start + PV รอบคืน)
 *  - ไม่ผ่าน/ตรวจไม่ได้ (API ล่ม, ไม่ใช่สลิป, ยอดไม่ตรง ฯลฯ) => ปล่อยเป็นรอตรวจ ให้แอดมินอนุมัติเอง
 *  - ไม่ปฏิเสธออเดอร์ของลูกค้าเอง ผลตรวจเก็บไว้ที่ gateway_status / gateway_payload
 * เงื่อนไขผ่าน: success, ยอด = total_price, เลขบัญชีผู้รับตรงบัญชีบริษัท (เทียบเลขที่ไม่ถูกปิดบัง), วันที่โอนไม่ก่อนวันสั่งซื้อ
 *  ใช้สลิปซ้ำ (transRef เคยใช้) = ปฏิเสธทันที ไม่สร้างออเดอร์ (ข้อเดียวที่ไม่ส่งให้แอดมิน)
 */
class SalePageSlipService
{
    public static function verifyAndApprove(string $codeOrder): array
    {
        $cfg = config('salepage.slipok');
        $order = DB::table('db_orders')->where('code_order', $codeOrder)->where('order_source', 'salepage')->first();
        if (!$order || empty($order->file_slip)) {
            return ['status' => 'skip', 'message' => 'ไม่มีสลิป'];
        }
        if (!$cfg['enabled'] || (int) $order->order_status_id_fk === 5) {
            return ['status' => 'skip', 'message' => 'ปิดการตรวจอัตโนมัติ/ชำระแล้ว'];
        }

        $path = public_path($order->file_slip);
        try {
            $res = Http::timeout(20)
                ->withHeaders(['x-authorization' => $cfg['api_key']])
                ->attach('files', fopen($path, 'r'), basename($path))
                ->post('https://api.slipok.com/api/line/apikey/' . $cfg['branch_id'], ['log' => 'true']);
            $json = $res->json() ?: [];
        } catch (\Throwable $e) {
            return self::pending($order, 'ตรวจสลิปอัตโนมัติไม่ได้ (' . $e->getMessage() . ')', null);
        }

        $data = $json['data'] ?? [];
        if (!$res->successful() || empty($json['success']) || empty($data)) {
            return self::pending($order, 'สลิปไม่ผ่านการตรวจ: ' . ($json['message'] ?? 'HTTP ' . $res->status()), $json);
        }

        $ref = $data['transRef'] ?? null;
        if ($ref && self::slipUsed($ref, $order->id)) {
            return ['status' => 'duplicate', 'message' => 'สลิปนี้เคยถูกใช้แล้ว'];
        }

        // วันเวลาโอนอ่านจากสลิปเอง (ลูกค้าไม่ต้องกรอก)
        $slipAt = self::slipDateTime($data);
        if ($slipAt) {
            DB::table('db_orders')->where('id', $order->id)->update(['transfer_money_datetime' => $slipAt]);
        }

        $reasons = [];
        if (abs((float) ($data['amount'] ?? 0) - (float) $order->total_price) > 0.009) {
            $reasons[] = 'ยอดในสลิป ' . ($data['amount'] ?? '-') . ' ไม่ตรงยอดออเดอร์ ' . $order->total_price;
        }
        if (!self::receiverMatches($data)) {
            $reasons[] = 'บัญชีผู้รับไม่ตรงบัญชีบริษัท';
        }
        $transDate = (string) ($data['transDate'] ?? '');
        if ($transDate !== '' && strlen($transDate) === 8 && substr($transDate, 0, 4) . '-' . substr($transDate, 4, 2) . '-' . substr($transDate, 6, 2) < substr((string) $order->created_at, 0, 10)) {
            $reasons[] = 'วันที่โอนก่อนวันสั่งซื้อ';
        }
        if (!$ref) {
            $reasons[] = 'ไม่มีเลขอ้างอิงรายการ';
        }

        if ($reasons) {
            return self::pending($order, implode(' / ', $reasons), $json);
        }

        $ok = SalePageOrderService::markPaid($order, [
            'gateway_transaction_id' => $ref,
            'gateway_status' => 'slipok:approved',
            'gateway_payload' => json_encode($json, JSON_UNESCAPED_UNICODE),
        ], 'SlipOK');
        Log::channel('payment')->info('SalePage slip auto-approved', ['code_order' => $codeOrder, 'ref' => $ref, 'ok' => $ok]);
        if ($ok) {
            self::ensureBonus($codeOrder);
        }

        return ['status' => $ok ? 'approved' : 'skip', 'message' => 'อนุมัติอัตโนมัติ'];
    }

    // ดักให้แน่ใจว่าอนุมัติแล้วโบนัสถูกรันจริง (Fast Start + PV รอบคืน): ไม่มีแถว → รันซ้ำ → ยังไม่มีก็ล็อก error
    // (ทั้งสองตัวจ่ายซ้ำไม่ได้อยู่แล้ว เพราะเช็ค code_order) — ไม่มีแม่ทีม/ไม่มี PV ถือว่าไม่ต้องจ่าย
    public static function ensureBonus(string $codeOrder): bool
    {
        $order = DB::table('db_orders')->where('code_order', $codeOrder)->first();
        if (!$order || trim((string) $order->ref_user_name) === '' || (float) $order->pv_total <= 0) {
            return true;
        }
        $has = function () use ($codeOrder) {
            return DB::table('report_bonus_register')->where('code_order', $codeOrder)->where('type', 'jangpv')->exists()
                && DB::table('jang_pv')->where('code_order', $codeOrder)->exists();
        };
        if ($has()) {
            return true;
        }
        try {
            SalePageBonusService::payFastStart($order);
            SalePageBonusService::recordBalancePv($order);
        } catch (\Throwable $e) {
            Log::channel('payment')->error('SalePage bonus retry threw', ['code_order' => $codeOrder, 'message' => $e->getMessage()]);
        }
        if ($has()) {
            return true;
        }
        DB::table('db_orders')->where('id', $order->id)->update(['gateway_status' => 'slipok:approved - BONUS NOT PAID ตรวจสอบโบนัส']);
        Log::channel('payment')->error('SalePage bonus NOT paid after approval', ['code_order' => $codeOrder]);

        return false;
    }

    // SlipOK ปิดบังเลขบัญชีบางหลัก (เช่น xxx-x-x6563-x) — เทียบเฉพาะหลักที่เห็นกับเลขบัญชีบริษัท
    private static function receiverMatches(array $data): bool
    {
        $company = preg_replace('/\D/', '', (string) config('salepage.bank.number'));
        $masked = (string) ($data['receiver']['account']['value'] ?? '');
        if ($company === '' || $masked === '') {
            return false;
        }
        $chars = preg_replace('/[^0-9xX*]/', '', $masked);
        if (strlen($chars) !== strlen($company)) {
            // รูปแบบเลขบัญชีต่างกัน: เทียบเลขที่เห็นกับท้ายเลขบัญชี
            $digits = preg_replace('/\D/', '', $masked);
            return strlen($digits) >= 3 && strpos($company, $digits) !== false;
        }
        $seen = 0;
        for ($i = 0; $i < strlen($company); $i++) {
            if (ctype_digit($chars[$i])) {
                $seen++;
                if ($chars[$i] !== $company[$i]) {
                    return false;
                }
            }
        }
        return $seen >= 3;
    }

    private static function slipDateTime(array $data): ?string
    {
        $d = (string) ($data['transDate'] ?? '');
        $t = (string) ($data['transTime'] ?? '');
        if (!preg_match('/^\d{8}$/', $d)) {
            return null;
        }
        $t = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $t) ? $t : '00:00:00';

        return substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2) . ' ' . (strlen($t) === 5 ? $t . ':00' : $t);
    }

    // สลิปเคยถูกใช้แล้วหรือไม่: ออเดอร์ SalePage อื่นที่ไม่ถูกปฏิเสธ หรือรายการเติม e-Wallet
    public static function slipUsed(string $ref, $exceptOrderId = null): bool
    {
        $q = DB::table('db_orders')->where('gateway_transaction_id', $ref)->where('order_status_id_fk', '!=', 3);
        if ($exceptOrderId) {
            $q->where('id', '!=', $exceptOrderId);
        }

        return $q->exists() || DB::table('ewallet_tranfer')->where('code_refer', $ref)->exists();
    }

    private static function pending($order, string $reason, $json): array
    {
        DB::table('db_orders')->where('id', $order->id)->update([
            'gateway_status' => 'slipok:manual - ' . mb_substr($reason, 0, 200),
            'note' => 'ตรวจสลิปอัตโนมัติไม่ผ่าน: ' . mb_substr($reason, 0, 300) . ' (รอแอดมินตรวจสอบ)',
            'gateway_payload' => $json ? json_encode($json, JSON_UNESCAPED_UNICODE) : null,
            // เก็บเลขอ้างอิงสลิปไว้ด้วย เพื่อกันการใช้ซ้ำแม้แอดมินยังไม่อนุมัติ
            'gateway_transaction_id' => $json['data']['transRef'] ?? null,
        ]);
        Log::channel('payment')->info('SalePage slip needs admin', ['code_order' => $order->code_order, 'reason' => $reason]);

        return ['status' => 'manual', 'message' => $reason];
    }
}
