<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Support\PositionService;
use Illuminate\Support\Facades\DB;

/**
 * หน้าสรุปโบนัสและเงื่อนไขการจ่าย (อ่านอย่างเดียว)
 *
 * เนื้อหาสรุปจากโค้ด ณ วันที่เขียน ถ้าแก้กติกาโบนัสต้องกลับมาแก้หน้านี้ด้วย
 * - ตารางอัตรา Fast Start ดึงสดจาก PositionService::referralBonusRate
 * - เพดาน Balance ต่อวันดึงสดจาก dataset_qualification.bonus_limit
 * - อัตรา Matching อยู่ใน FC2024/RunPerDay_pv_ab03Controller::bonus_9_01 (ฝังในโค้ด) จึงกรอกเป็นค่าคงที่ที่นี่
 */
class BonusSummaryController extends Controller
{
    public function index()
    {
        $positions = ['MC', 'MB', 'MO', 'VIP', 'VVIP'];

        $fastStart = [];
        foreach ([1, 2, 3, 4, 5] as $level) {
            foreach ($positions as $p) {
                $fastStart[$level][$p] = PositionService::referralBonusRate($level, $p);
            }
        }

        $limits = DB::table('dataset_qualification')
            ->where('status', 1)
            ->orderBy('id')
            ->get(['code', 'bonus_limit']);

        return view('backend.bonus_summary.index', [
            'positions' => $positions,
            'fastStart' => $fastStart,
            'limits' => $limits,
            'asOf' => '11 ธ.ค. 2026',
        ]);
    }
}
