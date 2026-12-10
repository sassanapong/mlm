<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\EwalletImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * กระเป๋าเงิน → นำเข้า eWallet (อัปโหลดเอกเซล → ตรวจ → ยืนยัน → จ่ายเข้า eWallet)
 */
class EwalletImportController extends Controller
{
    private function admin()
    {
        return Auth::guard('admin')->user();
    }

    private function adminName()
    {
        $a = $this->admin();
        return trim(($a->name ?? '') . ' ' . ($a->last_name ?? '')) ?: ($a->username ?? '');
    }

    /** หน้าอัปโหลด + ประวัติการนำเข้า */
    public function index()
    {
        $batches = DB::table('ewallet_import_batches')->orderByDesc('id')->paginate(20);
        return view('backend.ewallet_import.index', compact('batches'));
    }

    /** อัปโหลดไฟล์ → ตรวจ → เก็บเป็น draft ยังไม่จ่าย */
    public function upload(Request $request)
    {
        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return back()->with('error', 'กรุณาเลือกไฟล์เอกเซล');
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
            return back()->with('error', 'รองรับเฉพาะไฟล์ .xlsx .xls .csv');
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return back()->with('error', 'ไฟล์ใหญ่เกิน 5 MB');
        }

        $hash = hash_file('sha256', $file->getRealPath());
        $dup = DB::table('ewallet_import_batches')
            ->where('file_hash', $hash)
            ->whereIn('status', ['draft', 'processing', 'completed', 'partial'])
            ->first();
        if ($dup) {
            return back()->with('error', "ไฟล์นี้เคยอัปโหลดแล้ว (รายการนำเข้า #{$dup->id}) ไม่สามารถนำเข้าซ้ำได้ ถ้าต้องการนำเข้าใหม่ให้ยกเลิกรายการเดิมก่อน");
        }

        try {
            $rows = EwalletImportService::readFile($file->getRealPath());
            $checked = EwalletImportService::validateRows($rows);
        } catch (\Throwable $e) {
            Log::warning('ewallet_import parse failed', ['file' => $file->getClientOriginalName(), 'error' => $e->getMessage()]);
            return back()->with('error', 'อ่านไฟล์ไม่สำเร็จ: ' . $e->getMessage());
        }

        $path = $file->store('excel/ewallet_import');
        $errorRows = count(array_filter($checked, function ($r) {
            return $r['check_status'] === 'error';
        }));
        $warningRows = count(array_filter($checked, function ($r) {
            return !empty($r['has_warning']);
        }));
        $ok = array_filter($checked, function ($r) {
            return $r['check_status'] === 'ok';
        });
        $total = array_sum(array_map(function ($r) {
            return (float) $r['amount'];
        }, $ok));
        $totalTax = array_sum(array_map(function ($r) {
            return (float) $r['tax_amount'];
        }, $ok));
        $totalNet = array_sum(array_map(function ($r) {
            return (float) $r['net_amount'];
        }, $ok));

        $batchId = DB::transaction(function () use ($file, $path, $hash, $checked, $errorRows, $warningRows, $total, $totalTax, $totalNet, $request) {
            $batchId = DB::table('ewallet_import_batches')->insertGetId([
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_hash' => $hash,
                'total_rows' => count($checked),
                'error_rows' => $errorRows,
                'warning_rows' => $warningRows,
                'total_amount' => round($total, 2),
                'total_tax' => round($totalTax, 2),
                'total_net' => round($totalNet, 2),
                'status' => 'draft',
                'created_by' => $this->admin()->id ?? null,
                'created_by_name' => $this->adminName(),
                'created_ip' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach (array_chunk($checked, 500) as $chunk) {
                DB::table('ewallet_import_items')->insert(array_map(function ($r) use ($batchId) {
                    return [
                        'batch_id' => $batchId,
                        'row_no' => $r['row_no'],
                        'user_name' => $r['user_name'] ?: null,
                        'raw_user_name' => $r['raw_user_name'],
                        'file_member_name' => $r['file_member_name'] ?: null,
                        'raw_amount' => $r['raw_amount'],
                        'amount' => $r['amount'],
                        'tax_amount' => $r['tax_amount'],
                        'net_amount' => $r['net_amount'],
                        'note' => $r['note'],
                        'customer_id' => $r['customer_id'],
                        'customer_name' => $r['customer_name'],
                        'check_status' => $r['check_status'],
                        'check_message' => $r['check_message'],
                        'status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }, $chunk));
            }
            return $batchId;
        });

        Log::info('ewallet_import uploaded', ['batch' => $batchId, 'admin' => $this->admin()->id ?? null, 'rows' => count($checked), 'errors' => $errorRows]);

        return redirect()->route('ewallet_import_show', $batchId);
    }

    /** ตารางตรวจข้อมูลก่อนยืนยัน / รายละเอียดหลังจ่าย */
    public function show($id)
    {
        $batch = DB::table('ewallet_import_batches')->where('id', $id)->first();
        abort_if(!$batch, 404);
        $items = DB::table('ewallet_import_items')->where('batch_id', $id)->orderBy('row_no')->get();
        return view('backend.ewallet_import.show', compact('batch', 'items'));
    }

    /** ยืนยัน → จ่ายเข้า eWallet จริง (กดซ้ำไม่จ่ายซ้ำ) */
    public function confirm(Request $request, $id)
    {
        // เปลี่ยน draft → processing แบบ atomic ใครกดก่อนได้ก่อน
        $locked = DB::table('ewallet_import_batches')
            ->where('id', $id)
            ->where('status', 'draft')
            ->where('error_rows', 0)
            ->update([
                'status' => 'processing',
                'confirmed_by' => $this->admin()->id ?? null,
                'confirmed_by_name' => $this->adminName(),
                'confirmed_ip' => $request->ip(),
                'confirmed_at' => now(),
                'updated_at' => now(),
            ]);
        if (!$locked) {
            return redirect()->route('ewallet_import_show', $id)
                ->with('error', 'ยืนยันไม่ได้ รายการนี้ไม่อยู่ในสถานะรอยืนยัน หรือยังมีแถวที่ผิดอยู่');
        }

        Log::info('ewallet_import confirmed', ['batch' => $id, 'admin' => $this->admin()->id ?? null, 'ip' => $request->ip()]);
        set_time_limit(0);
        $r = EwalletImportService::pay($id, $this->admin()->id ?? null);

        return redirect()->route('ewallet_import_show', $id)
            ->with($r['failed'] ? 'error' : 'success', "จ่ายสำเร็จ {$r['paid']} รายการ" . ($r['failed'] ? " ล้มเหลว {$r['failed']} รายการ (ดูรายละเอียดในตาราง)" : ''));
    }

    /** จ่ายซ้ำเฉพาะแถวที่ล้มเหลว/ค้าง */
    public function retry(Request $request, $id)
    {
        $locked = DB::table('ewallet_import_batches')
            ->where('id', $id)
            ->where('status', 'partial')
            ->update(['status' => 'processing', 'updated_at' => now()]);
        if (!$locked) {
            return redirect()->route('ewallet_import_show', $id)->with('error', 'รายการนี้ไม่มีแถวค้างให้จ่าย');
        }
        Log::info('ewallet_import retry', ['batch' => $id, 'admin' => $this->admin()->id ?? null]);
        set_time_limit(0);
        $r = EwalletImportService::pay($id, $this->admin()->id ?? null);

        return redirect()->route('ewallet_import_show', $id)
            ->with($r['failed'] ? 'error' : 'success', "จ่ายสำเร็จ {$r['paid']} รายการ" . ($r['failed'] ? " ล้มเหลว {$r['failed']} รายการ" : ''));
    }

    /** ยกเลิกรายการที่ยังไม่ยืนยัน */
    public function cancel($id)
    {
        $n = DB::table('ewallet_import_batches')
            ->where('id', $id)
            ->where('status', 'draft')
            ->update(['status' => 'cancelled', 'finished_at' => now(), 'updated_at' => now()]);
        Log::info('ewallet_import cancelled', ['batch' => $id, 'admin' => $this->admin()->id ?? null, 'ok' => $n]);

        return redirect()->route('ewallet_import')->with($n ? 'success' : 'error', $n ? 'ยกเลิกรายการนำเข้าแล้ว' : 'ยกเลิกไม่ได้ รายการนี้ยืนยันไปแล้ว');
    }

    /** ดาวน์โหลดไฟล์ต้นฉบับที่อัปโหลด */
    public function download($id)
    {
        $batch = DB::table('ewallet_import_batches')->where('id', $id)->first();
        abort_if(!$batch || !Storage::exists($batch->file_path), 404);
        return Storage::download($batch->file_path, $batch->file_name);
    }

    /** รายงานสรุปการนำเข้า (Excel): ยอดไฟล์ ภาษี 3% ยอดสุทธิ ต่อรายการ + ยอดรวม */
    public function report($id)
    {
        $batch = DB::table('ewallet_import_batches')->where('id', $id)->first();
        abort_if(!$batch, 404);
        $items = DB::table('ewallet_import_items')->where('batch_id', $id)->orderBy('row_no')->get();

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('สรุปนำเข้า eWallet');
        $sheet->fromArray([
            ['รายงานนำเข้า eWallet #' . $batch->id],
            ['ไฟล์', $batch->file_name, 'อัปโหลดโดย', $batch->created_by_name, $batch->created_at],
            ['ยืนยันโดย', $batch->confirmed_by_name, 'เวลายืนยัน', $batch->confirmed_at, 'สถานะ', $batch->status],
            [],
            ['แถวในไฟล์', 'รหัสสมาชิก', 'ชื่อในระบบ', 'ยอดในไฟล์ (ก่อนหักภาษี)', 'ภาษี ' . EwalletImportService::TAX_PERCENT . '%', 'ยอดสุทธิเข้า eWallet', 'รายละเอียด', 'ผลตรวจ', 'ผลจ่าย', 'เลขรายการ', 'ยอด eWallet ก่อน', 'ยอด eWallet หลัง'],
        ], null, 'A1');
        $r = 6;
        $sum = ['amount' => 0, 'tax' => 0, 'net' => 0];
        foreach ($items as $i) {
            $paid = $i->status === 'success';
            if ($i->check_status === 'ok') {
                $sum['amount'] += $i->amount;
                $sum['tax'] += $i->tax_amount;
                $sum['net'] += $paid ? $i->net_amount : 0;
            }
            $sheet->setCellValueExplicit('B' . $r, (string) $i->user_name, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('A' . $r, $i->row_no);
            $sheet->setCellValue('C' . $r, $i->customer_name);
            $sheet->setCellValue('D' . $r, $i->amount);
            $sheet->setCellValue('E' . $r, $i->tax_amount);
            $sheet->setCellValue('F' . $r, $i->net_amount);
            $sheet->setCellValue('G' . $r, $i->note);
            $sheet->setCellValue('H' . $r, $i->check_status === 'ok' ? 'ผ่าน' : 'ผิด: ' . $i->check_message);
            $sheet->setCellValue('I' . $r, $paid ? 'สำเร็จ' : ($i->status === 'failed' ? 'ล้มเหลว: ' . $i->error : 'ยังไม่จ่าย'));
            $sheet->setCellValue('J' . $r, $i->transaction_code);
            $sheet->setCellValue('K' . $r, $i->old_balance);
            $sheet->setCellValue('L' . $r, $i->new_balance);
            $r++;
        }
        $sheet->setCellValue('C' . $r, 'รวมรายการที่ผ่านตรวจ');
        $sheet->setCellValue('D' . $r, round($sum['amount'], 2));
        $sheet->setCellValue('E' . $r, round($sum['tax'], 2));
        $sheet->setCellValue('F' . $r, round($sum['net'], 2));
        $sheet->setCellValue('G' . $r, '(ยอดสุทธิรวมนับเฉพาะรายการที่จ่ายสำเร็จแล้ว)');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A5:L5')->getFont()->setBold(true);
        $sheet->getStyle('A' . $r . ':L' . $r)->getFont()->setBold(true);
        $sheet->getStyle('D6:F' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, 'ewallet_import_report_' . $batch->id . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** ไฟล์เอกเซลตัวอย่าง */
    public function template()
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->fromArray(['ลำดับ', 'รหัสสมาชิก', 'ชื่อ-นามสกุล', 'ยอดดั๊มป์เข้าE-Wallet', 'รายละเอียด'], null, 'A1');
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        // รหัสสมาชิกเป็นข้อความ กันเลข 0 นำหน้าหาย
        $sheet->getStyle('B2:B2000')->getNumberFormat()->setFormatCode('@');
        $sheet->fromArray([1, null, 'ตัวอย่าง ชื่อ นามสกุล', 1000.50, 'All Sale ตำแหน่ง เดือน ธ.ค.69'], null, 'A2');
        $sheet->fromArray([2, null, 'ตัวอย่าง สอง', 500, 'All Sale ตำแหน่ง เดือน ธ.ค.69'], null, 'A3');
        $sheet->setCellValueExplicit('B2', '0000001', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B3', 'A000001', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        foreach (['A' => 8, 'B' => 16, 'C' => 30, 'D' => 24, 'E' => 40] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, 'ewallet_import_template.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
