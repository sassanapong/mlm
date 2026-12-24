<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// สรุป PV ที่ใช้ตามช่วงเวลา จาก jang_pv (เฉพาะ status Success) — อ่านอย่างเดียว ไม่กระทบโบนัส
class PvSummary
{
    // ที่มาที่นับในยอดรวม
    public const SOURCES = [
        't4' => 'สมัครสมาชิก',
        't3' => 'แจง / อัพเกรด',
        't1' => 'ยืนยันรับสิทธิ์',
        't2' => 'ReCashback',
        't5' => 'ซื้อสินค้า',
        'sp' => 'SalePage',
    ];

    // แสดงให้ทราบ แต่ไม่นับในยอดรวม (ไม่ใช่การใช้ PV)
    public const EXCLUDED = ['6' => 'โอน PV', '9' => 'ปรับ PV เพิ่มคุณค่า'];

    // ตัวกรอง: month (ค่าเริ่มต้น = เดือนนี้) / year / range
    public static function period(array $in): array
    {
        $mode = in_array($in['mode'] ?? '', ['month', 'year', 'range'], true) ? $in['mode'] : 'month';
        $date = function ($v, $format, $default) {
            try {
                $d = Carbon::createFromFormat('!' . $format, (string) $v);
                return $d && $d->format($format) === (string) $v ? $d : $default;
            } catch (\Exception $e) {
                return $default;
            }
        };

        $month = $date($in['month'] ?? '', 'Y-m', now()->startOfMonth());
        $year = (int) ($in['year'] ?? 0);
        $year = $year >= 2000 && $year <= 2100 ? $year : (int) now()->year;
        $from = $date($in['from'] ?? '', 'Y-m-d', now()->subMonth()->startOfDay());
        $to = $date($in['to'] ?? '', 'Y-m-d', now()->startOfDay());
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        if ($mode === 'year') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = $start->copy()->endOfYear();
        } elseif ($mode === 'range') {
            $start = $from->copy()->startOfDay();
            $end = $to->copy()->endOfDay();
        } else {
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();
        }

        return [
            'mode' => $mode, 'month' => $month->format('Y-m'), 'year' => $year,
            'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'),
            'start' => $start, 'end' => $end,
            'label' => $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y'),
        ];
    }

    public static function report(array $period, string $search = '', string $sort = 'total'): array
    {
        $between = [$period['start']->format('Y-m-d H:i:s'), $period['end']->format('Y-m-d H:i:s')];
        $pv = 'CAST(pv AS DECIMAL(15,2))';
        // แถวของ SalePage บันทึก PV ครึ่งเดียวไว้สำหรับบาลานซ์ → คูณ 2 กลับเป็น PV ของออเดอร์
        $isSp = "(type = 3 AND note_orther LIKE 'SalePage %')";

        $cols = [];
        foreach ([1, 2, 4, 5] as $t) {
            $cols[] = "SUM(CASE WHEN type = $t THEN $pv ELSE 0 END) AS t$t";
        }
        $cols[] = "SUM(CASE WHEN type = 3 AND NOT IFNULL($isSp, 0) THEN $pv ELSE 0 END) AS t3";
        $cols[] = "SUM(CASE WHEN $isSp THEN $pv * 2 ELSE 0 END) AS sp";

        $rows = DB::table('jang_pv')
            ->where('status', 'Success')
            ->whereIn('type', [1, 2, 3, 4, 5])
            ->whereBetween('created_at', $between)
            ->groupBy('customer_username')
            ->selectRaw('customer_username AS username, ' . implode(', ', $cols))
            ->get();

        $names = collect();
        foreach ($rows->pluck('username')->filter()->chunk(1000) as $chunk) {
            $names = $names->union(DB::table('customers')->whereIn('user_name', $chunk->values())
                ->get(['user_name', 'name', 'last_name'])->keyBy('user_name'));
        }

        $rows = $rows->map(function ($r) use ($names) {
            $c = $names->get($r->username);
            $row = ['username' => (string) $r->username, 'name' => $c ? trim($c->name . ' ' . $c->last_name) : '-', 'total' => 0.0];
            foreach (array_keys(self::SOURCES) as $k) {
                $row[$k] = (float) $r->$k;
                $row['total'] += $row[$k];
            }
            return $row;
        });

        // ยอดรวมทั้งช่วง (ไม่ขึ้นกับคำค้นหา)
        $totals = ['total' => $rows->sum('total'), 'people' => $rows->count()];
        foreach (array_keys(self::SOURCES) as $k) {
            $totals[$k] = $rows->sum($k);
        }

        $excluded = DB::table('jang_pv')->where('status', 'Success')->whereIn('type', array_keys(self::EXCLUDED))
            ->whereBetween('created_at', $between)->groupBy('type')
            ->selectRaw("type, SUM($pv) AS pv")->pluck('pv', 'type');

        if ($search !== '') {
            $rows = $rows->filter(function ($r) use ($search) {
                return mb_stripos($r['username'], $search) !== false || mb_stripos($r['name'], $search) !== false;
            });
        }
        $sort = $sort === 'total' || isset(self::SOURCES[$sort]) ? $sort : 'total';
        $rows = $rows->sortBy([[$sort, 'desc'], ['username', 'asc']])->values();

        return ['rows' => $rows, 'totals' => $totals, 'excluded' => $excluded];
    }
}
