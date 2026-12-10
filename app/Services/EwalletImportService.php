<?php

namespace App\Services;

use App\eWallet;
use App\Http\Controllers\Frontend\FC\RunCodeController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * นำเข้ายอดเข้า eWallet จากเอกเซล (ยอดในไฟล์ = ยอดก่อนหักภาษี หักภาษี 3% แล้วจ่ายยอดสุทธิ)
 *
 * ขั้นตอน: parse() อ่านไฟล์ → ตรวจทีละแถว (check_status ok/error) → แอดมินดูตาราง → pay() จ่ายจริง
 * บันทึกแบบเดียวกับโบนัสอื่น: bonus_full = ยอดไฟล์, tax_total = ภาษี 3%, amt = ยอดสุทธิ
 * ewallet.type 1 status 2, บวก customers.ewallet และ ewallet_use ด้วยยอดสุทธิ (ไม่แตะ bonus_total)
 */
class EwalletImportService
{
    const MAX_ROWS = 5000;
    const USER_NAME_LEN = 7;
    const TAX_PERCENT = 3;

    /** ลำดับของคำที่ใช้จับหัวคอลัมน์ (ตัดช่องว่างแล้วเทียบแบบมีคำนี้อยู่) */
    const HEADERS = [
        'code' => ['รหัสสมาชิก'],
        'name' => ['ชื่อ'],
        'amount' => ['ยอด'],
        'note' => ['รายละเอียด', 'โนต', 'โน้ต', 'note'],
    ];

    /**
     * อ่านไฟล์เป็นแถวข้อมูลดิบ
     *
     * @return array [['row_no','raw_user_name','file_member_name','raw_amount','note'], ...]
     * @throws \RuntimeException ถ้าหัวตารางไม่ครบ หรือแถวเกิน MAX_ROWS
     */
    public static function readFile($path)
    {
        $sheet = IOFactory::load($path)->getSheet(0);
        $highestRow = $sheet->getHighestDataRow();
        $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        // หาแถวหัวตารางจาก 10 แถวแรก
        $map = null;
        $headerRow = null;
        for ($r = 1; $r <= min(10, $highestRow); $r++) {
            $found = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $text = preg_replace('/\s+/u', '', (string) $sheet->getCellByColumnAndRow($c, $r)->getFormattedValue());
                if ($text === '') {
                    continue;
                }
                foreach (self::HEADERS as $key => $words) {
                    if (isset($found[$key])) {
                        continue;
                    }
                    foreach ($words as $w) {
                        if (mb_stripos($text, $w) !== false) {
                            $found[$key] = $c;
                            continue 2;
                        }
                    }
                }
            }
            if (isset($found['code'], $found['amount'], $found['note'])) {
                $map = $found;
                $headerRow = $r;
                break;
            }
        }

        if ($map === null) {
            throw new \RuntimeException('ไม่พบหัวตาราง ต้องมีคอลัมน์ "รหัสสมาชิก", "ยอด..." และ "รายละเอียด" (ดาวน์โหลดไฟล์ตัวอย่างได้ที่หน้านี้)');
        }

        $rows = [];
        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $code = self::cellText($sheet->getCellByColumnAndRow($map['code'], $r));
            $amount = self::cellText($sheet->getCellByColumnAndRow($map['amount'], $r), true);
            $note = self::cellText($sheet->getCellByColumnAndRow($map['note'], $r));
            $name = isset($map['name']) ? self::cellText($sheet->getCellByColumnAndRow($map['name'], $r)) : '';

            if ($code === '' && $amount === '' && $note === '' && $name === '') {
                continue; // แถวว่าง
            }
            $rows[] = [
                'row_no' => $r,
                'raw_user_name' => $code,
                'file_member_name' => $name,
                'raw_amount' => $amount,
                'note' => $note,
            ];
            if (count($rows) > self::MAX_ROWS) {
                throw new \RuntimeException('ไฟล์มีเกิน ' . number_format(self::MAX_ROWS) . ' แถว กรุณาแบ่งไฟล์');
            }
        }

        if (!$rows) {
            throw new \RuntimeException('ไม่พบข้อมูลในไฟล์');
        }

        return $rows;
    }

    /** อ่านค่าเซลล์เป็นข้อความ (ตัวเลขไม่ให้เป็น 1.0E+6 และไม่เก็บทศนิยมเกินจริง) */
    private static function cellText($cell, $isAmount = false)
    {
        $v = $cell->getValue();
        if ($cell->isFormula()) {
            $v = $cell->getCalculatedValue();
        }
        if ($v === null) {
            return '';
        }
        if (is_float($v) || is_int($v)) {
            if ($isAmount) {
                return rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
            }
            return (string) (is_float($v) && floor($v) == $v ? (int) $v : $v);
        }
        return trim((string) $v);
    }

    /** ปัดครึ่งขึ้นเป็น 2 ตำแหน่ง ด้วยสตริง ไม่พึ่งความแม่นยำ float */
    public static function roundMoney($raw)
    {
        // bcadd ตัดทศนิยมทิ้ง จึงบวก 0.005 ก่อน = ปัดครึ่งขึ้น (ใช้กับยอดบวกเท่านั้น ซึ่งตรวจแล้วก่อนเรียก)
        return bcadd(sprintf('%.10F', (float) $raw), '0.005', 2);
    }

    /** ภาษีของยอดในไฟล์ (ปัดครึ่งขึ้น 2 ตำแหน่ง) */
    public static function taxOf($gross)
    {
        return bcadd(bcmul((string) $gross, (string) (self::TAX_PERCENT / 100), 6), '0.005', 2);
    }

    /**
     * ตรวจทุกแถวแล้วคืนรายการพร้อม check_status/check_message ให้บันทึกลง items
     */
    public static function validateRows(array $rows)
    {
        // รวมรหัสที่ normalize แล้วเพื่อหาลูกค้าทีเดียว
        $codes = [];
        foreach ($rows as $row) {
            $codes[] = self::normalizeUserName($row['raw_user_name']);
        }
        $customers = DB::table('customers')
            ->select('id', 'user_name', 'name', 'last_name')
            ->whereIn('user_name', array_values(array_unique(array_filter($codes))))
            ->get()
            ->keyBy('user_name');

        $seen = [];
        $out = [];
        foreach ($rows as $i => $row) {
            $errors = [];
            $warnings = [];
            $user = $codes[$i];

            if ($user === '') {
                $errors[] = 'ไม่มีรหัสสมาชิก';
            } elseif (isset($seen[$user])) {
                $errors[] = "รหัสซ้ำในไฟล์ (ซ้ำกับแถว {$seen[$user]})";
            } else {
                $seen[$user] = $row['row_no'];
            }
            if ($user !== '' && $user !== $row['raw_user_name']) {
                $warnings[] = "เติมศูนย์ให้ครบ 7 หลัก ({$row['raw_user_name']} → {$user})";
            }

            $amount = null;
            $rawAmount = str_replace([',', ' '], '', $row['raw_amount']);
            if ($rawAmount === '' || !is_numeric($rawAmount)) {
                $errors[] = 'ยอดเงินไม่ใช่ตัวเลข';
            } elseif ((float) $rawAmount <= 0) {
                $errors[] = 'ยอดเงินต้องมากกว่า 0';
            } else {
                $amount = self::roundMoney($rawAmount);
                if ((float) $amount <= 0) {
                    $errors[] = 'ยอดเงินน้อยกว่า 0.01';
                } elseif ((float) $amount > 99999999) {
                    $errors[] = 'ยอดเงินเกินขีดจำกัด';
                }
            }

            if ($row['note'] === '') {
                $errors[] = 'ไม่มีรายละเอียด (note)';
            }

            $customer = $user !== '' ? $customers->get($user) : null;
            $customerName = null;
            if ($user !== '' && !$customer) {
                $errors[] = 'ไม่พบสมาชิกในระบบ';
            } elseif ($customer) {
                $customerName = trim($customer->name . ' ' . $customer->last_name);
                if ($row['file_member_name'] !== '' && $customerName !== '' && self::normalizeName($row['file_member_name']) !== self::normalizeName($customerName)) {
                    $warnings[] = 'ชื่อในไฟล์ไม่ตรงกับในระบบ (' . $customerName . ')';
                }
            }

            $out[] = $row + [
                'user_name' => $user,
                'amount' => $amount,
                'tax_amount' => $amount !== null ? self::taxOf($amount) : null,
                'net_amount' => $amount !== null ? bcsub($amount, self::taxOf($amount), 2) : null,
                'customer_id' => $customer->id ?? null,
                'customer_name' => $customerName,
                'check_status' => $errors ? 'error' : 'ok',
                'check_message' => implode(' | ', array_merge($errors, $warnings)) ?: null,
                'has_warning' => !$errors && $warnings,
            ];
        }

        // เคยจ่าย note เดียวกันให้สมาชิกคนนี้แล้วหรือยัง (กันจ่ายซ้ำข้ามไฟล์)
        $okUsers = [];
        foreach ($out as $o) {
            if ($o['check_status'] === 'ok') {
                $okUsers[$o['user_name']] = true;
            }
        }
        if ($okUsers) {
            $paid = [];
            foreach (array_chunk(array_keys($okUsers), 1000) as $chunk) {
                $q = DB::table('ewallet')
                    ->select('customer_username', 'note_orther')
                    ->where('type', 1)
                    ->whereIn('customer_username', $chunk)
                    ->whereIn('note_orther', array_values(array_unique(array_column($out, 'note'))))
                    ->get();
                foreach ($q as $p) {
                    $paid[$p->customer_username . '|' . $p->note_orther] = true;
                }
            }
            foreach ($out as &$o) {
                if ($o['check_status'] === 'ok' && isset($paid[$o['user_name'] . '|' . $o['note']])) {
                    $o['check_status'] = 'error';
                    $o['check_message'] = trim('เคยได้รับยอดตามรายละเอียดนี้แล้ว (กันจ่ายซ้ำ)' . ($o['check_message'] ? ' | ' . $o['check_message'] : ''));
                }
            }
            unset($o);
        }

        return $out;
    }

    /** รหัสที่เป็นตัวเลขล้วนแต่สั้นกว่า 7 หลัก เติม 0 ข้างหน้า (กันเลข 0 ตัวหน้าหายจากเอกเซล) */
    public static function normalizeUserName($raw)
    {
        $raw = trim((string) $raw);
        if ($raw !== '' && ctype_digit($raw) && strlen($raw) < self::USER_NAME_LEN) {
            return str_pad($raw, self::USER_NAME_LEN, '0', STR_PAD_LEFT);
        }
        return $raw;
    }

    private static function normalizeName($s)
    {
        return mb_strtolower(preg_replace('/\s+/u', '', (string) $s));
    }

    /**
     * จ่ายรายการที่ยัง pending ของ batch (ทีละแถว แต่ละแถวมี transaction ของตัวเอง)
     * เรียกซ้ำได้ — แถวที่สำเร็จแล้วจะไม่ถูกจ่ายอีก
     *
     * @return array ['paid' => n, 'failed' => n]
     */
    public static function pay($batchId, $adminId = null)
    {
        $paid = 0;
        $failed = 0;

        $ids = DB::table('ewallet_import_items')
            ->where('batch_id', $batchId)
            ->where('check_status', 'ok')
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('row_no')
            ->pluck('id');

        foreach ($ids as $itemId) {
            try {
                DB::transaction(function () use ($itemId, $adminId, &$paid) {
                    // ล็อกแถวรายการ ป้องกันสองคำขอจ่ายแถวเดียวกันพร้อมกัน
                    $item = DB::table('ewallet_import_items')->where('id', $itemId)->lockForUpdate()->first();
                    if (!$item || $item->status === 'success') {
                        return;
                    }

                    $customer = DB::table('customers')
                        ->select('id', 'user_name', 'ewallet', 'ewallet_use')
                        ->where('user_name', $item->user_name)
                        ->lockForUpdate()
                        ->first();
                    if (!$customer) {
                        throw new \RuntimeException('ไม่พบสมาชิก ' . $item->user_name);
                    }

                    $gross = $item->amount;
                    $tax = $item->tax_amount;
                    $amount = $item->net_amount; // ยอดสุทธิที่เข้า eWallet
                    $oldBalance = $customer->ewallet ?: 0;
                    $newBalance = bcadd((string) $oldBalance, (string) $amount, 2);
                    $newUse = bcadd((string) ($customer->ewallet_use ?: 0), (string) $amount, 2);

                    DB::table('customers')
                        ->where('user_name', $item->user_name)
                        ->update(['ewallet' => $newBalance, 'ewallet_use' => $newUse]);

                    $code = RunCodeController::db_code_wallet();
                    $row = eWallet::create([
                        'transaction_code' => $code,
                        'customers_id_fk' => $customer->id,
                        'customer_username' => $item->user_name,
                        'tax_percen' => self::TAX_PERCENT,
                        'tax_total' => $tax,
                        'bonus_full' => $gross,
                        'amt' => $amount,
                        'old_balance' => $oldBalance,
                        'balance' => $newBalance,
                        'note_orther' => $item->note,
                        'receive_date' => now(),
                        'receive_time' => now(),
                        'type' => 1,
                        'status' => 2,
                        'ew_mark' => $adminId,
                        'date_mark' => now(),
                    ]);

                    DB::table('ewallet_import_items')->where('id', $itemId)->update([
                        'status' => 'success',
                        'ewallet_id' => $row->id,
                        'transaction_code' => $code,
                        'old_balance' => $oldBalance,
                        'new_balance' => $newBalance,
                        'error' => null,
                        'paid_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $paid++;
                });
            } catch (\Throwable $e) {
                $failed++;
                DB::table('ewallet_import_items')->where('id', $itemId)->update([
                    'status' => 'failed',
                    'error' => mb_substr($e->getMessage(), 0, 500),
                    'updated_at' => now(),
                ]);
                Log::error('ewallet_import item failed', ['batch' => $batchId, 'item' => $itemId, 'error' => $e->getMessage()]);
            }
        }

        // สรุปผลลง batch จากข้อมูลจริงในตาราง items
        $sum = DB::table('ewallet_import_items')
            ->where('batch_id', $batchId)
            ->selectRaw("SUM(status='success') paid_rows, SUM(status='failed') failed_rows, COALESCE(SUM(CASE WHEN status='success' THEN net_amount END),0) paid_amount")
            ->first();
        $pendingLeft = DB::table('ewallet_import_items')->where('batch_id', $batchId)->where('status', 'pending')->count();
        DB::table('ewallet_import_batches')->where('id', $batchId)->update([
            'paid_rows' => (int) $sum->paid_rows,
            'failed_rows' => (int) $sum->failed_rows,
            'paid_amount' => $sum->paid_amount,
            'status' => ($sum->failed_rows || $pendingLeft) ? 'partial' : 'completed',
            'finished_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('ewallet_import paid', ['batch' => $batchId, 'admin' => $adminId, 'paid' => $paid, 'failed' => $failed]);

        return ['paid' => $paid, 'failed' => $failed];
    }
}
